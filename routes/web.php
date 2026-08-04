<?php

use App\Http\Controllers\Web\BatchDailyLogController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\ApprovalRequestController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DashboardLayoutController;
use App\Http\Controllers\Web\DiseaseDetectionController;
use App\Http\Controllers\Web\FeedRecordController;
use App\Http\Controllers\Web\FinanceController;
use App\Http\Controllers\Web\GlobalSearchController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\InventoryController;
use App\Http\Controllers\Web\MedicineRecordController;
use App\Http\Controllers\Web\MortalityController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ObservationController;
use App\Http\Controllers\Web\PoultryBatchController;
use App\Http\Controllers\Web\PoultryHouseController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\RulesThresholdsController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\UserController;
use App\Http\Controllers\Web\VisitorController;
use App\Http\Controllers\Web\WeightPricingController;
use App\Http\Controllers\Web\WeightRecordController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'landing'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login.submit');
    Route::post('/dev/quick-login/{role}', [AuthController::class, 'devQuickLogin'])
        ->whereIn('role', ['manager', 'secretary'])
        ->middleware('throttle:20,1')
        ->name('dev.quick-login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/layout', [DashboardLayoutController::class, 'save'])->name('dashboard.layout.save');
    Route::post('/dashboard/layout/reset', [DashboardLayoutController::class, 'reset'])->name('dashboard.layout.reset');
    Route::get('/search', [GlobalSearchController::class, 'index'])->name('web.search.index');
    Route::get('/search/suggest', [GlobalSearchController::class, 'suggest'])->name('web.search.suggest');
    Route::post('/session/keep-alive', [AuthController::class, 'keepAlive'])->name('session.keep-alive');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Users
    Route::get('/users', [UserController::class, 'index'])->name('web.users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('web.users.create');
    Route::post('/users', [UserController::class, 'store'])->name('web.users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('web.users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('web.users.update');
    Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate'])->name('web.users.deactivate');
    Route::patch('/users/{user}/reactivate', [UserController::class, 'reactivate'])->name('web.users.reactivate');

    Route::patch('/approval-requests/{approvalRequest}/approve', [ApprovalRequestController::class, 'approve'])->name('web.approvals.approve');
    Route::patch('/approval-requests/{approvalRequest}/reject', [ApprovalRequestController::class, 'reject'])->name('web.approvals.reject');

    // Poultry houses
    Route::get('/poultry-houses', [PoultryHouseController::class, 'index'])->name('web.poultry-houses.index');
    Route::get('/poultry-houses/create', [PoultryHouseController::class, 'create'])->name('web.poultry-houses.create');
    Route::post('/poultry-houses', [PoultryHouseController::class, 'store'])->name('web.poultry-houses.store');
    Route::get('/poultry-houses/{poultry_house}/edit', [PoultryHouseController::class, 'edit'])->name('web.poultry-houses.edit');
    Route::put('/poultry-houses/{poultry_house}', [PoultryHouseController::class, 'update'])->name('web.poultry-houses.update');
    Route::patch('/poultry-houses/{poultry_house}/archive', [PoultryHouseController::class, 'archive'])->name('web.poultry-houses.archive');
    Route::patch('/poultry-houses/{poultry_house}/unarchive', [PoultryHouseController::class, 'unarchive'])->name('web.poultry-houses.unarchive');

    // Poultry batches
    Route::get('/poultry-batches', [PoultryBatchController::class, 'index'])->name('web.poultry-batches.index');
    Route::get('/poultry-batches/create', [PoultryBatchController::class, 'create'])->name('web.poultry-batches.create');
    Route::post('/poultry-batches', [PoultryBatchController::class, 'store'])->name('web.poultry-batches.store');
    Route::get('/poultry-batches/{poultry_batch}', [PoultryBatchController::class, 'show'])->name('web.poultry-batches.show');
    Route::get('/poultry-batches/{poultry_batch}/edit', [PoultryBatchController::class, 'edit'])->name('web.poultry-batches.edit');
    Route::put('/poultry-batches/{poultry_batch}', [PoultryBatchController::class, 'update'])->name('web.poultry-batches.update');
    Route::patch('/poultry-batches/{poultry_batch}/harvest', [PoultryBatchController::class, 'harvest'])->name('web.poultry-batches.harvest');
    Route::get('/poultry-batches/{poultry_batch}/harvest', [WeightRecordController::class, 'harvestForm'])->name('web.poultry-batches.harvest-form');
    Route::post('/poultry-batches/{poultry_batch}/harvest', [WeightRecordController::class, 'harvest'])->name('web.poultry-batches.harvest.submit');
    Route::get('/poultry-batches/{poultry_batch}/weights/create', [WeightRecordController::class, 'create'])->name('web.poultry-batches.weights.create');
    Route::post('/poultry-batches/{poultry_batch}/weights', [WeightRecordController::class, 'store'])->name('web.poultry-batches.weights.store');
    Route::get('/poultry-batches/{poultry_batch}/daily-log', [BatchDailyLogController::class, 'show'])->name('web.poultry-batches.daily-log');
    Route::patch('/poultry-batches/{poultry_batch}/close', [PoultryBatchController::class, 'close'])->name('web.poultry-batches.close');

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('web.inventory.index');
    Route::get('/inventory/create', [InventoryController::class, 'create'])->name('web.inventory.create');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('web.inventory.store');
    Route::get('/inventory/{inventory}', [InventoryController::class, 'show'])->name('web.inventory.show');
    Route::get('/inventory/{inventory}/edit', [InventoryController::class, 'edit'])->name('web.inventory.edit');
    Route::put('/inventory/{inventory}', [InventoryController::class, 'update'])->name('web.inventory.update');
    Route::post('/inventory/{inventory}/stock-in', [InventoryController::class, 'stockIn'])->name('web.inventory.stock-in');
    Route::post('/inventory/{inventory}/stock-out', [InventoryController::class, 'stockOut'])->name('web.inventory.stock-out');
    Route::get('/inventory/{inventory}/transactions', [InventoryController::class, 'transactions'])->name('web.inventory.transactions');

    // Farm settings
    Route::get('/settings', [SettingsController::class, 'edit'])->name('web.settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('web.settings.update');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('web.settings.password');

    // Alert thresholds (legacy farm settings data)
    Route::get('/rules-thresholds', [RulesThresholdsController::class, 'edit'])->name('web.rules-thresholds.edit');
    Route::put('/rules-thresholds', [RulesThresholdsController::class, 'update'])->name('web.rules-thresholds.update');

    // Feed records
    Route::get('/feed-records', [FeedRecordController::class, 'index'])->name('web.feed-records.index');
    Route::get('/feed-records/create', [FeedRecordController::class, 'create'])->name('web.feed-records.create');
    Route::post('/feed-records', [FeedRecordController::class, 'store'])->name('web.feed-records.store');

    // Medicine records
    Route::get('/medicine-records', [MedicineRecordController::class, 'index'])->name('web.medicine-records.index');
    Route::get('/medicine-records/create', [MedicineRecordController::class, 'create'])->name('web.medicine-records.create');
    Route::post('/medicine-records', [MedicineRecordController::class, 'store'])->name('web.medicine-records.store');

    // Mortality
    Route::get('/mortality', [MortalityController::class, 'index'])->name('web.mortality.index');
    Route::get('/mortality/ai-analysis', [MortalityController::class, 'analysisHub'])->name('web.mortality.analysis-hub');
    Route::get('/mortality/create', [MortalityController::class, 'create'])->name('web.mortality.create');
    Route::post('/mortality', [MortalityController::class, 'store'])->name('web.mortality.store');
    Route::get('/mortality/{mortality}', [MortalityController::class, 'show'])->name('web.mortality.show');
    Route::post('/mortality/{mortality}/photos', [MortalityController::class, 'storePhotos'])->name('web.mortality.photos.store');
    Route::delete('/mortality/{mortality}/photos/{photo}', [MortalityController::class, 'destroyPhoto'])->name('web.mortality.photos.destroy');
    Route::post('/mortality/{mortality}/analyze', [MortalityController::class, 'analyze'])->name('web.mortality.analyze');

    // Environmental monitoring
    Route::get('/observations', [ObservationController::class, 'index'])->name('web.observations.index');
    Route::get('/observations/create', [ObservationController::class, 'create'])->name('web.observations.create');
    Route::post('/observations', [ObservationController::class, 'store'])->name('web.observations.store');

    // AI-assisted health screening (advisory only)
    Route::get('/disease-detection', [DiseaseDetectionController::class, 'index'])->name('web.disease-detection.index');
    Route::get('/disease-detection/create', [DiseaseDetectionController::class, 'create'])->name('web.disease-detection.create');
    Route::post('/disease-detection', [DiseaseDetectionController::class, 'store'])->name('web.disease-detection.store');
    Route::get('/disease-detection/{disease_detection}', [DiseaseDetectionController::class, 'show'])->name('web.disease-detection.show');
    Route::post('/disease-detection/{disease_detection}/retry', [DiseaseDetectionController::class, 'retry'])->name('web.disease-detection.retry');

    // Visitors
    Route::get('/visitors', [VisitorController::class, 'index'])->name('web.visitors.index');
    Route::get('/visitors/create', [VisitorController::class, 'create'])->name('web.visitors.create');
    Route::get('/visitors/scan', [VisitorController::class, 'scanForm'])->name('web.visitors.scan');
    Route::post('/visitors/scan', [VisitorController::class, 'scan'])->name('web.visitors.scan.submit');
    Route::post('/visitors', [VisitorController::class, 'store'])->name('web.visitors.store');
    Route::get('/visitors/{visitor}', [VisitorController::class, 'show'])->name('web.visitors.show');
    Route::get('/visitors/{visitor}/signature', [VisitorController::class, 'signature'])->name('web.visitors.signature');
    Route::patch('/visitors/{visitor}/check-out', [VisitorController::class, 'checkOut'])->name('web.visitors.check-out');
    Route::patch('/visitors/{visitor}/deactivate-qr', [VisitorController::class, 'deactivateQr'])->name('web.visitors.deactivate-qr');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('web.notifications.index');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('web.notifications.read-all');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('web.notifications.read');
    Route::patch('/notifications/{notification}/archive', [NotificationController::class, 'archive'])->name('web.notifications.archive');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('web.reports.index');
    Route::get('/reports/{type}/pdf', [ReportController::class, 'exportPdf'])->name('web.reports.pdf');
    Route::get('/reports/{type}/csv', [ReportController::class, 'exportCsv'])->name('web.reports.csv');

    // Revenue & Finance
    Route::get('/finance', [FinanceController::class, 'index'])->name('web.finance.index');
    Route::get('/finance/revenue/create', [FinanceController::class, 'createRevenue'])->name('web.finance.create-revenue');
    Route::post('/finance/revenue', [FinanceController::class, 'storeRevenue'])->name('web.finance.store-revenue');
    Route::get('/finance/expense/create', [FinanceController::class, 'createExpense'])->name('web.finance.create-expense');
    Route::post('/finance/expense', [FinanceController::class, 'storeExpense'])->name('web.finance.store-expense');

    Route::get('/weight-analytics', [\App\Http\Controllers\Web\WeightAnalyticsController::class, 'index'])->name('web.weight-analytics.index');

    Route::get('/weight-pricing', [WeightPricingController::class, 'index'])->name('web.weight-pricing.index');
    Route::put('/weight-pricing', [WeightPricingController::class, 'update'])->name('web.weight-pricing.update');
});
