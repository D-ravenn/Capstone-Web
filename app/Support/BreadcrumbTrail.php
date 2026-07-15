<?php

namespace App\Support;

use App\Models\InventoryItem;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Facades\Route;

class BreadcrumbTrail
{
    /**
     * @return list<array{label: string, url?: string}>
     */
    public static function build(): array
    {
        $routeName = Route::currentRouteName();

        if ($routeName === null) {
            return [];
        }

        if ($routeName === 'dashboard') {
            return [['label' => 'Dashboard']];
        }

        $trail = [
            ['label' => 'Dashboard', 'url' => route('dashboard')],
        ];

        $suffix = match ($routeName) {
            'web.poultry-houses.index' => [['label' => 'Poultry Houses']],
            'web.poultry-houses.create' => [
                ['label' => 'Poultry Houses', 'url' => route('web.poultry-houses.index')],
                ['label' => 'Add house'],
            ],
            'web.poultry-houses.edit' => [
                ['label' => 'Poultry Houses', 'url' => route('web.poultry-houses.index')],
                ['label' => self::houseLabel()],
            ],

            'web.poultry-batches.index' => [['label' => 'Poultry Batches']],
            'web.poultry-batches.create' => [
                ['label' => 'Poultry Batches', 'url' => route('web.poultry-batches.index')],
                ['label' => 'Add batch'],
            ],
            'web.poultry-batches.show' => [
                ['label' => 'Poultry Batches', 'url' => route('web.poultry-batches.index')],
                ['label' => self::batchLabel()],
            ],
            'web.poultry-batches.edit' => [
                ['label' => 'Poultry Batches', 'url' => route('web.poultry-batches.index')],
                ['label' => self::batchLabel(), 'url' => self::batchUrl()],
                ['label' => 'Edit'],
            ],

            'web.feed-records.index' => [['label' => 'Feed Records']],
            'web.feed-records.create' => [
                ['label' => 'Feed Records', 'url' => route('web.feed-records.index')],
                ['label' => 'Record feed'],
            ],

            'web.medicine-records.index' => [['label' => 'Medicine Records']],
            'web.medicine-records.create', 'web.medicine-records.store' => [
                ['label' => 'Medicine Records', 'url' => route('web.medicine-records.index')],
                ['label' => 'Record medicine'],
            ],

            'web.mortality.index' => [['label' => 'Mortality']],
            'web.mortality.create' => [
                ['label' => 'Mortality', 'url' => route('web.mortality.index')],
                ['label' => 'Record mortality'],
            ],
            'web.mortality.show' => [
                ['label' => 'Mortality', 'url' => route('web.mortality.index')],
                ['label' => self::mortalityLabel()],
            ],
            'web.mortality.analysis-hub' => [
                ['label' => 'Mortality', 'url' => route('web.mortality.index')],
                ['label' => 'AI Analytics'],
            ],

            'web.observations.index' => [['label' => 'Environmental Monitoring']],
            'web.observations.create' => [
                ['label' => 'Environmental Monitoring', 'url' => route('web.observations.index')],
                ['label' => 'Add observation'],
            ],

            'web.visitors.index' => [['label' => 'Visitors (QR)']],
            'web.visitors.create' => [
                ['label' => 'Visitors (QR)', 'url' => route('web.visitors.index')],
                ['label' => 'Register visitor'],
            ],
            'web.visitors.scan', 'web.visitors.scan.submit' => [
                ['label' => 'Visitors (QR)', 'url' => route('web.visitors.index')],
                ['label' => 'QR scan'],
            ],
            'web.visitors.show' => [
                ['label' => 'Visitors (QR)', 'url' => route('web.visitors.index')],
                ['label' => self::visitorLabel()],
            ],

            'web.inventory.index' => [['label' => 'Inventory']],
            'web.inventory.create' => [
                ['label' => 'Inventory', 'url' => route('web.inventory.index')],
                ['label' => 'Add item'],
            ],
            'web.inventory.show' => [
                ['label' => 'Inventory', 'url' => route('web.inventory.index')],
                ['label' => self::inventoryLabel()],
            ],
            'web.inventory.edit' => [
                ['label' => 'Inventory', 'url' => route('web.inventory.index')],
                ['label' => self::inventoryLabel(), 'url' => self::inventoryUrl()],
                ['label' => 'Edit'],
            ],
            'web.inventory.transactions' => [
                ['label' => 'Inventory', 'url' => route('web.inventory.index')],
                ['label' => self::inventoryLabel(), 'url' => self::inventoryUrl()],
                ['label' => 'Transactions'],
            ],

            'web.reports.index' => [['label' => 'Reports']],
            'web.reports.pdf', 'web.reports.csv' => [
                ['label' => 'Reports', 'url' => route('web.reports.index')],
                ['label' => 'Export'],
            ],

            'web.notifications.index' => [['label' => 'Notifications']],

            'web.users.index' => [['label' => 'Users']],
            'web.users.create' => [
                ['label' => 'Users', 'url' => route('web.users.index')],
                ['label' => 'Register user'],
            ],
            'web.users.edit' => [
                ['label' => 'Users', 'url' => route('web.users.index')],
                ['label' => self::userLabel()],
            ],

            'web.settings.edit', 'web.settings.update', 'web.settings.password' => [['label' => 'Settings']],

            'web.rules-thresholds.edit', 'web.rules-thresholds.update' => [['label' => 'Farm Rules & Thresholds']],

            'web.finance.index' => [['label' => 'Revenue & Finance']],
            'web.finance.create-revenue' => [
                ['label' => 'Revenue & Finance', 'url' => route('web.finance.index')],
                ['label' => 'Record revenue'],
            ],
            'web.finance.create-expense' => [
                ['label' => 'Revenue & Finance', 'url' => route('web.finance.index')],
                ['label' => 'Record expense'],
            ],

            'web.weight-pricing.index', 'web.weight-pricing.update' => [['label' => 'Weight pricing']],

            'web.weight-analytics.index' => [['label' => 'Weight Analytics']],

            'web.poultry-batches.weights.create' => [
                ['label' => 'Poultry Batches', 'url' => route('web.poultry-batches.index')],
                ['label' => self::batchLabel(), 'url' => self::batchUrl()],
                ['label' => 'Record weight'],
            ],
            'web.poultry-batches.harvest-form', 'web.poultry-batches.harvest.submit' => [
                ['label' => 'Poultry Batches', 'url' => route('web.poultry-batches.index')],
                ['label' => self::batchLabel(), 'url' => self::batchUrl()],
                ['label' => 'Harvest'],
            ],

            default => [],
        };

        return self::deduplicate(array_merge($trail, $suffix));
    }

