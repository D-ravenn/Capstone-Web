<?php

use App\Http\Controllers\Api\ApprovalRequestController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DiseaseDetectionController;
use App\Http\Controllers\Api\GlobalSearchController;
use App\Http\Controllers\Api\FarmObservationController;
use App\Http\Controllers\Api\FeedRecordController;
use App\Http\Controllers\Api\InventoryItemController;
use App\Http\Controllers\Api\MedicineRecordController;
use App\Http\Controllers\Api\MortalityAnalysisController;
use App\Http\Controllers\Api\MortalityImageController;
use App\Http\Controllers\Api\MortalityRecordController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PoultryBatchController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\VisitorController;
use App\Http\Controllers\Api\PoultryHouseController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WeightRecordController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me', [AuthController::class, 'updateProfile']);
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // In-system global search (role-scoped; never queries external sources).
    Route::get('/search', GlobalSearchController::class);

    // Poultry houses: every role can view (flockmen need house context
    // for daily monitoring in later modules).
    Route::get('/poultry-houses', [PoultryHouseController::class, 'index']);
    Route::get('/poultry-houses/{poultry_house}', [PoultryHouseController::class, 'show']);

    // Flockmen see the batches assigned to them.
    Route::get('/my-batches', [PoultryBatchController::class, 'myBatches']);

    // Feed and medicine records: lists are role-scoped inside controllers.
    Route::get('/feed-records', [FeedRecordController::class, 'index']);
    Route::get('/feed-items', [InventoryItemController::class, 'feedItems']);
    Route::get('/medicine-records', [MedicineRecordController::class, 'index']);
    Route::get('/medicine-items', [InventoryItemController::class, 'medicineItems']);
    Route::get('/mortality-records', [MortalityRecordController::class, 'index']);
    Route::get('/farm-observations', [FarmObservationController::class, 'index']);
    Route::get('/disease-detections', [DiseaseDetectionController::class, 'index']);
    Route::get('/disease-detections/{disease_detection}', [DiseaseDetectionController::class, 'show']);

    // Notifications: every authenticated user.
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::get('/notifications/badges', [NotificationController::class, 'badges']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::patch('/notifications/unread', [NotificationController::class, 'markUnread']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::patch('/notifications/{notification}/archive', [NotificationController::class, 'archive']);
    Route::get('/notifications', [NotificationController::class, 'index']);

    // Offline synchronization (mobile field recording).
    Route::get('/sync/pull', [SyncController::class, 'pull']);
    Route::post('/sync/push', [SyncController::class, 'push']);
    Route::get('/sync/status', [SyncController::class, 'status']);

    Route::middleware('role:manager,flockman')->group(function () {
        Route::post('/feed-records', [FeedRecordController::class, 'store']);
        Route::post('/medicine-records', [MedicineRecordController::class, 'store']);
        Route::post('/mortality-records', [MortalityRecordController::class, 'store']);
        Route::post('/mortality-records/{mortality_record}/photos', [MortalityImageController::class, 'store']);
        Route::delete('/mortality-records/{mortality_record}/photos/{photo}', [MortalityImageController::class, 'destroy']);
        Route::post('/farm-observations', [FarmObservationController::class, 'store']);
        Route::post('/disease-detections', [DiseaseDetectionController::class, 'store']);
        Route::post('/disease-detections/{disease_detection}/retry', [DiseaseDetectionController::class, 'retry']);
    });

    // User management: managers and secretaries can view and register users.
    Route::middleware('role:manager,secretary')->group(function () {
        Route::get('/roles', [UserController::class, 'roles']);
        Route::get('/users', [UserController::class, 'index']);
        Route::post('/users', [UserController::class, 'store']);
        Route::get('/users/{user}', [UserController::class, 'show']);

        // Secretaries can track the status of their own submissions.
        Route::get('/approval-requests', [ApprovalRequestController::class, 'index']);

        // House registration and editing.
        Route::post('/poultry-houses', [PoultryHouseController::class, 'store']);
        Route::put('/poultry-houses/{poultry_house}', [PoultryHouseController::class, 'update']);

        // Batch registration and editing.
        Route::get('/poultry-batches', [PoultryBatchController::class, 'index']);
        Route::post('/poultry-batches', [PoultryBatchController::class, 'store']);
        Route::get('/poultry-batches/{poultry_batch}', [PoultryBatchController::class, 'show']);
        Route::put('/poultry-batches/{poultry_batch}', [PoultryBatchController::class, 'update']);

        // Inventory management (stock only moves via transactions).
        Route::get('/inventory-items', [InventoryItemController::class, 'index']);
        Route::post('/inventory-items', [InventoryItemController::class, 'store']);
        Route::get('/inventory-items/{inventory_item}', [InventoryItemController::class, 'show']);
        Route::put('/inventory-items/{inventory_item}', [InventoryItemController::class, 'update']);
        Route::post('/inventory-items/{inventory_item}/stock-in', [InventoryItemController::class, 'stockIn']);
        Route::post('/inventory-items/{inventory_item}/stock-out', [InventoryItemController::class, 'stockOut']);
        Route::get('/inventory-items/{inventory_item}/transactions', [InventoryItemController::class, 'transactions']);

        // Visitor management.
        Route::get('/visitors', [VisitorController::class, 'index']);
        Route::post('/visitors', [VisitorController::class, 'store']);
        Route::post('/visitors/scan', [VisitorController::class, 'scan']);
        Route::get('/visitors/{visitor}', [VisitorController::class, 'show']);
        Route::patch('/visitors/{visitor}/check-out', [VisitorController::class, 'checkOut']);

        // Weight recording (operational only; no pricing/revenue fields).
        Route::get('/weight-records', [WeightRecordController::class, 'index']);
        Route::post('/weight-records', [WeightRecordController::class, 'store']);

        // Reports (JSON preview + PDF export).
        Route::get('/reports/types', [ReportController::class, 'types']);
        Route::get('/reports/{type}', [ReportController::class, 'show']);
        Route::get('/reports/{type}/pdf', [ReportController::class, 'exportPdf']);
    });

    // Manager-only actions.
    Route::middleware('role:manager')->group(function () {
        Route::put('/users/{user}', [UserController::class, 'update']);
        Route::patch('/users/{user}/deactivate', [UserController::class, 'deactivate']);
        Route::patch('/users/{user}/reactivate', [UserController::class, 'reactivate']);

        Route::patch('/approval-requests/{approvalRequest}/approve', [ApprovalRequestController::class, 'approve']);
        Route::patch('/approval-requests/{approvalRequest}/reject', [ApprovalRequestController::class, 'reject']);

        Route::patch('/poultry-houses/{poultry_house}/archive', [PoultryHouseController::class, 'archive']);
        Route::patch('/poultry-houses/{poultry_house}/unarchive', [PoultryHouseController::class, 'unarchive']);

        Route::patch('/poultry-batches/{poultry_batch}/harvest', [PoultryBatchController::class, 'harvest']);
        Route::patch('/poultry-batches/{poultry_batch}/close', [PoultryBatchController::class, 'close']);

        // AI-assisted mortality analysis (manager review only).
        Route::post('/mortality-records/{mortality_record}/analyze', [MortalityAnalysisController::class, 'store']);
    });

    // Mortality analysis view: manager and secretary.
    Route::middleware('role:manager,secretary')->group(function () {
        Route::get('/mortality-records/{mortality_record}/analysis', [MortalityAnalysisController::class, 'show']);
    });
});
