<?php

namespace App\Services;

use App\Enums\InventoryCategory;
use App\Enums\UserRole;
use App\Models\AppNotification;
use App\Models\ApprovalRequest;
use App\Models\FarmObservation;
use App\Models\FeedRecord;
use App\Models\InventoryItem;
use App\Models\MedicineRecord;
use App\Models\MortalityAnalysis;
use App\Models\MortalityRecord;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Role-scoped, in-system global search. Never queries external services.
 */
class GlobalSearchService
{
    public const DEFAULT_LIMIT = 5;

    public const TYPES = [
        'poultry_house',
        'poultry_batch',
        'inventory_item',
        'feed_record',
        'medicine_record',
        'mortality_record',
        'farm_observation',
        'mortality_analysis',
        'visitor',
        'user',
        'approval_request',
        'notification',
        'report_shortcut',
    ];

    /**
     * @return array{query: string, total: int, message: string|null, groups: list<array<string, mixed>>}
     */
    public function search(User $user, string $query, ?string $type = null, int $limit = self::DEFAULT_LIMIT): array
    {
        $limit = max(1, min(20, $limit));
        $term = trim($query);
        $like = $this->likePattern($term);

        $searchers = $this->searchersFor($user, $type);

        $groups = [];
        $total = 0;

        foreach ($searchers as $typeKey => $searcher) {
            $results = $searcher($like, $term, $limit);
            if ($results->isEmpty()) {
                continue;
            }

            $groups[] = [
                'type' => $typeKey,
                'label' => $this->labelFor($typeKey),
                'count' => $results->count(),
                'results' => $results->values()->all(),
            ];
            $total += $results->count();
        }

        return [
            'query' => $term,
            'total' => $total,
            'message' => $total === 0 ? 'No matching system records found.' : null,
            'groups' => $groups,
        ];
    }

