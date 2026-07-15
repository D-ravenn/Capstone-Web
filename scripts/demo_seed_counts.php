<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\AppNotification;
use App\Models\ApprovalRequest;
use App\Models\FarmObservation;
use App\Models\FeedRecord;
use App\Models\FinancialTransaction;
use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\MortalityAnalysis;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\Visitor;
use App\Models\WeightRecord;

$counts = [
    'users_total' => User::count(),
    'managers' => User::where('role', 'manager')->count(),
    'secretaries' => User::where('role', 'secretary')->count(),
    'flockmen' => User::where('role', 'flockman')->count(),
    'houses' => PoultryHouse::count(),
    'growing' => PoultryBatch::where('status', 'growing')->count(),
    'harvested' => PoultryBatch::where('status', 'harvested')->count(),
    'closed' => PoultryBatch::where('status', 'closed')->count(),
    'inventory' => InventoryItem::count(),
    'low_stock' => InventoryItem::lowStock()->count(),
    'negative_stock' => InventoryItem::where('current_stock', '<', 0)->count(),
    'feed_records' => FeedRecord::count(),
    'medicine_records' => MedicineRecord::count(),
    'mortality_records' => MortalityRecord::count(),
    'observations' => FarmObservation::count(),
    'analyses' => MortalityAnalysis::count(),
    'visitors' => Visitor::count(),
    'signed_visitors' => Visitor::whereNotNull('signature_path')->count(),
    'notifications' => AppNotification::count(),
    'approvals' => ApprovalRequest::count(),
    'finance' => FinancialTransaction::count(),
    'weights' => WeightRecord::count(),
    'bird_count_sum' => (int) PoultryBatch::sum('bird_count'),
    'growing_population' => (int) PoultryBatch::where('status', 'growing')->sum('current_population'),
    'deaths' => (int) MortalityRecord::sum('death_count'),
    'revenue' => (float) FinancialTransaction::revenue()->sum('amount'),
    'expenses' => (float) FinancialTransaction::expense()->sum('amount'),
];

$counts['net'] = round($counts['revenue'] - $counts['expenses'], 2);
$counts['margin_pct'] = $counts['revenue'] > 0
    ? round(($counts['net'] / $counts['revenue']) * 100, 1)
    : 0;

echo json_encode($counts, JSON_PRETTY_PRINT).PHP_EOL;
