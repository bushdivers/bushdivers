<?php

namespace App\Http\Controllers\Admin\Fleet;

use App\Http\Controllers\Controller;
use App\Services\Admin\DescribeFleetForEdit;
use Inertia\Inertia;
use Inertia\Response;

class ShowCreateFleetController extends Controller
{
    public function __construct(protected DescribeFleetForEdit $describe)
    {
    }

    /** A blank aircraft type; variants and images come after it's saved. */
    public function __invoke(): Response
    {
        return Inertia::render('Admin/FleetEdit', [
            'fleet' => null,
            ...$this->describe->options(),
        ]);
    }
}
