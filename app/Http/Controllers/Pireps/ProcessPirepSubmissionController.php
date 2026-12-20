<?php

namespace App\Http\Controllers\Pireps;

use App\Events\PirepFiled;
use App\Http\Requests\ManualPirepRequest;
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
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessPirepSubmissionController extends Controller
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
        CheckTourProgress $checkTourProgress,
    ) {
        $this->updateContractCargoProgress = $updateContractCargoProgress;
        $this->processPirepFinancials = $processPirepFinancials;
        $this->calculatePirepPoints = $calculatePirepPoints;
        $this->setPirepTotalScore = $setPirepTotalScore;
        $this->checkTourProgress = $checkTourProgress;
    }

    /**
     * Handle a manual pirep submission
     */
    public function __invoke(ManualPirepRequest $request): RedirectResponse
    {
        try {
            /**
             * @var Pirep
             */
            $pirep = Pirep::with(['arrAirport'])
                ->where('id', $request->pirep_id)
                ->where('user_id', Auth::user()->id)
                ->whereIn('state', [PirepState::DISPATCH, PirepState::IN_PROGRESS])
                ->firstOrFail();

            $blockOffTime = Carbon::now('UTC')->subMinutes($request->flight_time_mins);

            // Lock the pirep so a double click can't pay the flight twice.
            $filed = DB::transaction(function () use ($pirep, $blockOffTime, $request) {
                $pirep = Pirep::with(['arrAirport'])->lockForUpdate()->findOrFail($pirep->id);
                if (!in_array($pirep->state, [PirepState::DISPATCH, PirepState::IN_PROGRESS])) {
                    return false;
                }

                $pirep->fuel_used = abs($request->fuel_used);
                $pirep->distance = $request->distance;
                $pirep->flight_time = $request->flight_time_mins;

                $pirep->current_lat = $pirep->arrAirport->lat;
                $pirep->current_lon = $pirep->arrAirport->lon;

                $pirep->landing_rate = 0;
                $pirep->landing_pitch = 0;
                $pirep->landing_bank = 0;
                $pirep->landing_lat = $pirep->current_lat;
                $pirep->landing_lon = $pirep->current_lon;
                $pirep->state = PirepState::REVIEW;
                $pirep->status = PirepStatus::ARRIVED;
                $pirep->submitted_at = Carbon::now('UTC');
                $pirep->block_off_time = $blockOffTime;
                $pirep->block_on_time = Carbon::now('UTC');
                $pirep->is_manual = true;
                $pirep->sim_used = null;
                $pirep->bt_version = 'Manual PIREP';
                $pirep->save();

                $pc = PirepCargo::where('pirep_id', $pirep->id)->get();
                foreach ($pc as $c) {
                    $contractCargo = Contract::find($c->contract_cargo_id);
                    $this->updateContractCargoProgress->execute($contractCargo, $pirep->arrAirport, $pirep);
                }

                // process points and financials
                if ($pirep->tour_id) {
                    $this->checkTourProgress->execute($pirep);
                }
                $this->processPirepFinancials->execute($pirep);
                $this->calculatePirepPoints->execute($pirep);
                // add total to pirep
                $this->setPirepTotalScore->execute($pirep);

                return $pirep;
            }, 3);

            if (!$filed) {
                return redirect()->back()->with(['error' => 'Pirep already submitted']);
            }

            PirepFiled::dispatch($filed);
        } catch (ModelNotFoundException) {
            return redirect()->back()->with(['error' => 'Incorrect dispatch/pirep id']);
        } catch (\Exception $e) {
            Log::warning('Error processing manual pirep submission', [
                'user_id' => Auth::user()->id,
                'pirep_id' => $request->pirep_id,
                'error' => $e->getMessage(),
            ]);
            return redirect()->back()->with(['error' => 'Cannot process pirep']);
        }


        return redirect('/logbook')->with(['success' => 'Pirep submitted for review']);
    }
}
