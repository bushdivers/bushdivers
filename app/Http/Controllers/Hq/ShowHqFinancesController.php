<?php

namespace App\Http\Controllers\Hq;

use App\Http\Controllers\Controller;
use App\Models\Aircraft;
use App\Models\Enums\AircraftStatus;
use App\Services\Aircraft\CalcAircraftSalePrice;
use App\Services\Finance\CalcCompanyFixedCosts;
use App\Services\Finance\CompanyLedger;
use App\Services\Finance\DescribeCompanyHealth;
use App\Services\Hq\CountCompanyAssets;
use Inertia\Inertia;
use Inertia\Response;

class ShowHqFinancesController extends Controller
{
    public const PER_PAGE = 25;
    public const HISTORY_MONTHS = 12;

    public function __construct(
        protected CompanyLedger $ledger,
        protected CountCompanyAssets $countCompanyAssets,
        protected CalcCompanyFixedCosts $calcCompanyFixedCosts,
        protected CalcAircraftSalePrice $calcAircraftSalePrice,
        protected DescribeCompanyHealth $describeCompanyHealth
    ) {
    }

    /**
     * The company's money: balance, this month, fixed costs and fleet value;
     * income and costs by month with a health read and where the money went
     * (deferred); and every transaction, loaded as the pilot scrolls.
     */
    public function __invoke(): Response
    {
        $balance = $this->ledger->balance();
        $fleet = Aircraft::with('fleet')
            ->isFleet()
            ->where('is_ferry', false)
            ->where('status', '!=', AircraftStatus::SCRAPPED)
            ->get();

        return Inertia::render('Hq/Finances', [
            'counts' => $this->countCompanyAssets->execute(),
            'summary' => [
                'balance' => $balance,
                'changeThisMonth' => $this->ledger->changeThisMonth(),
                'fixedCosts' => $this->calcCompanyFixedCosts->execute(),
                'fleetValue' => round($fleet->sum(fn (Aircraft $ac) => $this->calcAircraftSalePrice->execute($ac)), 2),
                'fleetCount' => $fleet->count(),
            ],
            'months' => Inertia::defer(fn () => $this->ledger->months(self::HISTORY_MONTHS), 'charts'),
            'health' => Inertia::defer(
                fn () => $this->describeCompanyHealth->execute($balance, $this->ledger->months(self::HISTORY_MONTHS)),
                'charts'
            ),
            'costs' => Inertia::defer(fn () => $this->ledger->costsThisMonth(), 'charts'),
            'transactionCount' => $this->ledger->transactions()->count(),
            'transactions' => Inertia::scroll(function () {
                $page = $this->ledger->transactions()->paginate(self::PER_PAGE);

                return $page->setCollection($this->ledger->describe($page->getCollection()));
            }),
        ]);
    }
}
