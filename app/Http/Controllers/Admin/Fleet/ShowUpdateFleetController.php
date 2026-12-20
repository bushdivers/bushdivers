<?php

namespace App\Http\Controllers\Admin\Fleet;

use App\Http\Controllers\Controller;
use App\Models\Fleet;
use App\Services\Admin\DescribeFleetForEdit;
use Inertia\Inertia;
use Inertia\Response;

class ShowUpdateFleetController extends Controller
{
    public function __construct(protected DescribeFleetForEdit $describe)
    {
    }

    /** An aircraft type's details, images, liveries and variants. */
    public function __invoke(int $id): Response
    {
        return Inertia::render('Admin/FleetEdit', [
            'fleet' => $this->describe->fleet(Fleet::findOrFail($id)),
            ...$this->describe->options(),
        ]);
    }
}
