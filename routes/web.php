<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\admin\{
    AdminAuthController,
    MasterController,
    ManufacturerController,
    VehicleModelController,
    ColorHexCodeController,
    ConvoyController,
    CustomerController,
    SaleController,
    TowController,
    HelpController,
    StoryController,
    CmsController,
    SettingsController
};

Route::get('/', [AdminAuthController::class, 'showLoginForm'])->name('admin.login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('admin.login.submit');
Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::middleware(['auth.admin'])->group(function () {
    Route::get('/dashboard', function () {
        return view('admin.pages.dashboard');
    })->name('admin.dashboard');

    Route::prefix('masters')->name('admin.masters.')->group(function() {

        Route::prefix('safety-hazard')->name('safety-hazard-')->group(function() {
            Route::get('/', [MasterController::class, 'safety_hazard_index'])->name('index');
            Route::get('/list', [MasterController::class, 'safety_hazard_list'])->name('list');
            Route::get('/create', [MasterController::class, 'safety_hazard_create'])->name('create');
            Route::post('/store', [MasterController::class, 'safety_hazard_store'])->name('store');
            Route::get('/{id}', [MasterController::class, 'safety_hazard_show'])->name('show');
            Route::get('/{id}/edit', [MasterController::class, 'safety_hazard_edit'])->name('edit');
            Route::put('/{id}/update', [MasterController::class, 'safety_hazard_update'])->name('update');
            Route::delete('/{id}', [MasterController::class, 'safety_hazard_destroy'])->name('destroy');
        });

        Route::prefix('broadcasting')->name('broadcasting-')->group(function() {
            Route::get('/', [MasterController::class, 'broadcasting_index'])->name('index');
            Route::get('/list', [MasterController::class, 'broadcasting_list'])->name('list');
            Route::get('/create', [MasterController::class, 'broadcasting_create'])->name('create');
            Route::post('/store', [MasterController::class, 'broadcasting_store'])->name('store');
            Route::get('/{id}', [MasterController::class, 'broadcasting_show'])->name('show');
            Route::get('/{id}/edit', [MasterController::class, 'broadcasting_edit'])->name('edit');
            Route::put('/{id}/update', [MasterController::class, 'broadcasting_update'])->name('update');
            Route::delete('/{id}', [MasterController::class, 'broadcasting_destroy'])->name('destroy');
        });

        Route::prefix('sos')->name('sos-')->group(function() {
            Route::get('/', [MasterController::class, 'sos_index'])->name('index');
            Route::get('/list', [MasterController::class, 'sos_list'])->name('list');
            Route::get('/create', [MasterController::class, 'sos_create'])->name('create');
            Route::post('/store', [MasterController::class, 'sos_store'])->name('store');
            Route::get('/{id}', [MasterController::class, 'sos_show'])->name('show');
            Route::get('/{id}/edit', [MasterController::class, 'sos_edit'])->name('edit');
            Route::put('/{id}/update', [MasterController::class, 'sos_update'])->name('update');
            Route::delete('/{id}', [MasterController::class, 'sos_destroy'])->name('destroy');
        });

        Route::prefix('obstacle')->name('obstacle-')->group(function() {
            Route::get('/', [MasterController::class, 'obstacle_index'])->name('index');
            Route::get('/list', [MasterController::class, 'obstacle_list'])->name('list');
            Route::get('/create', [MasterController::class, 'obstacle_create'])->name('create');
            Route::post('/store', [MasterController::class, 'obstacle_store'])->name('store');
            Route::get('/{id}', [MasterController::class, 'obstacle_show'])->name('show');
            Route::get('/{id}/edit', [MasterController::class, 'obstacle_edit'])->name('edit');
            Route::put('/{id}/update', [MasterController::class, 'obstacle_update'])->name('update');
            Route::delete('/{id}', [MasterController::class, 'obstacle_destroy'])->name('destroy');
        });

        Route::prefix('weather')->name('weather-')->group(function() {
            Route::get('/', [MasterController::class, 'weather_index'])->name('index');
            Route::get('/list', [MasterController::class, 'weather_list'])->name('list');
            Route::get('/create', [MasterController::class, 'weather_create'])->name('create');
            Route::post('/store', [MasterController::class, 'weather_store'])->name('store');
            Route::get('/{id}', [MasterController::class, 'weather_show'])->name('show');
            Route::get('/{id}/edit', [MasterController::class, 'weather_edit'])->name('edit');
            Route::put('/{id}/update', [MasterController::class, 'weather_update'])->name('update');
            Route::delete('/{id}', [MasterController::class, 'weather_destroy'])->name('destroy');
        });


        Route::prefix('sale')->name('sale-')->group(function() {
            Route::get('/', [MasterController::class, 'sale_index'])->name('index');
            Route::get('/list', [MasterController::class, 'sale_list'])->name('list');
            Route::get('/create', [MasterController::class, 'sale_create'])->name('create');
            Route::post('/store', [MasterController::class, 'sale_store'])->name('store');
            Route::get('/{id}', [MasterController::class, 'sale_show'])->name('show');
            Route::get('/{id}/edit', [MasterController::class, 'sale_edit'])->name('edit');
            Route::put('/{id}/update', [MasterController::class, 'sale_update'])->name('update');
            Route::delete('/{id}', [MasterController::class, 'sale_destroy'])->name('destroy');
        });

        Route::prefix('manufacturer')->name('manufacturer.')->group(function() {
            Route::get('/', [ManufacturerController::class, 'index'])->name('index');
            Route::get('/list', [ManufacturerController::class, 'list'])->name('list');
            Route::get('/create', [ManufacturerController::class, 'create'])->name('create');
            Route::post('/store', [ManufacturerController::class, 'store'])->name('store');
            Route::get('/{id}', [ManufacturerController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [ManufacturerController::class, 'edit'])->name('edit');
            Route::put('/{id}/update', [ManufacturerController::class, 'update'])->name('update');
            Route::delete('/{id}', [ManufacturerController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('vehicle-model')->name('vehicle-model.')->group(function() {
            Route::get('/', [VehicleModelController::class, 'index'])->name('index');
            Route::get('/list', [VehicleModelController::class, 'list'])->name('list');
            Route::get('/create', [VehicleModelController::class, 'create'])->name('create');
            Route::post('/store', [VehicleModelController::class, 'store'])->name('store');
            Route::get('/{id}', [VehicleModelController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [VehicleModelController::class, 'edit'])->name('edit');
            Route::put('/{id}/update', [VehicleModelController::class, 'update'])->name('update');
            Route::delete('/{id}', [VehicleModelController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('color')->name('color.')->group(function() {
            Route::get('/', [ColorHexCodeController::class, 'index'])->name('index');
            Route::get('/list', [ColorHexCodeController::class, 'list'])->name('list');
            Route::get('/create', [ColorHexCodeController::class, 'create'])->name('create');
            Route::post('/store', [ColorHexCodeController::class, 'store'])->name('store');
            Route::get('/{id}', [ColorHexCodeController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [ColorHexCodeController::class, 'edit'])->name('edit');
            Route::put('/{id}/update', [ColorHexCodeController::class, 'update'])->name('update');
            Route::delete('/{id}', [ColorHexCodeController::class, 'destroy'])->name('destroy');
        });
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::prefix('customers')->name('customers.')->group(function () {
            Route::get('/', [CustomerController::class, 'index'])->name('index');
            Route::get('/list', [CustomerController::class, 'list'])->name('list');
            Route::get('/show/{id}', [CustomerController::class, 'show'])->name('show');
            Route::get('/edit/{id}', [CustomerController::class, 'edit'])->name('edit');
            Route::post('/update/{id}', [CustomerController::class, 'update'])->name('update');
            Route::delete('/destroy/{id}', [CustomerController::class, 'destroy'])->name('destroy');
            Route::get('/{id}/sales', [CustomerController::class, 'sales'])->name('sales');
            Route::get('/{id}/sales/list', [CustomerController::class, 'salesList'])->name('sales.list');
            Route::get('sales/{id}', [CustomerController::class, 'saleShow'])->name('sales.show');
            Route::get('{userId}/vehicles', [CustomerController::class, 'vehicles'])->name('vehicles');
            Route::get('{userId}/vehicles/list', [CustomerController::class, 'vehiclesList'])->name('vehicles.list');
            Route::get('vehicles/show/{id}', [CustomerController::class, 'vehicleShow'])->name('vehicles.show');
        });

        Route::prefix('sales')->name('sales.')->group(function () {
            Route::get('/', [SaleController::class, 'index'])->name('index');
            Route::get('/list', [SaleController::class, 'list'])->name('list');
            Route::get('/show/{id}', [SaleController::class, 'show'])->name('show');
        });

        Route::prefix('tow')->name('tow.')->group(function () {
            Route::get('/', [TowController::class, 'index'])->name('index');
            Route::get('/list', [TowController::class, 'list'])->name('list');
            Route::get('/show/{id}', [TowController::class, 'show'])->name('show');
        });

        Route::prefix('help')->name('help.')->group(function () {
            Route::get('/', [HelpController::class, 'index'])->name('index');
            Route::get('/list', [HelpController::class, 'list'])->name('list');
            Route::get('/show/{id}', [HelpController::class, 'show'])->name('show');
        });
        Route::resource('/stories', StoryController::class)->except(['create', 'store']);

        Route::prefix('stories')->name('stories.')->group(function () {
            Route::post('/{story}/like', [StoryController::class, 'like'])->name('like');
            Route::post('/{story}/unlike', [StoryController::class, 'unlike'])->name('unlike');
            Route::post('/{story}/toggle-status', [StoryController::class, 'toggleStatus'])->name('toggle-status');
        });
        // Convoys Module
        Route::resource('convoys', ConvoyController::class)->only(['index', 'show','destroy']);

        Route::resource('cms', CmsController::class)->parameters([
            'cms' => 'cms' // This forces {cms} to be used
        ]);

        // Settings Module
        Route::prefix('settings')->name('settings.')->group(function () {
            Route::get('/', [SettingsController::class, 'index'])->name('index');
            Route::post('/update', [SettingsController::class, 'update_settings'])->name('update');
        });
        // // CMS Dynamic Pages
        // Route::get('/page/{identifier}', [CmsController::class, 'showPage'])->name('cms.page');
        // Route::get('/page/id/{id}', [CmsController::class, 'pageById'])->name('cms.page.id')->where('id', '[0-9]+');
        // Route::get('/page/slug/{slug}', [CmsController::class, 'pageBySlug'])->name('cms.page.slug');

    });


});
