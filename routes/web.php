<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Public pages
Route::get('/', \App\Http\Controllers\General\ShowHomeController::class)
    ->name('home');
Route::get('/privacy', function () {
    return \Inertia\Inertia::render('General/Privacy');
})->name('privacy');

Route::get('/download', \App\Http\Controllers\Tracker\DownloadTrackerController::class)
    ->name('download');

// Auth
Route::get('/register', \App\Http\Controllers\Auth\ShowRegisterFormController::class)
    ->name('register.index');
Route::post('/register', \App\Http\Controllers\Auth\RegisterNewUserController::class)
    ->name('register');
Route::get('/login', \App\Http\Controllers\Auth\ShowLoginFormController::class)
    ->name('login.index');
Route::post('/login', \App\Http\Controllers\Auth\AuthenticateUserController::class)
    ->name('login');
Route::get('/password', \App\Http\Controllers\Auth\ShowPasswordRequestController::class)
    ->name('password.request.index');
Route::post('/password', \App\Http\Controllers\Auth\RequestPasswordResetController::class)
    ->name('password.request');
Route::get('/password/reset', \App\Http\Controllers\Auth\ShowPasswordResetController::class)
    ->name('password.reset.index');
Route::post('/password/reset', \App\Http\Controllers\Auth\ResetPasswordController::class)
    ->name('password.reset');
Route::post('/error', \App\Http\Controllers\General\ReportWebErrorController::class)
    ->name('error.report');
Route::get('/error', \App\Http\Controllers\General\ShowWebErrorController::class)
    ->name('error');

