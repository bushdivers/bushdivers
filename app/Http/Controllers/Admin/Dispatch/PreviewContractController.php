<?php

namespace App\Http\Controllers\Admin\Dispatch;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Models\CargoType;
use App\Services\Contracts\CalcContractValue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PreviewContractController extends Controller
{
    public function __construct(protected CalcContractValue $calcContractValue)
    {
    }

    /**
     * What the contract creator's form adds up to so far: the airports it
     * names, the distance between them, and the pay before the expiry
     * bonus (generated contracts pay more the sooner they expire).
     */
    public function __invoke(Request $request): JsonResponse
    {
        $from = $this->airport($request->query('from'));
        $to = $this->airport($request->query('to'));
        $cargo = CargoType::find($request->integer('cargo_type_id'));
        $qty = max(0, $request->integer('qty'));
        $distance = $from && $to ? $from->distanceTo($to) : null;

        return response()->json([
            'from' => $this->describe($from),
            'to' => $this->describe($to),
            'distance' => $distance === null ? null : (int) round($distance),
            'basePay' => $distance !== null && $cargo && $qty > 0
                ? $this->calcContractValue->execute($cargo->type, $qty, $distance)
                : null,
        ]);
    }

    protected function airport(mixed $icao): ?Airport
    {
        $icao = strtoupper(trim((string) $icao));

        return strlen($icao) >= 3 ? Airport::where('identifier', $icao)->first() : null;
    }

    protected function describe(?Airport $a): ?array
    {
        return $a ? [
            'icao' => $a->identifier,
            'name' => $a->name,
            'location' => collect([$a->location, $a->country])->filter()->implode(', '),
        ] : null;
    }
}