    /**
     * @param  list<array{label: string, url?: string}>  $items
     * @return list<array{label: string, url?: string}>
     */
    private static function deduplicate(array $items): array
    {
        $result = [];

        foreach ($items as $item) {
            $label = $item['label'];
            $previous = $result[array_key_last($result)] ?? null;

            if ($previous && ($previous['label'] ?? null) === $label) {
                continue;
            }

            $result[] = $item;
        }

        return $result;
    }

    private static function houseLabel(): string
    {
        $house = self::routeModel('poultry_house', PoultryHouse::class);

        return $house?->name ?? 'Edit house';
    }

    private static function batchLabel(): string
    {
        $batch = self::routeModel('poultry_batch', PoultryBatch::class);

        return $batch?->batch_code ?? 'Batch details';
    }

    private static function batchUrl(): ?string
    {
        $batch = self::routeModel('poultry_batch', PoultryBatch::class);

        return $batch ? route('web.poultry-batches.show', $batch) : null;
    }

    private static function mortalityLabel(): string
    {
        $record = self::routeModel('mortality', MortalityRecord::class);

        if ($record === null) {
            return 'Mortality record';
        }

        return 'Record · '.$record->record_date?->format('M j, Y');
    }

    private static function visitorLabel(): string
    {
        $visitor = self::routeModel('visitor', Visitor::class);

        return $visitor?->visitor_name ?? 'Visitor details';
    }

    private static function inventoryLabel(): string
    {
        $item = self::routeModel('inventory', InventoryItem::class);

        return $item?->name ?? 'Inventory item';
    }

    private static function inventoryUrl(): ?string
    {
        $item = self::routeModel('inventory', InventoryItem::class);

        return $item ? route('web.inventory.show', $item) : null;
    }

    private static function userLabel(): string
    {
        $user = self::routeModel('user', User::class);

        return $user?->name ?? 'Edit user';
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  class-string<T>  $modelClass
     * @return T|null
     */
    private static function routeModel(string $key, string $modelClass)
    {
        $parameter = Route::current()?->parameter($key);

        if ($parameter instanceof $modelClass) {
            return $parameter;
        }

        if (is_numeric($parameter)) {
            return $modelClass::query()->find($parameter);
        }

        return null;
    }
}
