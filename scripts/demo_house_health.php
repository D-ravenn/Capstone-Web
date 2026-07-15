<?php

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$manager = App\Models\User::query()->where('email', 'manager@riameldemo.test')->firstOrFail();
$summary = app(App\Services\DashboardService::class)->summary($manager);
$board = collect($summary['house_status_board'] ?? []);
foreach ($board as $row) {
    echo ($row['house'] ?? '?').' | '.($row['batch_code'] ?? '?').' | '.($row['status'] ?? '?').' | mort_today='.($row['mortality_today'] ?? 0).' | '.implode(',', $row['warnings'] ?? []).PHP_EOL;
}
$counts = $board->countBy('status');
echo 'counts='.json_encode($counts).PHP_EOL;
