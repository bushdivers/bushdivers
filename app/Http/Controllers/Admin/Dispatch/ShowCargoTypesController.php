<?php

namespace App\Http\Controllers\Admin\Dispatch;

use App\Http\Controllers\Controller;
use App\Models\CargoType;
use App\Models\Contract;
use App\Models\Enums\CargoType as CargoKind;
use Inertia\Inertia;
use Inertia\Response;

class ShowCargoTypesController extends Controller
{
    /**
     * What contracts can carry, with how many open contracts carry each.
     * Contracts keep the type's name, so editing or deleting a type leaves
     * open contracts as they are.
     */
    public function __invoke(): Response
    {
        $open = Contract::query()
            ->where('is_available', true)
            ->where('expires_at', '>=', now())
            ->selectRaw('cargo, cargo_type, count(*) as n')
            ->groupBy('cargo', 'cargo_type')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->cargo_type->value.':'.$r->cargo => (int) $r->n]);

        return Inertia::render('Admin/CargoTypes', [
            'cargoTypes' => CargoType::query()
                ->orderBy('type')
                ->orderBy('text')
                ->get()
                ->map(fn (CargoType $c) => [
                    'id' => $c->id,
                    'name' => $c->text,
                    'kind' => $c->type === CargoKind::Cargo ? 'cargo' : 'passenger',
                    'minSplit' => (int) $c->min_cargo_split,
                    'openContracts' => $open[$c->type->value.':'.$c->text] ?? 0,
                ]),
        ]);
    }
}
