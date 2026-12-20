<?php

use App\Models\Enums\AircraftType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * aircraft_type was added with a default of 0 (Other), so most types were
 * never classified. Fill in the known ones by ICAO type code, only where
 * still Other, so nothing an admin has set is changed. Types with no
 * matching class (3+ engine pistons, 4-engine turboprops, single jets)
 * stay Other.
 */
return new class () extends Migration {
    private const TYPES = [
        AircraftType::PISTON_SINGLE->value => [
            'C172', 'CC19', 'SAVG', 'C170', 'C140', 'CH70', 'PT17', 'PA28', 'M20P', 'BE36',
            'C152', 'C182', 'P28A', 'FOX', 'DR40', 'DA40', 'F15', 'BE35', 'DHC2', 'PZ04',
            'PA24', 'C207', 'AN2', 'G17S', 'O1', 'C195', 'S22T', 'HUSK', 'C206', 'DH82',
            'J3', 'C185', 'T210', 'NORS', 'MAUL', 'AP32',
        ],
        AircraftType::PISTON_TWIN->value => [
            'BN2A', 'G21', 'PA34', 'C337', 'C414', 'C310', 'BE58', 'PA44', 'G44', 'DA62',
            'B247', 'BE18', 'P38L', 'DC3', 'EXDE', 'DHC4', 'L10', 'P06T', 'BE60', 'B60G',
            'DA42', 'B58T', 'AEST',
        ],
        AircraftType::TURBOPROP_SINGLE->value => [
            'C208', 'PC6T', 'KODI', 'TBM9', 'PC12', 'P750', 'TBM850', 'M500',
        ],
        AircraftType::TURBOPROP_TWIN->value => [
            'B350', 'DHC6', 'MU2', 'C160', 'B60T', 'SH33', 'SH36', 'SC7', '121A', 'F406', 'F27',
        ],
        AircraftType::JET_TWIN->value => [
            'LJ35', 'F28', 'C510',
        ],
    ];

    public function up(): void
    {
        foreach (self::TYPES as $aircraftType => $codes) {
            DB::table('fleets')
                ->where('aircraft_type', AircraftType::OTHER->value)
                ->whereIn('type', $codes)
                ->update(['aircraft_type' => $aircraftType]);
        }
    }

    public function down(): void
    {
        // Data only: there's no telling afterwards which types were Other
        // before, so this isn't reversed.
    }
};