Route::middleware('auth')->group(function () {
    Route::get('/logout', \App\Http\Controllers\Auth\LogoutUserController::class)
        ->name('logout');
    Route::permanentRedirect('/finances', '/bushdivers-hq/finances');

    Route::get('/live-flights', \App\Http\Controllers\Pireps\ShowLiveFlightsController::class)
        ->name('flights.map');
    Route::get('/ranks', \App\Http\Controllers\General\ShowRanksController::class)
        ->name('ranks');

    // Crew
    Route::get('/dashboard', \App\Http\Controllers\Crew\ShowDashboardController::class)
        ->name('dashboard');
    Route::any('/roster', \App\Http\Controllers\Crew\ShowPilotRosterController::class)
        ->name('roster');
    Route::get('/pilots/{user}', \App\Http\Controllers\Crew\ShowPilotController::class)
        ->name('pilots.show');
    Route::get('/profile', \App\Http\Controllers\Crew\ShowProfileController::class)
        ->name('profile.index');
    Route::get('/profile/edit', \App\Http\Controllers\Crew\ShowEditProfileController::class)
        ->name('profile.edit');
    Route::put('/profile', \App\Http\Controllers\Crew\UpdateProfileController::class)
        ->name('profile.update');
    Route::post('/profile/reset', \App\Http\Controllers\Crew\ResetCareerController::class)
        ->name('profile.reset');
    Route::get('/logbook', \App\Http\Controllers\Pireps\ShowLogbookController::class)
        ->name('logbook');
    Route::get('/logbook/{pirep}', \App\Http\Controllers\Pireps\ShowPirepController::class)
        ->name('logbook.detail');
    Route::get('/jumpseat', \App\Http\Controllers\Crew\ShowJumpseatController::class)
        ->name('jumpseat');
    Route::post('/jumpseat', \App\Http\Controllers\Crew\ProcessJumpseatController::class)
        ->name('jumpseat.process');
    Route::get('/my-finances', \App\Http\Controllers\Crew\ShowUserFinancesController::class)
        ->name('crew.finances');
    Route::post('/loans', \App\Http\Controllers\Loans\ApplyForLoanController::class)
        ->name('loans.apply');
    Route::patch('/loans/auto-pay', \App\Http\Controllers\Loans\UpdateLoanAutoPayController::class)
        ->name('loans.auto-pay');

    Route::get('/resources', \App\Http\Controllers\Resources\ShowResourcesController::class)
        ->name('resources');
    Route::post('/resources', \App\Http\Controllers\Resources\AddResourceController::class)
        ->name('resources.add');

    // Airports
    Route::get('/airports/{icao?}', \App\Http\Controllers\Airports\ShowAirportController::class)
        ->name('airport');
    Route::post('/airports/{icao}/contracts', \App\Http\Controllers\Contracts\GenerateAirportContractsController::class)
        ->name('contracts.generate');
    Route::get('/airports/{icao}/metar', \App\Http\Controllers\Airports\ShowAirportMetarController::class)
        ->name('airport.metar');
    Route::post('/contracts/{contract}/take', \App\Http\Controllers\Contracts\TakeContractController::class)
        ->name('contracts.take');
    Route::post('/contracts/{contract}/share', \App\Http\Controllers\Contracts\ShareContractController::class)
        ->name('contracts.share');
    Route::post('/contracts/{contract}/release', \App\Http\Controllers\Contracts\ReleaseContractController::class)
        ->name('contracts.release');

    Route::middleware('role:airport_manager')->group(function () {
        Route::post('/airports/maintenance/rename', \App\Http\Controllers\Airports\RenameAirportController::class)
            ->name('airport.rename');

        // Third-party airport management
        Route::get('/admin/airports', \App\Http\Controllers\Admin\Airports\ShowAirportsController::class)
            ->name('admin.airports');
        Route::get('/admin/airports/create', \App\Http\Controllers\Admin\Airports\ShowCreateAirportController::class)
            ->name('admin.airports.create');
        Route::post('/admin/airports/create', \App\Http\Controllers\Admin\Airports\CreateAirportController::class)
            ->name('admin.airports.store');
        Route::post('/admin/airports/bulk-upload', \App\Http\Controllers\Admin\Airports\BulkUploadAirportsController::class)
            ->name('admin.airports.bulk-upload');
        Route::get('/admin/airports/edit/{id}', \App\Http\Controllers\Admin\Airports\ShowEditAirportController::class)
            ->name('admin.airports.edit');
        Route::post('/admin/airports/edit/{id}', \App\Http\Controllers\Admin\Airports\UpdateAirportController::class)
            ->name('admin.airports.update');
        Route::delete('/admin/airports/{id}', \App\Http\Controllers\Admin\Airports\DeleteAirportController::class)
            ->name('admin.airports.delete');
        Route::get('/admin/airports/base', \App\Http\Controllers\Admin\Airports\ShowBaseAirportController::class)
            ->name('admin.airports.base.show');
        Route::post('/admin/airports/base/edit', \App\Http\Controllers\Admin\Airports\EditBaseAirportController::class)
            ->name('admin.airports.base.edit');
    });

    // Tours
    Route::get('/tours', \App\Http\Controllers\Tours\ShowToursController::class)
        ->name('tours');
    Route::get('/tours/{id}', \App\Http\Controllers\Tours\ShowTourController::class)
        ->name('tour.detail');
    Route::post('/tours/{id}/join', \App\Http\Controllers\Tours\JoinTourController::class)
        ->name('tour.join');

    // community
    Route::get('/community', \App\Http\Controllers\Community\ShowCommunityController::class)
        ->name('community');

    // Aircraft/Fleet
    Route::get('/aircraft/{id}', \App\Http\Controllers\Fleet\ShowAircraftController::class)
        ->name('aircraft');
    Route::get('/rentals/{icao?}', \App\Http\Controllers\Rentals\ShowRentalAircraftController::class)
        ->name('rentals');
    Route::post('/rentals', \App\Http\Controllers\Rentals\RentAircraftController::class)
        ->name('rentals.rent');
    Route::post('/rentals/end/{id}', \App\Http\Controllers\Rentals\EndRentalController::class)
        ->name('rentals.end');
    Route::post('/rentals/{rental}/extend', \App\Http\Controllers\Rentals\ExtendRentalController::class)
        ->name('rentals.extend');

    Route::post('/aircraft/maintenance', \App\Http\Controllers\Fleet\PerformMaintenanceController::class)
        ->name('aircraft.maintenance');
    Route::post('/aircraft/{aircraft}/hub', \App\Http\Controllers\Aircraft\UpdateAircraftHubController::class)
        ->name('aircraft.hub.update');

    // Bush Divers HQ
    Route::get('/bushdivers-hq', \App\Http\Controllers\Hq\ShowHqOverviewController::class)
        ->name('hq');
    Route::get('/bushdivers-hq/fleet', \App\Http\Controllers\Hq\ShowHqFleetController::class)
        ->name('hq.fleet');
    Route::get('/bushdivers-hq/hubs', \App\Http\Controllers\Hq\ShowHqHubsController::class)
        ->name('hq.hubs');
    Route::get('/bushdivers-hq/finances', \App\Http\Controllers\Hq\ShowHqFinancesController::class)
        ->name('hq.finances');

    Route::middleware('role:fleet_manager')->group(function () {
        Route::post('/aircraft/maintenance/relocate', \App\Http\Controllers\Fleet\RelocateMaintenanceController::class)
            ->name('aircraft.relocate');
    });

    // marketplace
    Route::get('/marketplace/{buyer}', \App\Http\Controllers\MarketPlace\ShowMarketPlaceController::class)
        ->name('marketplace');
    Route::get('/marketplace/purchase/new/{fleet}/{buyer}', \App\Http\Controllers\MarketPlace\ShowPurchaseNewController::class)
        ->name('marketplace.new');
    Route::get('/marketplace/list/used/{fleet}/{buyer}', \App\Http\Controllers\MarketPlace\ShowUsedAircraftController::class)
        ->name('marketplace.list.used');
    Route::get('/marketplace/purchase/used/{id}/{buyer}', \App\Http\Controllers\MarketPlace\ShowPurchaseUsedController::class)
        ->name('marketplace.used');
    Route::post('/marketplace/purchase/{buyer}', \App\Http\Controllers\MarketPlace\PurchaseController::class)
        ->name('marketplace.purchase');
    Route::get('/my-aircraft', \App\Http\Controllers\Aircraft\ShowMyAircraftController::class)
        ->name('aircraft.mine');
    Route::post('/marketplace/sell/{id}/{seller}', \App\Http\Controllers\MarketPlace\SellAircraftController::class)
        ->name('marketplace.sell');

    // Trips
    Route::get('/trips', \App\Http\Controllers\Trips\ShowTripsController::class)
        ->name('trips.index');
    Route::get('/trips/create', \App\Http\Controllers\Trips\ShowCreateTripController::class)
        ->name('trips.create');
    Route::post('/trips', \App\Http\Controllers\Trips\CreateTripController::class)
        ->name('trips.store');
    Route::get('/trips/{trip}', \App\Http\Controllers\Trips\ShowTripController::class)
        ->name('trips.show');
    Route::get('/trips/{trip}/load', \App\Http\Controllers\Trips\ShowTripLoadController::class)
        ->name('trips.load');
    Route::get('/trips/{trip}/aircraft', \App\Http\Controllers\Trips\ShowTripAircraftController::class)
        ->name('trips.aircraft');
    Route::patch('/trips/{trip}', \App\Http\Controllers\Trips\UpdateTripController::class)
        ->name('trips.update');
    Route::delete('/trips/{trip}', \App\Http\Controllers\Trips\DeleteTripController::class)
        ->name('trips.destroy');
    Route::post('/trips/{trip}/stops', \App\Http\Controllers\Trips\AddTripStopController::class)
        ->name('trips.stops.store');
    Route::delete('/trips/{trip}/stops/{stop}', \App\Http\Controllers\Trips\RemoveTripStopController::class)
        ->scopeBindings()
        ->name('trips.stops.destroy');
    Route::post('/trips/{trip}/contracts/{contract}', \App\Http\Controllers\Trips\AddTripContractController::class)
        ->name('trips.contracts.store');
    Route::delete('/trips/{trip}/contracts/{contract}', \App\Http\Controllers\Trips\RemoveTripContractController::class)
        ->name('trips.contracts.destroy');
    Route::post('/trips/{trip}/finalise', \App\Http\Controllers\Trips\FinaliseTripController::class)
        ->name('trips.finalise');
    Route::delete('/trips/{trip}/finalise', \App\Http\Controllers\Trips\UnfinaliseTripController::class)
        ->name('trips.unfinalise');
    Route::post('/trips/{trip}/top-up', \App\Http\Controllers\Trips\TopUpTripContractsController::class)
        ->name('trips.top-up');

    // Flights
    Route::get('/dispatch', \App\Http\Controllers\Dispatch\ShowDispatchController::class)
        ->name('dispatch');
    Route::post('/dispatch', \App\Http\Controllers\Dispatch\CreateDispatchController::class)
        ->name('dispatch.create');
    Route::post('/dispatch/cancel', \App\Http\Controllers\Dispatch\CancelDispatchController::class)
        ->name('dispatch.cancel');
    Route::post('/contracts/custom', \App\Http\Controllers\Contracts\CreateCustomRouteController::class)
        ->name('contracts.custom');
    Route::post('/contracts/fuel', \App\Http\Controllers\Contracts\CreateFuelCargoContractController::class)
        ->name('contracts.fuel');
    Route::get('/pireps/submit', \App\Http\Controllers\Pireps\ShowPirepSubmissionController::class)
        ->name('pireps.submit');
    Route::post('/pireps/submit', \App\Http\Controllers\Pireps\ProcessPirepSubmissionController::class)
        ->name('pireps.process'); // Manual pirep acceptance

    Route::middleware('staff')->group(function () {
        Route::get('/admin/dashboard', \App\Http\Controllers\Admin\Dashboard\ShowDashboardController::class)
            ->name('admin.dashboard');
    });

    Route::middleware('role:fleet_admin')->group(function () {
        Route::get('/admin/fleet', \App\Http\Controllers\Admin\Fleet\ShowFleetListController::class)
            ->name('admin.fleet');
        Route::get('/admin/fleet/create', \App\Http\Controllers\Admin\Fleet\ShowCreateFleetController::class)
            ->name('admin.fleet.create');
        Route::post('/admin/fleet/create', \App\Http\Controllers\Admin\Fleet\CreateFleetController::class)
            ->name('admin.fleet.store');
        Route::get('/admin/fleet/edit/{id}', \App\Http\Controllers\Admin\Fleet\ShowUpdateFleetController::class)
            ->name('admin.fleet.edit');
        Route::post('/admin/fleet/edit/{id}', \App\Http\Controllers\Admin\Fleet\UpdateFleetController::class)
            ->name('admin.fleet.update');
        Route::delete('/admin/fleet/{id}', \App\Http\Controllers\Admin\Fleet\DeleteFleetController::class)
            ->name('admin.fleet.delete');
        Route::delete('/admin/aircraft/{id}', \App\Http\Controllers\Admin\Fleet\DeleteAircraftController::class)
            ->name('admin.aircraft.delete');
        Route::post('/admin/fleet/upload', \App\Http\Controllers\Admin\Fleet\FleetUploadController::class)
            ->name('admin.fleet.upload');

        Route::post('/admin/manufacturers', \App\Http\Controllers\Admin\Fleet\StoreManufacturerController::class)
            ->name('admin.manufacturers.store');
        Route::patch('/admin/manufacturers/{manufacturer}', \App\Http\Controllers\Admin\Fleet\UpdateManufacturerController::class)
            ->name('admin.manufacturers.update');
        Route::delete('/admin/manufacturers/{manufacturer}', \App\Http\Controllers\Admin\Fleet\DestroyManufacturerController::class)
            ->name('admin.manufacturers.destroy');

        Route::post('/admin/fleet/{id}/liveries', \App\Http\Controllers\Admin\Fleet\CreateLiveryController::class)
            ->name('admin.fleet.livery.store');
        Route::post('/admin/uploads/{id}', \App\Http\Controllers\Admin\UpdateLiveryController::class)
            ->name('admin.upload.update');

        // Fleet variants
        Route::get('/admin/fleet/{id}/variants/create', \App\Http\Controllers\Admin\Fleet\ShowCreateFleetVariantController::class)
            ->name('admin.fleet.variant.create');
        Route::post('/admin/fleet/{id}/variants', \App\Http\Controllers\Admin\Fleet\CreateFleetVariantController::class)
            ->name('admin.fleet.variant.store');
        Route::get('/admin/fleet/{id}/variants/{variantId}/edit', \App\Http\Controllers\Admin\Fleet\ShowUpdateFleetVariantController::class)
            ->name('admin.fleet.variant.edit');
        Route::post('/admin/fleet/{id}/variants/{variantId}', \App\Http\Controllers\Admin\Fleet\UpdateFleetVariantController::class)
            ->name('admin.fleet.variant.update');
        Route::delete('/admin/fleet/{id}/variants/{variantId}', \App\Http\Controllers\Admin\Fleet\DeleteFleetVariantController::class)
            ->name('admin.fleet.variant.delete');
    });

    Route::middleware('role:tour_admin')->group(function () {
        Route::get('/admin/tours', \App\Http\Controllers\Admin\Tours\ShowToursController::class)
            ->name('admin.tours');
        Route::post('/admin/tours', \App\Http\Controllers\Admin\Tours\CreateTourController::class)
            ->name('admin.tours.create');
        Route::get('/admin/tours/{id}', \App\Http\Controllers\Admin\Tours\ShowTourDetailController::class)
            ->name('admin.tours.details');
        Route::delete('/admin/tours/{id}', \App\Http\Controllers\Admin\Tours\DeleteTourController::class)
            ->name('admin.tours.delete');
        Route::post('/admin/tours/{id}', \App\Http\Controllers\Admin\Tours\EditTourController::class)
            ->name('admin.tours.edit');
        Route::post('/admin/tours/{id}/publish', \App\Http\Controllers\Admin\Tours\PublishTourController::class)
            ->name('admin.tours.publish');
        Route::post('/admin/tours/{id}/fleet', \App\Http\Controllers\Admin\Tours\AddTourFleetController::class)
            ->name('admin.tours.add.fleet');
        Route::delete('/admin/tours/{tour}/fleet/{fleet}', \App\Http\Controllers\Admin\Tours\RemoveTourFleetController::class)
            ->name('admin.tours.remove.fleet');
        Route::post('/admin/tours/{id}/checkpoint', \App\Http\Controllers\Admin\Tours\AddTourCheckpointController::class)
            ->name('admin.tours.add.checkpoint');
        Route::get('/admin/missions', \App\Http\Controllers\Admin\Missions\ShowMissionsController::class)
            ->name('admin.missions');
        Route::get('/admin/missions/{communityJob}', \App\Http\Controllers\Admin\Missions\MissionDetailsController::class)
            ->name('admin.mission.details');
        Route::post('/admin/missions', \App\Http\Controllers\Admin\Missions\CreateMissionsController::class)
            ->name('admin.mission.create');
        Route::post('/admin/missions/{communityJob}', \App\Http\Controllers\Admin\Missions\SaveMissionController::class)
            ->name('admin.mission.edit');
        Route::delete('/admin/missions/{communityJob}', \App\Http\Controllers\Admin\Missions\DeleteMissionController::class)
            ->name('admin.mission.delete');
        Route::post('/admin/missions/{communityJob}/jobs', \App\Http\Controllers\Admin\Missions\AddJobController::class)
            ->name('admin.mission.add.job');
        Route::delete('/admin/missions/jobs/{communityJobContract}', \App\Http\Controllers\Admin\Missions\DeleteJobController::class)
            ->name('admin.mission.delete.job');
        Route::post('/admin/missions/jobs/{communityJobContract}/toggle-recurring', \App\Http\Controllers\Admin\Missions\ToggleJobRecurringController::class)
            ->name('admin.mission.job.toggle.recurring');
        Route::post('/admin/missions/jobs/{communityJobContract}/inject', \App\Http\Controllers\Admin\Missions\InjectJobToContractsController::class)
            ->name('admin.mission.job.inject');
        Route::post('/admin/missions/{communityJob}/jobs/bulk-upload', \App\Http\Controllers\Admin\Missions\BulkUploadJobsController::class)
            ->name('admin.mission.jobs.bulk.upload');
        Route::post('/admin/missions/{communityJob}/publish', \App\Http\Controllers\Admin\Missions\PublishMissionController::class)
            ->name('admin.mission.publish');
        Route::post('/admin/missions/{communityJob}/complete', \App\Http\Controllers\Admin\Missions\CompleteMissionController::class)
            ->name('admin.mission.complete');
        Route::post('/admin/aircraft/{aircraft}/ferry', \App\Http\Controllers\Admin\Missions\UpdateFerryController::class)
            ->name('admin.aircraft.ferry.update');
    });

    Route::middleware('role:dispatcher')->group(function () {
        Route::get('/admin/dispatch', \App\Http\Controllers\Admin\Dispatch\ShowCreateDispatchController::class)
            ->name('admin.dispatch');
        Route::post('/admin/dispatch', \App\Http\Controllers\Admin\Dispatch\CreateDispatchController::class)
            ->name('admin.dispatch.create');
        Route::get('/admin/dispatch/preview', \App\Http\Controllers\Admin\Dispatch\PreviewContractController::class)
            ->name('admin.dispatch.preview');

        Route::get('/admin/cargo-types', \App\Http\Controllers\Admin\Dispatch\ShowCargoTypesController::class)
            ->name('admin.cargo-types');
        Route::post('/admin/cargo-types', \App\Http\Controllers\Admin\Dispatch\StoreCargoTypeController::class)
            ->name('admin.cargo-types.store');
        Route::put('/admin/cargo-types/{id}', \App\Http\Controllers\Admin\Dispatch\UpdateCargoTypeController::class)
            ->name('admin.cargo-types.update');
        Route::delete('/admin/cargo-types/{id}', \App\Http\Controllers\Admin\Dispatch\DeleteCargoTypeController::class)
            ->name('admin.cargo-types.delete');
    });

    Route::middleware('admin')->group(function () {
        Route::get('/admin/pireps', \App\Http\Controllers\Admin\Pireps\ShowPirepsListController::class)
            ->name('admin.pireps');
        Route::post('/admin/pireps/approve-older', \App\Http\Controllers\Admin\Pireps\ApproveOlderPirepsController::class)
            ->name('admin.pireps.approve-older');
        Route::get('/admin/users', \App\Http\Controllers\Admin\Users\ShowUsersController::class)
            ->name('admin.users');
        Route::post('/admin/users/{userId}/active', \App\Http\Controllers\Admin\Users\SetStatusController::class)
            ->name('admin.users.active');
        Route::post('/admin/users/{userId}/privileges', \App\Http\Controllers\Admin\Users\UpdateUserPrivilegesController::class)
            ->name('admin.users.privileges');
        Route::post('/pireps/approve', \App\Http\Controllers\Pireps\ApprovePirepController::class)
            ->name('pireps.approve');
        Route::get('/admin/hubs', \App\Http\Controllers\Admin\Hubs\ShowHubsController::class)
            ->name('admin.hubs');
    });

});
