<?php

namespace App\Http\Controllers\Dispatch;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Contract;
use App\Models\Enums\AircraftState;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\FuelType;
use App\Models\Enums\PirepState;
use App\Models\Enums\PirepStatus;
use App\Models\Enums\TransactionTypes;
use App\Models\Enums\TripStatus;
use App\Models\FleetVariant;
use App\Models\Pirep;
use App\Models\PirepCargo;
use App\Models\Rental;
use App\Models\Tour;
use App\Models\TourUser;
use App\Models\Trip;
use App\Services\Dispatch\CalcFuelCost;
use App\Services\Finance\AddAirlineTransaction;
use App\Services\Finance\AddUserTransaction;
use App\Services\Trips\DescribeNextLeg;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Ramsey\Uuid\Uuid;

class CreateDispatchController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, AddUserTransaction $addUserTransaction, AddAirlineTransaction $addAirlineTransaction, CalcFuelCost $calcFuelCost, DescribeNextLeg $describeNextLeg): RedirectResponse
    {
        // check aircraft is available
        $isRental = false;
        $aircraft = Aircraft::with('fleet')->where('registration', $request->aircraft)->first();
        $currentLocation = Airport::find(Auth::user()->current_airport_id);
        if (!$aircraft) {
            $aircraft = Rental::with('fleet')->where('registration', $request->aircraft)->first();
            $isRental = true;
        } elseif ($aircraft->user_id != null && $aircraft->state == 2) {
            return redirect()->back()->with(['error' => 'Aircraft is part of another flight dispatch']);
        }

        // TODO
        if ($aircraft->current_airport_id != Auth::user()->current_airport_id) {
            return redirect()->back()->with(['error' => 'Aircraft is not at your current airport']);
        }

        if (!$isRental && $aircraft->owner_id > 0 && $aircraft->owner_id != Auth::user()->id && $aircraft->ferry_user_id != Auth::user()->id) {
            return redirect()->back()->with(['error' => 'You do not own this aircraft']);
        }

        $variant = FleetVariant::where('id', $request->fleet_variant_id)
            ->where('fleet_id', $aircraft->fleet_id)
            ->first();
        if (!$variant) {
            return redirect()->back()->with(['error' => 'Invalid aircraft variant selected']);
        }

        // Fuel is charged (or refunded) on the difference, so it must be a real tank quantity
        if (!is_numeric($request->fuel) || $request->fuel < 0 || $request->fuel > $variant->fuel_capacity) {
            return redirect()->back()->with(['error' => 'Fuel must be between 0 and '.$variant->fuel_capacity.' gal']);
        }

        // A tour flight: the pilot is flying that tour, in an eligible type
        // they own or rent. Fleet aircraft can't fly tours.
        if ($request->tour) {
            $tour = Tour::with('aircraft')->find($request->tour);
            $onTour = $tour && TourUser::where('tour_id', $tour->id)
                ->where('user_id', Auth::user()->id)
                ->where('is_completed', false)
                ->exists();
            if (!$onTour) {
                return redirect()->back()->with(['error' => 'You are not flying this tour']);
            }
            if (!$isRental && $aircraft->ownedByFleet()) {
                return redirect()->back()->with(['error' => 'Fleet aircraft cannot fly tours']);
            }
            if (!$tour->aircraft->contains('fleet_id', $aircraft->fleet_id)) {
                return redirect()->back()->with(['error' => 'This aircraft type is not eligible for ' . $tour->title]);
            }
        }

        // A leg of a trip: the pilot's own, finalised (planned) or being flown
        $trip = null;
        if ($request->trip) {
            $trip = Trip::where('user_id', Auth::user()->id)->find($request->trip);
            if (!$trip || $trip->status === TripStatus::COMPLETED) {
                return redirect()->back()->with(['error' => 'That trip is not available']);
            }
            if ($trip->status === TripStatus::DRAFT) {
                return redirect()->back()->with(['error' => 'Finalise the plan for '.$trip->name.' before flying it']);
            }

            // Filing a leg moves the trip on a stop, so it must be the trip's next leg as planned
            $leg = $describeNextLeg->execute($trip, Auth::user());
            if (!$leg) {
                return redirect()->back()->with(['error' => 'You are not at the start of the next leg of '.$trip->name]);
            }
            if ($leg['aircraft_id'] !== (int) $aircraft->id || $leg['is_rental'] !== $isRental) {
                return redirect()->back()->with(['error' => $trip->name.' is planned for a different aircraft']);
            }
            if (strtoupper((string) $request->destination) !== $leg['destination']) {
                return redirect()->back()->with(['error' => 'The next leg of '.$trip->name.' goes to '.$leg['destination']]);
            }
        }

        $destAirport = Airport::forUser(Auth::user())->whereClosed(false)->where('identifier', $request->destination)->first();
        if (!$destAirport) {
            return redirect()->back()->with(['error' => 'Destination airport not found']);
        } elseif (!$isRental && $aircraft->ownedByFleet()) {
            // if not rental and not owner (ie, it's fleet), can't send to non-hub custom airports
            if (($destAirport->user_id > 0 || $destAirport->is_thirdparty) && !$destAirport->is_hub) {
                return redirect()->back()->with(['error' => 'Can only dispatch fleet aircraft to base airports']);
            }
        }

        $actualFuelAdded = $request->fuel - $aircraft->fuel_onboard;
        // check fuel quantity
        // test for > 0, as have seen some instances of negative fuel at an airport
        if ($actualFuelAdded > 0 && !$currentLocation->is_hub && ($aircraft->fleet->fuel_type == FuelType::AVGAS ? $currentLocation->avgas_qty : $currentLocation->jetfuel_qty) < $actualFuelAdded) {
            return redirect()->back()->with(['error' => 'Not enough fuel at airport to fuel aircraft']);
        }

        $contracts = Contract::with(['communityJobContract.communityJob'])->find($request->cargo) ?? [];
        foreach ($contracts as $contract) {
            $isCommunity = $contract->communityJobContract != null;
            $isPrivateAllowed = $contract->communityJobContract->communityJob->allow_private ?? false;
            if ($isCommunity && !$isPrivateAllowed) {
                if ($isRental || !$aircraft->ownedByFleet()) {
                    return redirect()->back()->with(['error' => 'This community contract can only be used with fleet aircraft.']);
                }
            }

            // One day this will be tidied up
            if ($contract->user_id > 0 && $contract->user_id != Auth::user()->id) {
                return redirect()->back()->with(['error' => 'One or more selected contracts are no longer available.']);
            }
        }

        // create draft pirep with destination and detail
        $pirep = new Pirep();
        $pirep->id = Uuid::uuid4();
        $pirep->user_id = Auth::user()->id;
        $pirep->aircraft_id = $aircraft->id;
        $pirep->departure_airport_id = $currentLocation->id;
        $pirep->arrival_airport_id = $destAirport->id;
        $pirep->planned_fuel = $request->fuel;
        $pirep->state = PirepState::DISPATCH;
        $pirep->status = PirepStatus::PREFLIGHT;
        $pirep->is_empty = $request->is_empty;
        $pirep->is_rental = $isRental;
        $pirep->tour_id = $request->tour;
        $pirep->trip_id = $trip?->id;
        $pirep->fleet_variant_id = $variant->id;
        $pirep->current_lat = $currentLocation->lat;
        $pirep->current_lon = $currentLocation->lon;
        $pirep->current_altitude = $currentLocation->altitude;
        $pirep->current_heading = 0;
        $pirep->current_indicated_speed = 0;
        $pirep->save();

        if ($trip && $trip->status !== TripStatus::ACTIVE) {
            $trip->update(['status' => TripStatus::ACTIVE]);
        }

        if (!$request->is_empty) {
            // add contract cargo to pirep_cargos
            foreach ($request->cargo as $cargo) {
                $contract = $contracts->find($cargo);

                // Prevent assigning contracts that don't exist
                if (!$contract) {
                    continue;
                }

                $pirepCargo = new PirepCargo();
                $pirepCargo->contract_cargo_id = $cargo;
                $pirepCargo->pirep_id = $pirep->id;
                $pirepCargo->save();

                $contract->is_available = false;
                $contract->user_id = Auth::user()->id;
                $contract->active_pirep = $pirep->id;
                $contract->save();
            }
        }

        if ($actualFuelAdded != 0.0) {
            // charge fuel at this airport's price (never a price sent by the browser)
            $fuelCost = $calcFuelCost->execute($currentLocation, $aircraft->fleet->fuel_type, $actualFuelAdded);
            if ($isRental) {
                $addUserTransaction->execute(Auth::user()->id, TransactionTypes::FlightFeesFuel, -$fuelCost);
            } elseif (!$aircraft->ownedByFleet()) {
                $addUserTransaction->execute(Auth::user()->id, TransactionTypes::FlightFeesFuel, -$fuelCost);
            } else {
                $addAirlineTransaction->execute(AirlineTransactionTypes::FuelFees, $fuelCost, 'Fuel '.$actualFuelAdded.' at '.Auth::user()->location->identifier, null, 'debit');
            }
            // decrement fuel from airport
            $currentLocation->adjustFuel($aircraft->fleet->fuel_type, (int)round(-$actualFuelAdded));
        }

        // update aircraft for user and fuel
        if (!$isRental) {
            $aircraft->fuel_onboard = $request->fuel;
            $aircraft->fleet_variant_id = $variant->id;
            $aircraft->user_id = Auth::user()->id;
            $aircraft->state = AircraftState::BOOKED;
            $aircraft->save();
        } else {
            $aircraft->fuel_onboard = $request->fuel;
            $aircraft->fleet_variant_id = $variant->id;
            $aircraft->save();
        }

        return redirect()->back()->with(['success' => 'Dispatch created successfully']);
    }
}
