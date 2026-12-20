<?php

namespace App\Http\Controllers\Tracker;

use App\Events\PirepFiled;
use App\Http\Controllers\Controller;
use App\Http\Requests\TrackerSubmitPirepRequest;
use App\Models\Contract;
use App\Models\Enums\PirepState;
use App\Models\Enums\PirepStatus;
use App\Models\Pirep;
use App\Models\PirepCargo;
use App\Services\Contracts\UpdateContractCargoProgress;
use App\Services\Finance\ProcessPirepFinancials;
use App\Services\Pireps\CalculatePirepPoints;
use App\Services\Pireps\SetPirepTotalScore;
use App\Services\Tours\CheckTourProgress;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SubmitPirepController extends Controller
{
    protected UpdateContractCargoProgress $updateContractCargoProgress;
    protected ProcessPirepFinancials $processPirepFinancials;
    protected CalculatePirepPoints $calculatePirepPoints;
    protected SetPirepTotalScore $setPirepTotalScore;
    protected CheckTourProgress $checkTourProgress;

    public function __construct(
        UpdateContractCargoProgress $updateContractCargoProgress,
        ProcessPirepFinancials $processPirepFinancials,
        CalculatePirepPoints $calculatePirepPoints,
        SetPirepTotalScore $setPirepTotalScore,
        CheckTourProgress $checkTourProgress
    ) {
        $this->updateContractCargoProgress = $updateContractCargoProgress;
        $this->processPirepFinancials = $processPirepFinancials;
        $this->calculatePirepPoints = $calculatePirepPoints;
        $this->setPirepTotalScore = $setPirepTotalScore;
        $this->checkTourProgress = $checkTourProgress;
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(TrackerSubmitPirepRequest $request): JsonResponse
    {
        try {
            $pirep = Pirep::with(['arrAirport'])->where('user_id', Auth::id())->findOrFail($request->pirep_id);

            $agent = $request->userAgent();
            if (!preg_match('/^\w+\/\d{1,2}\.\d{1,2}\.\d{1,2}\.\d{1,2}$/', $agent)) {
                $agent = null;
            }

            // Lock the pirep so a retried or doubled submit can't pay the flight twice.
            $filed = DB::transaction(function () use ($request, $pirep, $agent) {
                $pirep = Pirep::with(['arrAirport'])->lockForUpdate()->findOrFail($pirep->id);
                if (!in_array($pirep->state, [PirepState::DISPATCH, PirepState::IN_PROGRESS])) {
                    return false;
                }

                $startTime = Carbon::parse($request->block_off_time);
                $endTime = Carbon::parse($request->block_on_time);
                $duration = $startTime->diffInMinutes($endTime);

                // set pirep status to completed
                $pirep->fuel_used = $request->fuel_used;
                $pirep->distance = $request->distance;
                $pirep->flight_time = $duration;
                $pirep->landing_rate = $request->landing_rate;
                $pirep->landing_pitch = $request->landing_pitch;
                $pirep->landing_bank = $request->landing_bank;
                $pirep->landing_lat = $request->landing_lat;
                $pirep->landing_lon = $request->landing_lon;
                $pirep->state = PirepState::ACCEPTED;
                $pirep->status = PirepStatus::ARRIVED;
                $pirep->submitted_at = Carbon::now('UTC');
                $pirep->block_off_time = $startTime;
                $pirep->block_on_time = $endTime;
                $pirep->aircraft_used = $request->aircraft_used;
                $pirep->sim_used = $request->sim_used;
                $pirep->bt_version = $agent;
                $pirep->engine_active_start = $request->engine_hotstart ?? false;
                $pirep->save();

                if (!$pirep->is_empty) {
                    // update cargo and contract
                    $pc = PirepCargo::where('pirep_id', $pirep->id)->get();
                    foreach ($pc as $c) {
                        $contractCargo = Contract::find($c->contract_cargo_id);
                        $this->updateContractCargoProgress->execute($contractCargo, $pirep->arrAirport, $pirep);
                    }
                }

                if ($pirep->tour_id) {
                    $this->checkTourProgress->execute($pirep);
                }

                // process points and financials
                $this->processPirepFinancials->execute($pirep);
                $this->calculatePirepPoints->execute($pirep);
                // add total to pirep
                $this->setPirepTotalScore->execute($pirep);

                return $pirep;
            }, 3);

            if (!$filed) {
                return response()->json(['message' => 'Pirep already submitted']);
            }
            $pirep = $filed;

            // dispatch completed event (updates cargo/contract, resets aircraft, checks rank and awards)
            PirepFiled::dispatch($pirep);

            return response()->json(['message' => 'Pirep successfully submitted']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['message' => 'Pirep not found'], 404);
        } catch (\Exception $e) {
            Log::error($e->getMessage(), $e->getTrace());
            return response()->json(['message' => 'The flight could not be submitted. Please try again.'], 400);
        }
    }
}