    /**
     * @return array<string, callable(string, string, int): Collection<int, array<string, mixed>>>
     */
    private function searchersFor(User $user, ?string $type): array
    {
        $all = [
            'poultry_house' => fn (string $like, string $term, int $limit) => $this->searchHouses($user, $like, $term, $limit),
            'poultry_batch' => fn (string $like, string $term, int $limit) => $this->searchBatches($user, $like, $term, $limit),
            'inventory_item' => fn (string $like, string $term, int $limit) => $this->searchInventory($user, $like, $term, $limit),
            'feed_record' => fn (string $like, string $term, int $limit) => $this->searchFeedRecords($user, $like, $term, $limit),
            'medicine_record' => fn (string $like, string $term, int $limit) => $this->searchMedicineRecords($user, $like, $term, $limit),
            'mortality_record' => fn (string $like, string $term, int $limit) => $this->searchMortalityRecords($user, $like, $term, $limit),
            'farm_observation' => fn (string $like, string $term, int $limit) => $this->searchObservations($user, $like, $term, $limit),
            'mortality_analysis' => fn (string $like, string $term, int $limit) => $this->searchMortalityAnalyses($user, $like, $term, $limit),
            'visitor' => fn (string $like, string $term, int $limit) => $this->searchVisitors($user, $like, $term, $limit),
            'user' => fn (string $like, string $term, int $limit) => $this->searchUsers($user, $like, $term, $limit),
            'approval_request' => fn (string $like, string $term, int $limit) => $this->searchApprovals($user, $like, $term, $limit),
            'notification' => fn (string $like, string $term, int $limit) => $this->searchNotifications($user, $like, $term, $limit),
            'report_shortcut' => fn (string $like, string $term, int $limit) => $this->searchReportShortcuts($user, $term, $limit),
        ];

        if ($type !== null && $type !== '') {
            return array_key_exists($type, $all) ? [$type => $all[$type]] : [];
        }

        return $all;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchHouses(User $user, string $like, string $term, int $limit): Collection
    {
        $query = PoultryHouse::query()
            ->notArchived()
            ->where(function (Builder $builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });

        if ($user->isFlockman()) {
            $houseIds = $user->assignedHouses()->pluck('poultry_houses.id');
            if ($houseIds->isEmpty()) {
                return collect();
            }
            $query->whereIn('id', $houseIds);
        }

        return $this->orderByRelevance($query, 'name', $term)
            ->limit($limit)
            ->get()
            ->map(function (PoultryHouse $house) {
                $status = $house->displayStatus();

                return [
                    'type' => 'poultry_house',
                    'id' => $house->id,
                    'title' => $house->name,
                    'subtitle' => 'Capacity '.$house->capacity.' birds',
                    'status' => $status,
                    'status_label' => $house->displayStatusLabel(),
                    'icon' => 'house',
                    'destination' => [
                        'name' => 'poultry_houses',
                        'id' => $house->id,
                    ],
                    'metadata' => [
                        'capacity' => $house->capacity,
                    ],
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchBatches(User $user, string $like, string $term, int $limit): Collection
    {
        $query = PoultryBatch::query()
            ->with('poultryHouse:id,name')
            ->where(function (Builder $builder) use ($like) {
                $builder->where('batch_code', 'like', $like)
                    ->orWhere('breed', 'like', $like)
                    ->orWhere('supplier', 'like', $like)
                    ->orWhere('remarks', 'like', $like)
                    ->orWhereHas('poultryHouse', fn (Builder $house) => $house->where('name', 'like', $like));
            });

        if ($user->isFlockman()) {
            $batchIds = $user->accessibleBatchIds();
            if ($batchIds === []) {
                return collect();
            }
            $query->whereIn('id', $batchIds);
        }

        return $this->orderByRelevance($query, 'batch_code', $term)
            ->limit($limit)
            ->get()
            ->map(function (PoultryBatch $batch) use ($user) {
                $houseName = $batch->poultryHouse?->name;
                $parts = array_filter([
                    $batch->breed,
                    $houseName,
                    $batch->status->label(),
                ]);

                return [
                    'type' => 'poultry_batch',
                    'id' => $batch->id,
                    'title' => $batch->batch_code,
                    'subtitle' => implode(' • ', $parts),
                    'status' => $batch->status->value,
                    'status_label' => $batch->status->label(),
                    'icon' => 'batch',
                    'destination' => [
                        'name' => $user->isFlockman() ? 'my_batches' : 'poultry_batches',
                        'id' => $batch->id,
                    ],
                    'metadata' => [
                        'house_id' => $batch->poultry_house_id,
                        'house_name' => $houseName,
                    ],
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchInventory(User $user, string $like, string $term, int $limit): Collection
    {
        $query = InventoryItem::query()
            ->where(function (Builder $builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('unit', 'like', $like);
            });

        if ($user->isFlockman()) {
            $query->whereIn('category', [
                InventoryCategory::Feed->value,
                InventoryCategory::Medicine->value,
            ]);
        } elseif (! $user->isManager() && ! $user->isSecretary()) {
            return collect();
        }

        return $this->orderByRelevance($query, 'name', $term)
            ->limit($limit)
            ->get()
            ->map(function (InventoryItem $item) use ($user) {
                $stockLabel = rtrim(rtrim(number_format($item->current_stock, 2, '.', ''), '0'), '.').' '.$item->unit;
                $categoryLabel = $item->category->label();
                $destination = $user->isFlockman()
                    ? ($item->category === InventoryCategory::Medicine ? 'medicine_records' : 'feed_records')
                    : 'inventory_items';

                return [
                    'type' => 'inventory_item',
                    'id' => $item->id,
                    'title' => $item->name,
                    'subtitle' => $categoryLabel.' • '.$stockLabel.' available',
                    'status' => $item->isCriticalStock() ? 'critical' : ($item->isLowStock() ? 'low_stock' : 'in_stock'),
                    'status_label' => $item->isCriticalStock() ? 'Critical' : ($item->isLowStock() ? 'Low stock' : 'In stock'),
                    'icon' => 'inventory',
                    'destination' => [
                        'name' => $destination,
                        'id' => $item->id,
                    ],
                    'metadata' => [
                        'category' => $item->category->value,
                        'unit' => $item->unit,
                    ],
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchFeedRecords(User $user, string $like, string $term, int $limit): Collection
    {
        $batchIds = $this->scopedBatchIds($user);
        if ($batchIds !== null && $batchIds === []) {
            return collect();
        }

        $query = FeedRecord::query()
            ->with(['batch:id,batch_code', 'item:id,name,unit'])
            ->when($batchIds !== null, fn (Builder $q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->where(function (Builder $builder) use ($like) {
                $builder->where('remarks', 'like', $like)
                    ->orWhereHas('batch', fn (Builder $b) => $b->where('batch_code', 'like', $like))
                    ->orWhereHas('item', fn (Builder $i) => $i->where('name', 'like', $like));
            })
            ->latest('record_date')
            ->latest('id')
            ->limit($limit);

        return $query->get()->map(function (FeedRecord $record) {
            $batchCode = $record->batch?->batch_code ?? 'Batch';
            $itemName = $record->item?->name ?? 'Feed';
            $qty = rtrim(rtrim(number_format((float) $record->quantity, 2, '.', ''), '0'), '.');

            return [
                'type' => 'feed_record',
                'id' => $record->id,
                'title' => $itemName.' — '.$batchCode,
                'subtitle' => $qty.' '.($record->item?->unit ?? 'units').' • '.$record->record_date?->format('M j, Y'),
                'status' => null,
                'status_label' => null,
                'icon' => 'feed',
                'destination' => [
                    'name' => 'feed_records',
                    'id' => $record->id,
                ],
                'metadata' => [
                    'batch_id' => $record->poultry_batch_id,
                    'record_date' => $record->record_date?->toDateString(),
                ],
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchMedicineRecords(User $user, string $like, string $term, int $limit): Collection
    {
        $batchIds = $this->scopedBatchIds($user);
        if ($batchIds !== null && $batchIds === []) {
            return collect();
        }

        $query = MedicineRecord::query()
            ->with(['batch:id,batch_code', 'item:id,name'])
            ->when($batchIds !== null, fn (Builder $q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->where(function (Builder $builder) use ($like) {
                $builder->where('dosage', 'like', $like)
                    ->orWhere('purpose', 'like', $like)
                    ->orWhere('remarks', 'like', $like)
                    ->orWhereHas('batch', fn (Builder $b) => $b->where('batch_code', 'like', $like))
                    ->orWhereHas('item', fn (Builder $i) => $i->where('name', 'like', $like));
            })
            ->latest('record_date')
            ->latest('id')
            ->limit($limit);

        return $query->get()->map(function (MedicineRecord $record) {
            $batchCode = $record->batch?->batch_code ?? 'Batch';
            $itemName = $record->item?->name ?? 'Medicine';

            return [
                'type' => 'medicine_record',
                'id' => $record->id,
                'title' => $itemName.' — '.$batchCode,
                'subtitle' => trim(($record->purpose ?: 'Medicine').' • '.$record->record_date?->format('M j, Y')),
                'status' => null,
                'status_label' => null,
                'icon' => 'medicine',
                'destination' => [
                    'name' => 'medicine_records',
                    'id' => $record->id,
                ],
                'metadata' => [
                    'batch_id' => $record->poultry_batch_id,
                    'record_date' => $record->record_date?->toDateString(),
                ],
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchMortalityRecords(User $user, string $like, string $term, int $limit): Collection
    {
        $batchIds = $this->scopedBatchIds($user);
        if ($batchIds !== null && $batchIds === []) {
            return collect();
        }

        $query = MortalityRecord::query()
            ->with(['batch:id,batch_code'])
            ->when($batchIds !== null, fn (Builder $q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->where(function (Builder $builder) use ($like) {
                $builder->where('cause', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhereHas('batch', fn (Builder $b) => $b->where('batch_code', 'like', $like));
            })
            ->latest('record_date')
            ->latest('id')
            ->limit($limit);

        return $query->get()->map(function (MortalityRecord $record) {
            $batchCode = $record->batch?->batch_code ?? 'Batch';
            $count = (int) ($record->death_count ?? 0);

            return [
                'type' => 'mortality_record',
                'id' => $record->id,
                'title' => 'Mortality — '.$batchCode,
                'subtitle' => $count.' bird'.($count === 1 ? '' : 's').' • '.$record->record_date?->format('M j, Y'),
                'status' => null,
                'status_label' => $record->cause,
                'icon' => 'mortality',
                'destination' => [
                    'name' => 'mortality_records',
                    'id' => $record->id,
                ],
                'metadata' => [
                    'batch_id' => $record->poultry_batch_id,
                    'record_date' => $record->record_date?->toDateString(),
                ],
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchObservations(User $user, string $like, string $term, int $limit): Collection
    {
        $batchIds = $this->scopedBatchIds($user);
        if ($batchIds !== null && $batchIds === []) {
            return collect();
        }

        $query = FarmObservation::query()
            ->with(['batch:id,batch_code'])
            ->when($batchIds !== null, fn (Builder $q) => $q->whereIn('poultry_batch_id', $batchIds))
            ->where(function (Builder $builder) use ($like) {
                $builder->where('observation', 'like', $like)
                    ->orWhere('environmental_conditions', 'like', $like)
                    ->orWhere('remarks', 'like', $like)
                    ->orWhereHas('batch', fn (Builder $b) => $b->where('batch_code', 'like', $like));
            })
            ->latest('record_date')
            ->latest('id')
            ->limit($limit);

        return $query->get()->map(function (FarmObservation $observation) {
            $batchCode = $observation->batch?->batch_code ?? 'Batch';
            $snippet = $observation->observation ?: ($observation->environmental_conditions ?: 'Observation');

            return [
                'type' => 'farm_observation',
                'id' => $observation->id,
                'title' => 'Observation — '.$batchCode,
                'subtitle' => \Illuminate\Support\Str::limit($snippet, 80).' • '.$observation->record_date?->format('M j, Y'),
                'status' => null,
                'status_label' => null,
                'icon' => 'observation',
                'destination' => [
                    'name' => 'farm_observations',
                    'id' => $observation->id,
                ],
                'metadata' => [
                    'batch_id' => $observation->poultry_batch_id,
                    'record_date' => $observation->record_date?->toDateString(),
                ],
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchMortalityAnalyses(User $user, string $like, string $term, int $limit): Collection
    {
        if (! $user->isManager() && ! $user->isSecretary()) {
            return collect();
        }

        $query = MortalityAnalysis::query()
            ->with(['mortalityRecord.batch:id,batch_code'])
            ->where(function (Builder $builder) use ($like) {
                $builder->where('analysis_summary', 'like', $like)
                    ->orWhere('recommendations', 'like', $like)
                    ->orWhere('risk_level', 'like', $like)
                    ->orWhereHas('mortalityRecord.batch', fn (Builder $b) => $b->where('batch_code', 'like', $like));
            })
            ->latest('id')
            ->limit($limit);

        return $query->get()->map(function (MortalityAnalysis $analysis) {
            $batchCode = $analysis->mortalityRecord?->batch?->batch_code;
            $risk = $analysis->risk_level;

            return [
                'type' => 'mortality_analysis',
                'id' => $analysis->id,
                'title' => 'AI Advisory'.($batchCode ? ' — '.$batchCode : ''),
                'subtitle' => \Illuminate\Support\Str::limit((string) $analysis->analysis_summary, 90),
                'status' => $risk,
                'status_label' => $risk ? ucfirst((string) $risk) : null,
                'icon' => 'advisory',
                'destination' => [
                    'name' => 'mortality_analysis',
                    'id' => $analysis->mortality_record_id,
                ],
                'metadata' => [
                    'mortality_record_id' => $analysis->mortality_record_id,
                    'risk_level' => $risk,
                ],
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchVisitors(User $user, string $like, string $term, int $limit): Collection
    {
        if (! $user->isManager() && ! $user->isSecretary()) {
            return collect();
        }

        $query = Visitor::query()
            ->where(function (Builder $builder) use ($like) {
                $builder->where('visitor_name', 'like', $like)
                    ->orWhere('purpose', 'like', $like)
                    ->orWhere('vehicle_info', 'like', $like);
            });

        return $this->orderByRelevance($query, 'visitor_name', $term)
            ->latest('visit_date')
            ->limit($limit)
            ->get()
            ->map(function (Visitor $visitor) {
                return [
                    'type' => 'visitor',
                    'id' => $visitor->id,
                    'title' => $visitor->visitor_name,
                    'subtitle' => trim(($visitor->purpose ?: 'Visitor').' • '.$visitor->visit_date?->format('M j, Y')),
                    'status' => $visitor->time_out ? 'checked_out' : 'checked_in',
                    'status_label' => $visitor->time_out ? 'Checked out' : 'Checked in',
                    'icon' => 'visitor',
                    'destination' => [
                        'name' => 'visitor_detail',
                        'id' => $visitor->id,
                    ],
                    'metadata' => [
                        'visit_date' => $visitor->visit_date?->toDateString(),
                    ],
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchUsers(User $user, string $like, string $term, int $limit): Collection
    {
        if (! $user->isManager() && ! $user->isSecretary()) {
            return collect();
        }

        $query = User::query()
            ->where(function (Builder $builder) use ($like) {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });

        return $this->orderByRelevance($query, 'name', $term)
            ->limit($limit)
            ->get()
            ->map(function (User $found) {
                /** @var UserRole $role */
                $role = $found->role;

                return [
                    'type' => 'user',
                    'id' => $found->id,
                    'title' => $found->name,
                    'subtitle' => $role->label().' • '.$found->email,
                    'status' => $found->is_active ? 'active' : 'inactive',
                    'status_label' => $found->is_active ? 'Active' : 'Inactive',
                    'icon' => 'user',
                    'destination' => [
                        'name' => 'users',
                        'id' => $found->id,
                    ],
                    'metadata' => [
                        'role' => $role->value,
                    ],
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchApprovals(User $user, string $like, string $term, int $limit): Collection
    {
        if (! $user->isManager() && ! $user->isSecretary()) {
            return collect();
        }

        $query = ApprovalRequest::query()
            ->with(['subjectUser:id,name,email', 'requester:id,name'])
            ->when(! $user->isManager(), fn (Builder $q) => $q->where('requested_by', $user->id))
            ->where(function (Builder $builder) use ($like) {
                $builder->where('remarks', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhereHas('subjectUser', function (Builder $u) use ($like) {
                        $u->where('name', 'like', $like)->orWhere('email', 'like', $like);
                    })
                    ->orWhereHas('requester', function (Builder $u) use ($like) {
                        $u->where('name', 'like', $like);
                    });
            })
            ->latest('id')
            ->limit($limit);

        return $query->get()->map(function (ApprovalRequest $request) {
            $subjectName = $request->subjectUser?->name
                ?? ($request->payload['name'] ?? 'Approval request');

            return [
                'type' => 'approval_request',
                'id' => $request->id,
                'title' => $subjectName,
                'subtitle' => $request->type->value.' • '.ucfirst($request->status->value),
                'status' => $request->status->value,
                'status_label' => ucfirst($request->status->value),
                'icon' => 'approval',
                'destination' => [
                    'name' => 'approvals',
                    'id' => $request->id,
                ],
                'metadata' => [
                    'type' => $request->type->value,
                ],
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchNotifications(User $user, string $like, string $term, int $limit): Collection
    {
        $query = AppNotification::query()
            ->where('user_id', $user->id)
            ->active()
            ->where(function (Builder $builder) use ($like) {
                $builder->where('title', 'like', $like)
                    ->orWhere('message', 'like', $like);
            })
            ->latest('id')
            ->limit($limit);

        return $query->get()->map(function (AppNotification $notification) {
            return [
                'type' => 'notification',
                'id' => $notification->id,
                'title' => $notification->title,
                'subtitle' => \Illuminate\Support\Str::limit((string) $notification->message, 90),
                'status' => $notification->isRead() ? 'read' : 'unread',
                'status_label' => $notification->statusLabel(),
                'icon' => 'notification',
                'destination' => [
                    'name' => 'notifications',
                    'id' => $notification->id,
                ],
                'metadata' => [
                    'priority' => $notification->priority?->value,
                    'notification_type' => $notification->type?->value,
                ],
            ];
        });
    }

    /**
     * Dynamic report shortcuts — not stored records.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function searchReportShortcuts(User $user, string $term, int $limit): Collection
    {
        if (! $user->isManager() && ! $user->isSecretary()) {
            return collect();
        }

        $needle = mb_strtolower($term);
        $reports = [
            ['key' => 'inventory', 'label' => 'Inventory Report'],
            ['key' => 'low-stock', 'label' => 'Low-Stock Report'],
            ['key' => 'expiring-inventory', 'label' => 'Expiring Inventory'],
            ['key' => 'stock-movement', 'label' => 'Stock Movement History'],
            ['key' => 'mortality', 'label' => 'Mortality Report'],
            ['key' => 'feed', 'label' => 'Feed Report'],
            ['key' => 'medicine', 'label' => 'Medicine Report'],
            ['key' => 'weight', 'label' => 'Weight Monitoring'],
            ['key' => 'environmental', 'label' => 'Environmental Report'],
            ['key' => 'visitors', 'label' => 'Visitor Log'],
            ['key' => 'batch-performance', 'label' => 'Batch Performance'],
            ['key' => 'manure-revenue', 'label' => 'Chicken Manure Revenue'],
            ['key' => 'expenses', 'label' => 'Operational Expenses'],
        ];

        if ($user->canViewConfidentialFinance()) {
            $reports = [
                ...$reports,
                ['key' => 'vitarich-revenue', 'label' => 'Vitarich Harvest Revenue'],
                ['key' => 'profit-summary', 'label' => 'Profit Summary'],
                ['key' => 'financial', 'label' => 'Farm Financial Summary'],
                ['key' => 'comparative', 'label' => 'Comparative Report'],
            ];
        }

        return collect($reports)
            ->filter(function (array $report) use ($needle) {
                return str_contains(mb_strtolower($report['label']), $needle)
                    || str_contains(mb_strtolower(str_replace('-', ' ', $report['key'])), $needle);
            })
            ->take($limit)
            ->values()
            ->map(function (array $report, int $index) {
                return [
                    'type' => 'report_shortcut',
                    'id' => $index + 1,
                    'title' => $report['label'],
                    'subtitle' => 'Generate report',
                    'status' => null,
                    'status_label' => null,
                    'icon' => 'report',
                    'destination' => [
                        'name' => 'reports',
                        'id' => $report['key'],
                    ],
                    'metadata' => [
                        'report_key' => $report['key'],
                    ],
                ];
            });
    }

    /**
     * @return list<int>|null Null means no batch restriction.
     */
    private function scopedBatchIds(User $user): ?array
    {
        if (! $user->isFlockman()) {
            return null;
        }

        return $user->accessibleBatchIds();
    }

    private function likePattern(string $term): string
    {
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

        return '%'.$escaped.'%';
    }

    /**
     * @param  Builder<\Illuminate\Database\Eloquent\Model>  $query
     * @return Builder<\Illuminate\Database\Eloquent\Model>
     */
    private function orderByRelevance(Builder $query, string $column, string $term): Builder
    {
        $starts = $term.'%';

        return $query
            ->orderByRaw(
                "CASE WHEN {$column} = ? THEN 0 WHEN {$column} LIKE ? THEN 1 ELSE 2 END",
                [$term, $starts]
            )
            ->orderBy($column);
    }

    private function labelFor(string $type): string
    {
        return match ($type) {
            'poultry_house' => 'Poultry Houses',
            'poultry_batch' => 'Poultry Batches',
            'inventory_item' => 'Inventory',
            'feed_record' => 'Feed Records',
            'medicine_record' => 'Medicine Records',
            'mortality_record' => 'Mortality Records',
            'farm_observation' => 'Environmental Monitoring',
            'mortality_analysis' => 'AI Advisory',
            'visitor' => 'Visitors',
            'user' => 'Users',
            'approval_request' => 'Approval Requests',
            'notification' => 'Notifications',
            'report_shortcut' => 'Reports',
            default => 'Results',
        };
    }
}
