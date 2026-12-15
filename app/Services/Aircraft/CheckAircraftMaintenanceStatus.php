<?php

namespace App\Services\Aircraft;

use App\Models\Aircraft;
use Carbon\Carbon;

class CheckAircraftMaintenanceStatus
{
    public function execute(Aircraft $aircraft): array
    {
        $aircraft->loadMissing(['fleet', 'engines']);
        // The annual inspection is due a year after the last one (as Aircraft::maintenanceStatus).
        $oneYearAgo = Carbon::now()->subYear();
        $status = ['tbo' => false, '100hr' => false, 'annual' => false];
        if ($aircraft->last_inspected_at && $aircraft->last_inspected_at->lessThan($oneYearAgo)) {
            $status['annual'] = true;
        }
        // check tbo and 100hr
        foreach ($aircraft->engines as $engine) {
            if ($engine->mins_since_tbo >= $aircraft->fleet->tbo_mins) {
                $status['tbo'] = true;
            }
            if ($engine->mins_since_100hr >= (100 * 60)) {
                $status['100hr'] = true;
            }
        }

        return $status;
    }
}
