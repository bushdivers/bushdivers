<?php

namespace App\Services\Contracts;

use App\Models\Airport;

class TopUpContracts
{
    /** Airports with more available contracts than this are left alone. */
    private const THRESHOLD = 20;

    public function __construct(
        protected GetNumberToGenerate $getNumberToGenerate,
        protected GenerateContracts $generateContracts,
        protected StoreContracts $storeContracts,
    ) {
    }

    public function isNeeded(Airport $airport, int $currentCount): bool
    {
        return $this->numberToGenerate($airport, $currentCount) > 0;
    }

    public function execute(Airport $airport, int $currentCount): void
    {
        $number = $this->numberToGenerate($airport, $currentCount);
        if ($number <= 0) {
            return;
        }

        $contracts = $this->generateContracts->execute($airport, $number);
        if ($contracts !== null) {
            $this->storeContracts->execute($contracts);
        }
    }

    private function numberToGenerate(Airport $airport, int $currentCount): int
    {
        if ($currentCount > self::THRESHOLD) {
            return 0;
        }

        return $this->getNumberToGenerate->execute($airport, $currentCount);
    }
}
