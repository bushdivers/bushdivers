<?php

namespace App\Http\Controllers\Admin\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Fleet;
use Inertia\Inertia;
use Inertia\Response;

class ShowCreateFleetVariantController extends Controller
{
    /** A blank variant of an aircraft type. */
    public function __invoke(int $id): Response
    {
        $fleet = Fleet::withCount('variants')->findOrFail($id);

        return Inertia::render('Admin/FleetVariantEdit', [
            'fleet' => ['id' => $fleet->id, 'type' => $fleet->type, 'name' => $fleet->displayName(), 'variants' => (int) $fleet->variants_count],
            'variant' => null,
        ]);
    }
}
