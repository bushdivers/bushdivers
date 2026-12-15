<?php

namespace App\Http\Controllers\Admin\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Fleet;
use App\Models\FleetVariant;
use App\Services\Admin\DescribeFleetForEdit;
use Inertia\Inertia;
use Inertia\Response;

class ShowUpdateFleetVariantController extends Controller
{
    public function __construct(protected DescribeFleetForEdit $describe)
    {
    }

    /** One variant of an aircraft type. */
    public function __invoke(int $id, int $variantId): Response
    {
        $fleet = Fleet::withCount('variants')->findOrFail($id);
        $variant = FleetVariant::where('fleet_id', $fleet->id)->findOrFail($variantId);

        return Inertia::render('Admin/FleetVariantEdit', [
            'fleet' => ['id' => $fleet->id, 'type' => $fleet->type, 'name' => $fleet->displayName(), 'variants' => (int) $fleet->variants_count],
            'variant' => $this->describe->variant($variant),
        ]);
    }
}
