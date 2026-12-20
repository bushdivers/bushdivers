<?php

namespace App\Services\Contracts;

use App\Models\Airport;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class TakeContract
{
    public function __construct(
        protected GenerateContracts $generateContracts,
        protected StoreContracts $storeContracts,
    ) {
    }

    /**
     * Assigns a contract to a pilot. Returns false if another pilot has it.
     *
     * The claim is one conditional update, so two pilots taking the same
     * contract at once can't both succeed.
     */
    public function execute(Contract $contract, User $user): bool
    {
        $claimed = Contract::whereKey($contract->id)
            ->where(fn ($q) => $q->whereNull('user_id')->orWhere('user_id', $user->id))
            ->update(['is_available' => false, 'user_id' => $user->id]);

        if ($claimed === 0) {
            return false;
        }

        $this->ensureReturnToHub($contract);
        Cache::forget($contract->dep_airport_id.'-contracts');

        return true;
    }

    /** Make sure a pilot flying to an outstation can get back to a hub. */
    private function ensureReturnToHub(Contract $contract): void
    {
        $airport = Airport::findOrFail($contract->arr_airport_id);
        if ($airport->is_hub) {
            return;
        }

        $hasHubContract = Contract::where('dep_airport_id', $airport->id)
            ->where('is_available', true)
            ->whereHas('arrAirport', fn ($q) => $q->where('is_hub', true))
            ->exists();

        if (!$hasHubContract) {
            $contracts = $this->generateContracts->execute($airport, 1, true);
            if ($contracts) {
                $this->storeContracts->execute($contracts);
            }
        }
    }
}
