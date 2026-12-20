<?php

namespace App\Http\Controllers\Admin\Dispatch;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminAddDispatch;
use App\Models\CargoType;
use App\Models\Enums\CargoType as CargoKind;
use Inertia\Inertia;
use Inertia\Response;

class ShowCreateDispatchController extends Controller
{
    /** The contract creator, with the cargo types to pick from. */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/CreateContract', [
            'cargoTypes' => CargoType::query()
                ->orderBy('type')
                ->orderBy('text')
                ->get()
                ->map(fn (CargoType $c) => [
                    'id' => $c->id,
                    'name' => $c->text,
                    'kind' => $c->type === CargoKind::Cargo ? 'cargo' : 'passenger',
                    'minSplit' => (int) $c->min_cargo_split,
                ]),
            'maxCopies' => AdminAddDispatch::MAX_COPIES,
            'maxQty' => AdminAddDispatch::MAX_QTY,
        ]);
    }
}
