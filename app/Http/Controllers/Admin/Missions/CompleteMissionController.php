<?php

namespace App\Http\Controllers\Admin\Missions;

use App\Http\Controllers\Controller;
use App\Models\CommunityJob;
use App\Models\CommunityJobContract;
use App\Models\Contract;
use App\Models\Enums\AirlineTransactionTypes;
use App\Models\Enums\TransactionTypes;
use App\Services\Finance\AddAirlineTransaction;
use App\Services\Finance\AddUserTransaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CompleteMissionController extends Controller
{
    protected AddAirlineTransaction $addAirlineTransaction;
    protected AddUserTransaction $addUserTransaction;

    public function __construct(AddAirlineTransaction $addAirlineTransaction, AddUserTransaction $addUserTransaction)
    {
        $this->addAirlineTransaction = $addAirlineTransaction;
        $this->addUserTransaction = $addUserTransaction;
    }

    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, CommunityJob $communityJob): RedirectResponse
    {
        $communityJob->is_completed = 1;
        $communityJob->completed_at = Carbon::now();
        $communityJob->save();

        // If this is a hub event, unlock the hub
        if ($communityJob->hub_airport_id) {
            $hubAirport = $communityJob->hubAirport;
            if ($hubAirport) {
                $hubAirport->hub_in_progress = false;
                $hubAirport->has_avgas = true;
                $hubAirport->has_jetfuel = true;
                $hubAirport->avgas_qty = null;
                $hubAirport->jetfuel_qty = null;
                $hubAirport->save();
            }

            // Find remaining ferry flights and remove ferry status
            $ferryFlights = $hubAirport->ferryFlights()->where('is_ferry', true)->get();
            foreach ($ferryFlights as $flight) {
                $flight->is_ferry = false;
                $flight->ferry_user_id = null;
                $flight->ferry_distance = null;
                $flight->save();
            }
        }

        // find recurring
        $jobs = CommunityJobContract::where('community_job_id', $communityJob->id)->get();
        foreach ($jobs as $job) {
            if ($job->is_recurring) {
                $job->is_completed = 1;
                $job->completed_at = Carbon::now();
                $job->save();
            }
            // The bonus goes to whoever delivered each contract. Shared
            // contracts lose their user_id after every leg, so use the pilot
            // of the flight that completed it.
            $jobContracts = Contract::query()
                ->join('pireps', 'pireps.id', '=', 'contracts.completed_pirep')
                ->where('contracts.community_job_contract_id', $job->id)
                ->where('contracts.is_completed', true)
                ->select('contracts.contract_value', 'pireps.user_id as delivered_by')
                ->get();

            foreach ($jobContracts as $contract) {
                $userId = $contract->delivered_by;

                $this->addAirlineTransaction->execute(AirlineTransactionTypes::ContractExpenditure, round($contract->contract_value / 2), 'Community Bonus');
                $this->addUserTransaction->execute($userId, TransactionTypes::Bonus, round($contract->contract_value / 2));
            }
        }

        return redirect()->back()->with(['success' => 'Mission completed.']);
    }
}
