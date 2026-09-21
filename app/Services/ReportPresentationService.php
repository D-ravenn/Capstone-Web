<?php

namespace App\Services;

use App\Models\FarmSetting;
use App\Models\PoultryBatch;
use App\Models\User;
use App\Support\ReportFormatter;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportPresentationService
{
  private static int $reportSequence = 0;

  /**
   * @param  array<string, mixed>  $report
   * @return array<string, mixed>
   */
  public function present(array $report, string $type, ?User $user = null): array
  {
    $rows = collect($report['rows'] ?? []);
    $summary = $report['summary'] ?? [];
    $filters = $report['filters'] ?? [];

    $columns = $this->columnsFor($type, $rows, $user);
    $cards = $this->summaryCardsFor($type, $summary, $rows, $user);
    $charts = $this->chartsFor($type, $summary, $rows, $user);
    $insights = $this->insightsFor($type, $summary, $rows, $user);
    $sections = $this->sectionsFor($type, $summary, $rows, $user);
    $reportId = $this->reportId();
    $verificationCode = strtoupper(substr(hash_hmac(
      'sha256',
      $reportId.'|'.($report['title'] ?? $type).'|'.($report['generated_at'] ?? now()),
      (string) config('app.key')
    ), 0, 16));

    return array_merge($report, [
      'type' => $type,
      'subtitle' => 'Professional Farm Operations Report',
      'farm_name' => config('riamel.farm_name', 'Riamel Poultry Farm'),
      'farm_address' => config('riamel.farm_address', 'Kidapawan City, Cotabato, Philippines'),
      'report_id' => $reportId,
      'verification_code' => $verificationCode,
      'generated_at' => ReportFormatter::datetime($report['generated_at'] ?? now()),
      'generated_by' => $user?->name ?? 'System',
      'generated_by_role' => $user ? Str::headline($user->role->value ?? (string) $user->role) : null,
      'period' => $this->periodLabel($filters),
      'filter_labels' => $this->filterLabels($filters),
      'summary_cards' => $cards,
      'insights' => $insights,
      'charts' => $charts,
      'columns' => $columns,
      'sections' => $sections,
      'table_totals' => $this->tableTotalsFor($type, $rows),
      'photo_evidence' => $this->photoEvidenceFor($type, $rows),
      'row_highlight' => $this->rowHighlightRules($type),
      'orientation' => $this->orientationFor($type),
      'system_version' => 'v'.config('riamel.system_version', '1.0'),
      'disclaimer' => 'This system does not replace accounting software.',
    ]);
  }

  private function reportId(): string
  {
    $sequence = ((int) now()->format('His') + self::$reportSequence++) % 1000000;

    return 'RPF-'.now()->format('Y-m-d-').str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
  }

  /**
   * @param  array<string, string|null>  $filters
   */
  private function periodLabel(array $filters): string
  {
    $from = $filters['date_from'] ?? null;
    $to = $filters['date_to'] ?? null;

    if ($from && $to) {
      return ReportFormatter::date($from).' – '.ReportFormatter::date($to);
    }

    if ($from) {
      return 'From '.ReportFormatter::date($from);
    }

    if ($to) {
      return 'Through '.ReportFormatter::date($to);
    }

    return 'All available records';
  }

  /**
   * @param  array<string, string|null>  $filters
   * @return array<int, array{label: string, value: string}>
   */
  private function filterLabels(array $filters): array
  {
    $labels = [];

    $labels[] = [
      'label' => 'Report period',
      'value' => $this->periodLabel($filters),
    ];

    if (! empty($filters['batch_id'])) {
      $batch = PoultryBatch::query()->with('house')->find($filters['batch_id']);
      $labels[] = [
        'label' => 'Selected batch',
        'value' => $batch?->batch_code ?? 'Batch #'.$filters['batch_id'],
      ];
      $labels[] = [
        'label' => 'Poultry house',
        'value' => $batch?->house?->name ?? 'All houses',
      ];
    } else {
      $labels[] = [
        'label' => 'Selected batch',
        'value' => 'All batches',
      ];
      $labels[] = [
        'label' => 'Poultry house',
        'value' => 'All houses',
      ];
    }

    return $labels;
  }

  private function orientationFor(string $type): string
  {
    return in_array($type, ['batch-performance', 'comparative', 'stock-movement'], true)
      ? 'landscape'
      : 'portrait';
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{key: string, label: string, type: string}>
   */
  private function columnsFor(string $type, Collection $rows, ?User $user = null): array
  {
    if ($rows->isEmpty()) {
      return [];
    }

    $first = (array) $rows->first();
    $types = $this->columnTypesFor($type);
    $visible = $this->visibleColumnsFor($type, array_keys($first), $user);

    return collect($visible)
      ->map(fn (string $key) => [
        'key' => $key,
        'label' => ReportFormatter::label($key),
        'type' => $types[$key] ?? $this->inferColumnType($key),
      ])
      ->values()
      ->all();
  }

  /**
   * @param  array<int, string>  $available
   * @return array<int, string>
   */
  private function visibleColumnsFor(string $type, array $available, ?User $user = null): array
  {
    $canViewFinance = $user?->canViewConfidentialFinance() ?? true;

    $preferred = match ($type) {
      'mortality' => ['record_date', 'batch_code', 'house_name', 'death_count', 'cause', 'recorded_by', 'photo_count'],
      'batch-performance', 'comparative' => $canViewFinance
        ? [
          'batch_code', 'breed', 'house_name', 'age_days', 'bird_count', 'current_population',
          'mortality_rate_percent', 'feed_consumed', 'avg_weight_kg', 'net_profit', 'performance_badge',
        ]
        : [
          'batch_code', 'breed', 'house_name', 'age_days', 'bird_count', 'current_population',
          'birds_sold', 'harvest_recovery_count', 'mortality_rate_percent', 'feed_consumed',
          'avg_weight_kg', 'performance_badge',
        ],
      'weight' => $canViewFinance
        ? [
          'record_date', 'batch_code', 'house_name', 'sample_size', 'avg_weight_kg',
          'estimated_total_kg', 'price_per_kg', 'projected_revenue', 'weight_category',
        ]
        : [
          'record_date', 'batch_code', 'house_name', 'sample_size', 'avg_weight_kg',
          'estimated_total_kg', 'weight_category',
        ],
      'inventory', 'low-stock' => [
        'name', 'category', 'current_stock', 'reorder_level', 'critical_level',
        'days_remaining', 'unit', 'is_low_stock', 'is_critical', 'is_out_of_stock',
      ],
      default => $available,
    };

    return array_values(array_intersect($preferred, $available));
  }

  /**
   * @return array<string, string>
   */
  private function columnTypesFor(string $type): array
  {
    $common = [
      'amount' => 'money',
      'unit_price' => 'money',
      'price_per_kg' => 'money',
      'projected_revenue' => 'money',
      'total_amount' => 'money',
      'total_revenue' => 'money',
      'vitarich_revenue' => 'money',
      'manure_revenue' => 'money',
      'operational_expenses' => 'money',
      'estimated_net_profit' => 'money',
      'net_profit' => 'money',
      'expenses' => 'money',
      'total_expenses' => 'money',
      'avg_weight_kg' => 'weight',
      'avg_harvest_weight_kg' => 'weight',
      'estimated_total_kg' => 'weight',
      'kilograms_sold' => 'weight',
      'feed_per_bird' => 'quantity',
      'mortality_rate_percent' => 'percent',
      'death_count' => 'population',
      'bird_count' => 'population',
      'current_population' => 'population',
      'birds_supplied' => 'population',
      'birds_sold' => 'population',
      'record_date' => 'date',
      'transaction_date' => 'date',
      'visit_date' => 'date',
      'arrival_date' => 'date',
      'expected_harvest_date' => 'date',
      'expires_at' => 'date',
      'is_low_stock' => 'boolean',
      'is_critical' => 'boolean',
      'is_out_of_stock' => 'boolean',
    ];

    return $common;
  }

  private function inferColumnType(string $key): string
  {
    if (str_contains($key, 'amount') || str_contains($key, 'revenue') || str_contains($key, 'expense') || str_contains($key, 'profit')) {
      return 'money';
    }

    if (str_contains($key, 'weight') || str_contains($key, '_kg')) {
      return 'weight';
    }

    if (str_contains($key, 'percent') || str_contains($key, 'rate')) {
      return 'percent';
    }

    if (str_contains($key, 'date')) {
      return 'date';
    }

    if (str_contains($key, 'count') || str_contains($key, 'population') || str_contains($key, 'deaths')) {
      return 'integer';
    }

    if (str_starts_with($key, 'is_')) {
      return 'boolean';
    }

    return 'text';
  }

  /**
   * @param  array<string, mixed>  $summary
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string}>
   */
  private function summaryCardsFor(string $type, array $summary, Collection $rows, ?User $user = null): array
  {
    $canViewFinance = $user?->canViewConfidentialFinance() ?? true;

    $definitions = match ($type) {
      'inventory', 'low-stock' => [
        ['key' => 'total_items', 'label' => 'Total stock items', 'type' => 'integer', 'fallback' => $rows->count()],
        ['key' => 'low_stock_items', 'label' => 'Low-stock items', 'type' => 'integer', 'fallback' => $type === 'low-stock' ? $rows->count() : null],
        ['key' => 'critical_items', 'label' => 'Critical items', 'type' => 'integer', 'fallback' => $rows->where('is_critical', true)->count()],
        ['key' => 'out_of_stock_items', 'label' => 'Out-of-stock items', 'type' => 'integer', 'fallback' => $rows->where('is_out_of_stock', true)->count()],
        ['key' => 'expiring_items', 'label' => 'Expiring items', 'type' => 'integer', 'fallback' => $rows->whereNotNull('days_remaining')->where('days_remaining', '<=', 30)->count()],
      ],
      'expiring-inventory' => [
        ['key' => 'expiring_items', 'label' => 'Expiring items', 'type' => 'integer'],
        ['key' => 'window_days', 'label' => 'Expiry window', 'type' => 'text', 'suffix' => ' days'],
      ],
      'stock-movement' => [
        ['key' => 'transaction_count', 'label' => 'Stock movements', 'type' => 'integer'],
      ],
      'mortality' => [
        ['key' => 'total_deaths', 'label' => 'Total mortalities', 'type' => 'population'],
        ['key' => 'mortality_rate_percent', 'label' => 'Mortality rate', 'type' => 'percent'],
        ['key' => 'incident_count', 'label' => 'Mortality incidents', 'type' => 'integer'],
        ['key' => 'total_photos', 'label' => 'Documented photos', 'type' => 'integer'],
      ],
      'feed' => [
        ['key' => 'total_quantity', 'label' => 'Total feed used', 'type' => 'quantity'],
        ['key' => 'record_count', 'label' => 'Feed records', 'type' => 'integer'],
      ],
      'medicine' => [
        ['key' => 'total_quantity', 'label' => 'Total medicine used', 'type' => 'quantity'],
        ['key' => 'record_count', 'label' => 'Medicine records', 'type' => 'integer'],
        ['key' => 'medicine_cost', 'label' => 'Recorded medicine expenses', 'type' => 'money'],
        ['key' => 'expiring_medicines', 'label' => 'Medicines nearing expiry', 'type' => 'integer'],
      ],
      'weight' => $canViewFinance
        ? [
          ['key' => 'latest_avg_weight_kg', 'label' => 'Latest average weight', 'type' => 'weight'],
          ['key' => 'highest_avg_weight_kg', 'label' => 'Highest weight', 'type' => 'weight'],
          ['key' => 'lowest_avg_weight_kg', 'label' => 'Lowest weight', 'type' => 'weight'],
          ['key' => 'projected_revenue', 'label' => 'Projected revenue', 'type' => 'money'],
        ]
        : [
          ['key' => 'latest_avg_weight_kg', 'label' => 'Latest average weight', 'type' => 'weight'],
          ['key' => 'highest_avg_weight_kg', 'label' => 'Highest weight', 'type' => 'weight'],
          ['key' => 'lowest_avg_weight_kg', 'label' => 'Lowest weight', 'type' => 'weight'],
        ],
      'environmental' => [
        ['key' => 'record_count', 'label' => 'Environmental records', 'type' => 'integer'],
      ],
      'visitors' => [
        ['key' => 'visitor_count', 'label' => 'Total visitors', 'type' => 'integer'],
        ['key' => 'still_checked_in', 'label' => 'Still checked in', 'type' => 'integer'],
      ],
      'batch-performance', 'comparative' => [
        ['key' => 'batch_count', 'label' => 'Active batches', 'type' => 'integer'],
        ['key' => 'total_mortality', 'label' => 'Total mortality', 'type' => 'population'],
        ['key' => 'total_mortality_photos', 'label' => 'Mortality photos', 'type' => 'integer'],
      ],
      'vitarich-revenue', 'manure-revenue' => [
        ['key' => 'transaction_count', 'label' => 'Transactions', 'type' => 'integer'],
        ['key' => 'total_amount', 'label' => 'Total revenue', 'type' => 'money'],
      ],
      'expenses' => [
        ['key' => 'transaction_count', 'label' => 'Expense entries', 'type' => 'integer'],
        ['key' => 'total_expenses', 'label' => 'Total expenses', 'type' => 'money'],
      ],
      'profit-summary', 'financial' => [
        ['key' => 'total_revenue', 'label' => 'Total revenue', 'type' => 'money'],
        ['key' => 'vitarich_revenue', 'label' => 'Vitarich revenue', 'type' => 'money'],
        ['key' => 'manure_revenue', 'label' => 'Manure revenue', 'type' => 'money'],
        ['key' => 'operational_expenses', 'label' => 'Total expenses', 'type' => 'money'],
        ['key' => 'estimated_net_profit', 'label' => 'Net profit', 'type' => 'money'],
      ],
      default => [],
    };

    $cards = [];

    foreach ($definitions as $definition) {
      $key = $definition['key'];
      $value = $summary[$key] ?? ($definition['fallback'] ?? null);

      if ($value === null && $key === 'low_stock_items' && $type === 'low-stock') {
        $value = $rows->count();
      }

      if ($value === null) {
        continue;
      }

      $formatted = ReportFormatter::formatCell($value, $definition['type']);
      if (! empty($definition['suffix']) && $definition['type'] === 'text') {
        $formatted = $formatted.' '.$definition['suffix'];
      }

      $cards[] = [
        'label' => $definition['label'],
        'value' => $formatted,
        'status' => $this->cardStatus($definition['label'], $value),
      ];
    }

    if (in_array($type, ['profit-summary', 'financial'], true)
      && isset($summary['total_revenue'], $summary['estimated_net_profit'])
      && (float) $summary['total_revenue'] > 0) {
      $margin = round(((float) $summary['estimated_net_profit'] / (float) $summary['total_revenue']) * 100, 2);
      $cards[] = [
        'label' => 'Profit margin',
        'value' => ReportFormatter::percent($margin),
        'status' => $margin >= 15 ? 'normal' : ($margin >= 0 ? 'warning' : 'critical'),
      ];
    }

    foreach ($this->computedCardsFor($type, $summary, $rows) as $extra) {
      $cards[] = $extra;
    }

    return $cards;
  }

  /**
   * Rule-based status badge for a summary card.
   */
  private function cardStatus(string $label, mixed $value): ?string
  {
    $number = is_numeric($value) ? (float) $value : null;

    return match ($label) {
      'Critical items' => $number > 0 ? 'critical' : 'normal',
      'Low-stock items' => $number > 0 ? 'warning' : 'normal',
      'Out-of-stock items' => $number > 0 ? 'critical' : 'normal',
      'Expiring items' => $number > 0 ? 'warning' : 'normal',
      'Medicines nearing expiry' => $number > 0 ? 'warning' : 'normal',
      'Mortality rate' => $number > 5 ? 'critical' : ($number >= 2 ? 'warning' : 'normal'),
      'Net profit' => $number !== null ? ($number >= 0 ? 'normal' : 'critical') : null,
      'Still checked in' => $number > 0 ? 'warning' : 'normal',
      default => null,
    };
  }

  /**
   * Additional derived KPI cards per report type.
   *
   * @param  array<string, mixed>  $summary
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function computedCardsFor(string $type, array $summary, Collection $rows): array
  {
    if ($rows->isEmpty()) {
      return [];
    }

    return match ($type) {
      'inventory' => [[
        'label' => 'Total inventory value',
        'value' => 'Not available — unit costs not recorded',
        'status' => 'warning',
      ]],
      'feed' => $this->feedComputedCards($rows),
      'mortality' => $this->mortalityComputedCards($summary, $rows),
      'weight' => $this->weightComputedCards($rows),
      'environmental' => $this->environmentalComputedCards($rows),
      'visitors' => $this->visitorComputedCards($rows),
      'medicine' => $this->medicineComputedCards($rows),
      'vitarich-revenue' => $this->vitarichComputedCards($rows),
      'manure-revenue' => $this->manureComputedCards($rows),
      'financial' => $this->financialComputedCards($summary),
      default => [],
    };
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function feedComputedCards(Collection $rows): array
  {
    $byBatch = $rows->groupBy('batch_code')->map(fn ($g) => $g->sum('quantity'))->sortDesc();
    $byDay = $rows->groupBy('record_date')->map(fn ($g) => $g->sum('quantity'));
    $avgPerDay = $byDay->isNotEmpty() ? round($byDay->avg(), 2) : 0;
    $cards = [];

    if ($byBatch->isNotEmpty()) {
      $cards[] = ['label' => 'Highest consuming batch', 'value' => $byBatch->keys()->first().' ('.ReportFormatter::quantity($byBatch->first()).')'];
      $cards[] = ['label' => 'Lowest consuming batch', 'value' => $byBatch->keys()->last().' ('.ReportFormatter::quantity($byBatch->last()).')'];
    }

    $cards[] = ['label' => 'Average feed per day', 'value' => ReportFormatter::quantity($avgPerDay)];

    $batchPopulations = PoultryBatch::query()
      ->whereIn('batch_code', $byBatch->keys()->filter())
      ->pluck('current_population', 'batch_code');
    $totalPopulation = max(1, (int) $batchPopulations->sum());
    $feedPerBird = round((float) $rows->sum('quantity') / $totalPopulation, 3);
    $units = $rows->pluck('unit')->filter()->map(fn ($unit) => strtolower((string) $unit))->unique();
    $isKilograms = $units->isNotEmpty() && $units->every(fn ($unit) => in_array($unit, ['kg', 'kilogram', 'kilograms'], true));
    $unitLabel = $isKilograms ? 'kg/bird' : 'recorded units/bird';
    $cards[] = ['label' => 'Feed per bird', 'value' => number_format($feedPerBird, 3).' '.$unitLabel];
    $cards[] = [
      'label' => 'Feed efficiency ratio',
      'value' => $isKilograms
        ? 'Requires matching live-weight gain records'
        : 'Not available — feed is not recorded in kilograms',
      'status' => 'warning',
    ];

    return $cards;
  }

  /**
   * @param  array<string, mixed>  $summary
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function mortalityComputedCards(array $summary, Collection $rows): array
  {
    $peak = $rows->sortByDesc('death_count')->first();
    $cards = [];

    if ($peak && ($peak['death_count'] ?? 0) > 0) {
      $cards[] = [
        'label' => 'Peak mortality day',
        'value' => ReportFormatter::date($peak['record_date'] ?? null).' ('.$peak['death_count'].' birds)',
        'status' => 'warning',
      ];
    }

    $batch = $rows->groupBy('batch_code')
      ->map(fn ($g) => $g->sum('death_count'))
      ->sortDesc();

    if ($batch->isNotEmpty()) {
      $cards[] = ['label' => 'Highest mortality batch', 'value' => $batch->keys()->first()];
    }

    return $cards;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function weightComputedCards(Collection $rows): array
  {
    $byBatch = $rows->groupBy('batch_code')->map(fn ($g) => round((float) $g->avg('avg_weight_kg'), 3))->sortDesc();
    $avg = (float) $rows->avg('avg_weight_kg');
    $cards = [];

    if ($byBatch->isNotEmpty()) {
      $cards[] = ['label' => 'Best-performing batch', 'value' => $byBatch->keys()->first().' ('.ReportFormatter::weight($byBatch->first()).')'];
    }

    $gains = $rows->groupBy('batch_code')->map(function ($group) {
      $sorted = $group->sortBy('record_date')->values();
      return $sorted->count() >= 2
        ? (float) $sorted->last()['avg_weight_kg'] - (float) $sorted->first()['avg_weight_kg']
        : 0;
    });
    $cards[] = ['label' => 'Average weight gain', 'value' => ReportFormatter::weight((float) $gains->avg(), 3)];

    $status = $avg >= 1.8 ? 'normal' : ($avg >= 1.2 ? 'warning' : 'critical');
    $readiness = $avg >= 1.8 ? 'Harvest ready' : ($avg >= 1.2 ? 'Approaching' : 'Growing');
    $cards[] = ['label' => 'Harvest readiness', 'value' => $readiness, 'status' => $status];

    return $cards;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function environmentalComputedCards(Collection $rows): array
  {
    $temps = $rows->pluck('temperature')->filter();
    $humidity = $rows->pluck('humidity')->filter();
    $abnormal = $rows->filter(fn ($r) => ! empty($r['environmental_conditions']) && $r['environmental_conditions'] !== 'normal')->count();
    $cards = [];

    if ($temps->isNotEmpty()) {
      $avgTemp = round((float) $temps->avg(), 1);
      $cards[] = ['label' => 'Average temperature', 'value' => $avgTemp.' °C', 'status' => $avgTemp > FarmSetting::tempMax() ? 'warning' : 'normal'];
      $hottest = $rows->sortByDesc('temperature')->first();
      $coldest = $rows->sortBy('temperature')->first();
      $cards[] = ['label' => 'Hottest day', 'value' => ReportFormatter::date($hottest['record_date'] ?? null).' ('.number_format((float) ($hottest['temperature'] ?? 0), 1).' °C)'];
      $cards[] = ['label' => 'Coldest day', 'value' => ReportFormatter::date($coldest['record_date'] ?? null).' ('.number_format((float) ($coldest['temperature'] ?? 0), 1).' °C)'];
    }

    if ($humidity->isNotEmpty()) {
      $avgHum = round((float) $humidity->avg(), 1);
      $cards[] = ['label' => 'Average humidity', 'value' => $avgHum.'%', 'status' => $avgHum > FarmSetting::humidityMax() ? 'warning' : 'normal'];
    }

    $cards[] = ['label' => 'Abnormal conditions', 'value' => (string) $abnormal, 'status' => $abnormal > 0 ? 'warning' : 'normal'];

    return $cards;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function visitorComputedCards(Collection $rows): array
  {
    $byPurpose = $rows->groupBy('purpose')->sortByDesc(fn ($g) => $g->count());
    $cards = [];

    if ($byPurpose->isNotEmpty()) {
      $cards[] = ['label' => 'Most frequent visitor type', 'value' => (string) ($byPurpose->keys()->first() ?: 'General')];
    }

    $peakDay = $rows->groupBy('visit_date')->map->count()->sortDesc();
    if ($peakDay->isNotEmpty()) {
      $cards[] = ['label' => 'Peak visiting day', 'value' => ReportFormatter::date($peakDay->keys()->first()).' ('.$peakDay->first().')'];
    }

    return $cards;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function medicineComputedCards(Collection $rows): array
  {
    $byItem = $rows->groupBy('item_name')->map(fn ($g) => $g->sum('quantity'))->sortDesc();
    $cards = [];

    if ($byItem->isNotEmpty()) {
      $cards[] = ['label' => 'Most used medicine', 'value' => (string) $byItem->keys()->first()];
    }

    return $cards;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function vitarichComputedCards(Collection $rows): array
  {
    return [
      ['label' => 'Birds supplied by Vitarich', 'value' => ReportFormatter::population($rows->sum('birds_supplied'))],
      ['label' => 'Birds sold back to Vitarich', 'value' => ReportFormatter::population($rows->sum('birds_sold'))],
      ['label' => 'Kilograms sold', 'value' => ReportFormatter::weight($rows->sum('kilograms_sold'))],
      ['label' => 'Average harvest weight', 'value' => ReportFormatter::weight((float) $rows->avg('avg_harvest_weight_kg'))],
    ];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function manureComputedCards(Collection $rows): array
  {
    return [
      ['label' => 'Kilograms sold', 'value' => ReportFormatter::weight($rows->sum('quantity'))],
      ['label' => 'Average price per kilogram', 'value' => ReportFormatter::money((float) $rows->avg('unit_price'))],
    ];
  }

  /**
   * @param  array<string, mixed>  $summary
   * @return array<int, array{label: string, value: string, status?: string}>
   */
  private function financialComputedCards(array $summary): array
  {
    $cards = [];

    if (! empty($summary['top_performing_batch'])) {
      $cards[] = ['label' => 'Top-performing batch', 'value' => $summary['top_performing_batch'].' ('.ReportFormatter::money($summary['top_performing_batch_revenue']).')'];
    }
    if (! empty($summary['best_poultry_house'])) {
      $cards[] = ['label' => 'Best poultry house', 'value' => $summary['best_poultry_house'].' ('.ReportFormatter::money($summary['best_poultry_house_revenue']).')'];
    }
    if (! empty($summary['highest_weight_batch'])) {
      $cards[] = ['label' => 'Highest average weight', 'value' => $summary['highest_weight_batch'].' ('.ReportFormatter::weight($summary['highest_average_weight_kg']).')'];
    }
    if (! empty($summary['highest_manure_buyer'])) {
      $cards[] = ['label' => 'Highest manure revenue', 'value' => $summary['highest_manure_buyer'].' ('.ReportFormatter::money($summary['highest_manure_revenue']).')'];
    }

    return $cards;
  }

  /**
   * Keys that should trigger critical/warning row highlighting in the table.
   *
   * @return array<string, mixed>
   */
  private function rowHighlightRules(string $type): array
  {
    return match ($type) {
      'inventory', 'low-stock' => ['critical' => ['is_critical' => true], 'warning' => ['is_low_stock' => true]],
      'expiring-inventory' => ['critical_below' => ['days_remaining' => 7], 'warning_below' => ['days_remaining' => 14]],
      'batch-performance', 'comparative' => ['critical_above' => ['mortality_rate_percent' => 5], 'warning_above' => ['mortality_rate_percent' => 2]],
      'medicine' => ['critical_below' => ['days_remaining' => 7], 'warning_below' => ['days_remaining' => 30]],
      default => [],
    };
  }

  /**
   * Extra report-specific narrative/recommendation sections.
   *
   * @param  array<string, mixed>  $summary
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function sectionsFor(string $type, array $summary, Collection $rows, ?User $user = null): array
  {
    if ($rows->isEmpty()) {
      return [];
    }

    return match ($type) {
      'inventory', 'low-stock' => $this->recommendedPurchasesSection($rows),
      'mortality' => $this->mortalityCauseSection($rows),
      'environmental' => $this->environmentalRiskSection($rows),
      'visitors' => $this->biosecuritySection($summary, $rows),
      'expiring-inventory' => $this->expiryActionSection($rows),
      'batch-performance', 'comparative' => $this->batchScorecardSections($rows, $user),
      'vitarich-revenue' => $this->vitarichOperationsSection($rows),
      'manure-revenue' => $this->manureRevenueSection($rows),
      'profit-summary', 'financial' => $this->financialSections($summary, $rows),
      default => [],
    };
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function recommendedPurchasesSection(Collection $rows): array
  {
    $needing = $rows->filter(fn ($r) => ($r['is_low_stock'] ?? false) || ($r['is_critical'] ?? false));

    if ($needing->isEmpty()) {
      return [[
        'title' => 'Inventory Valuation',
        'type' => 'text',
        'items' => ['Total inventory value is not calculated because unit acquisition costs are not recorded for inventory items.'],
      ], [
        'title' => 'Recommended Purchases',
        'type' => 'text',
        'items' => ['All monitored inventory items are currently above their reorder levels. No purchases are recommended at this time.'],
      ]];
    }

    $items = $needing->sortByDesc('is_critical')->map(function ($r) {
      $priority = ($r['is_critical'] ?? false) ? 'Critical' : 'Reorder';
      $current = ReportFormatter::quantity($r['current_stock'] ?? 0, $r['unit'] ?? null);
      $reorder = ReportFormatter::quantity($r['reorder_level'] ?? 0, $r['unit'] ?? null);

      return $priority.': '.$r['name'].' — current '.$current.', reorder level '.$reorder.'.';
    })->values()->all();

    return [[
      'title' => 'Inventory Valuation',
      'type' => 'text',
      'items' => ['Total inventory value is not calculated because unit acquisition costs are not recorded for inventory items.'],
    ], [
      'title' => 'Recommended Purchases',
      'type' => 'text',
      'items' => $items,
    ]];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function mortalityCauseSection(Collection $rows): array
  {
    $causes = $rows->groupBy(fn ($row) => trim((string) ($row['cause'] ?? '')) ?: 'Unspecified')
      ->map(fn ($group) => $group->sum('death_count'))
      ->sortDesc()
      ->map(fn ($deaths, $cause) => $cause.': '.number_format((float) $deaths, 0).' bird(s).')
      ->values()
      ->all();

    return [[
      'title' => 'Mortality Causes Summary',
      'type' => 'text',
      'items' => $causes,
    ]];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function batchScorecardSections(Collection $rows, ?User $user = null): array
  {
    $includeFinancial = $user?->canViewConfidentialFinance() ?? true;

    return $rows->map(function ($row) use ($includeFinancial) {
      $metrics = [
        'Batch Information' => [
          'Batch code' => $row['batch_code'] ?? '—',
          'Breed' => $row['breed'] ?? '—',
          'House' => $row['house_name'] ?? '—',
          'Flockman' => $row['flockmen'] ?? '—',
          'Age' => number_format((float) ($row['age_days'] ?? 0), 0).' days',
        ],
        'Production' => [
          'Initial birds' => ReportFormatter::population($row['bird_count'] ?? 0),
          'Current birds' => ReportFormatter::population($row['current_population'] ?? 0),
          'Birds sold' => ReportFormatter::population($row['birds_sold'] ?? 0),
          'Harvest recovery' => ReportFormatter::population($row['harvest_recovery_count'] ?? 0),
          'Mortality' => ReportFormatter::population($row['mortality_count'] ?? 0),
        ],
        'Consumption' => [
          'Feed' => ReportFormatter::quantity($row['feed_consumed'] ?? 0),
          'Medicine' => ReportFormatter::quantity($row['medicine_usage'] ?? 0),
          'Recorded feed units per bird' => ReportFormatter::quantity($row['feed_per_bird'] ?? 0),
        ],
        'Performance Metrics' => [
          'Mortality rate' => ReportFormatter::percent($row['mortality_rate_percent'] ?? 0),
          'Average weight' => ReportFormatter::weight($row['avg_weight_kg'] ?? 0),
          'Performance badge' => $row['performance_badge'] ?? 'Average',
        ],
      ];

      if ($includeFinancial) {
        $metrics['Financial'] = [
          'Vitarich revenue' => ReportFormatter::money($row['vitarich_revenue'] ?? 0),
          'Manure revenue' => ReportFormatter::money($row['manure_revenue'] ?? 0),
          'Expenses' => ReportFormatter::money($row['expenses'] ?? 0),
          'Net profit' => ReportFormatter::money($row['net_profit'] ?? 0),
        ];
      }

      return [
        'title' => 'Batch Scorecard — '.($row['batch_code'] ?? 'Batch'),
        'type' => 'scorecard',
        'metrics' => $metrics,
        'status' => $row['performance_badge'] ?? 'Average',
      ];
    })->values()->all();
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function vitarichOperationsSection(Collection $rows): array
  {
    return [[
      'title' => 'Vitarich Operations Summary',
      'type' => 'text',
      'items' => [
        'Birds supplied by Vitarich: '.ReportFormatter::population($rows->sum('birds_supplied')).'.',
        'Birds sold back to Vitarich: '.ReportFormatter::population($rows->sum('birds_sold')).'.',
        'Total kilograms sold: '.ReportFormatter::weight($rows->sum('kilograms_sold')).'.',
        'Revenue received: '.ReportFormatter::money($rows->sum('amount')).'.',
      ],
    ]];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function manureRevenueSection(Collection $rows): array
  {
    return [[
      'title' => 'Manure Sales Summary',
      'type' => 'text',
      'items' => [
        'This income stream is tracked separately from Vitarich poultry operations.',
        'Total manure sold: '.ReportFormatter::weight($rows->sum('quantity')).'.',
        'Total manure income: '.ReportFormatter::money($rows->sum('amount')).'.',
        'Top buyer: '.($rows->groupBy(fn ($row) => $row['buyer_name'] ?: 'Unspecified buyer')->sortByDesc(fn ($group) => $group->sum('amount'))->keys()->first() ?? '—').'.',
      ],
    ]];
  }

  /**
   * @param  array<string, mixed>  $summary
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function financialSections(array $summary, Collection $rows): array
  {
    return [
      [
        'title' => 'Revenue Sources',
        'type' => 'text',
        'items' => [
          'Vitarich harvest revenue: '.ReportFormatter::money($summary['vitarich_revenue'] ?? 0).'.',
          'Chicken manure revenue: '.ReportFormatter::money($summary['manure_revenue'] ?? 0).'.',
        ],
      ],
      [
        'title' => 'Expenses & Profitability',
        'type' => 'text',
        'items' => [
          'Operational expenses: '.ReportFormatter::money($summary['operational_expenses'] ?? 0).'.',
          'Net profit: '.ReportFormatter::money($summary['estimated_net_profit'] ?? 0).'.',
          'Operational estimates only. This report does not replace accounting software.',
        ],
      ],
    ];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function expiryActionSection(Collection $rows): array
  {
    $items = $rows->sortBy('days_remaining')->map(function ($r) {
      $days = $r['days_remaining'] ?? null;
      $flag = $days !== null && $days <= 7 ? 'Use or discard immediately' : 'Prioritize usage';

      return $r['name'].' — expires in '.$days.' day(s). '.$flag.'.';
    })->values()->all();

    return [[
      'title' => 'Expiry Action List',
      'type' => 'text',
      'items' => $items,
    ]];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function environmentalRiskSection(Collection $rows): array
  {
    $tempThreshold = FarmSetting::tempMax();
    $humidityThreshold = FarmSetting::humidityMax();

    $byHouse = $rows->groupBy('house_name')->map(function ($group, $house) use ($tempThreshold, $humidityThreshold) {
      $avgTemp = round((float) $group->pluck('temperature')->filter()->avg(), 1);
      $avgHum = round((float) $group->pluck('humidity')->filter()->avg(), 1);
      $flags = [];

      if ($avgTemp > $tempThreshold) {
        $flags[] = 'temperature above '.$tempThreshold.'°C';
      }

      if ($avgHum > $humidityThreshold) {
        $flags[] = 'humidity above '.$humidityThreshold.'%';
      }

      $risk = $flags === [] ? 'Normal' : 'Warning — '.implode(' and ', $flags);

      return ($house ?: 'Unassigned house').': avg '.$avgTemp.'°C / '.$avgHum.'% — '.$risk.'.';
    })->values()->all();

    return [[
      'title' => 'Environmental Risk Assessment',
      'type' => 'text',
      'items' => $byHouse ?: ['No environmental readings available for risk assessment.'],
    ]];
  }

  /**
   * @param  array<string, mixed>  $summary
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function biosecuritySection(array $summary, Collection $rows): array
  {
    $withQr = $rows->filter(fn ($r) => ! empty($r['qr_code']))->count();
    $active = $rows->whereNull('time_out')->count();
    $items = [
      'Total QR-verified check-ins: '.$withQr.' of '.$rows->count().' visitor entries.',
      'Currently active visits (no recorded time out): '.$active.'.',
      'Completed visits: '.($rows->count() - $active).'.',
    ];

    return [[
      'title' => 'Biosecurity Summary',
      'type' => 'text',
      'items' => $items,
    ]];
  }

  /**
   * @param  array<string, mixed>  $summary
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function insightsFor(string $type, array $summary, Collection $rows, ?User $user = null): array
  {
    if ($rows->isEmpty()) {
      return ['No records were found for the selected filters. Adjust the report period or batch filter and regenerate.'];
    }

    return match ($type) {
      'inventory' => $this->inventoryInsights($summary, $rows),
      'low-stock' => $this->lowStockInsights($rows),
      'expiring-inventory' => $this->expiringInsights($rows),
      'stock-movement' => $this->stockMovementInsights($rows),
      'mortality' => $this->mortalityInsights($summary, $rows),
      'feed' => $this->feedInsights($summary, $rows),
      'medicine' => $this->medicineInsights($rows),
      'weight' => $this->weightInsights($summary, $rows),
      'environmental' => $this->environmentalInsights($rows),
      'visitors' => $this->visitorInsights($summary, $rows),
      'batch-performance', 'comparative' => $this->batchPerformanceInsights($rows),
      'vitarich-revenue' => $this->revenueInsights($rows, 'Vitarich harvest'),
      'manure-revenue' => $this->revenueInsights($rows, 'manure sales'),
      'expenses' => $this->expenseInsights($summary, $rows),
      'profit-summary', 'financial' => $this->financialInsights($summary),
      default => [],
    };
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function inventoryInsights(array $summary, Collection $rows): array
  {
    $insights = [];
    $critical = (int) ($summary['critical_items'] ?? $rows->where('is_critical', true)->count());
    $low = (int) ($summary['low_stock_items'] ?? $rows->where('is_low_stock', true)->count());

    if ($critical > 0) {
      $names = $rows->where('is_critical', true)->pluck('name')->take(3)->implode(', ');
      $insights[] = "{$critical} item(s) are at critical stock levels, including {$names}.";
    }

    if ($low > 0) {
      $insights[] = "{$low} inventory item(s) are below reorder level and may require replenishment.";
    }

    $topCategory = $rows->groupBy('category')->sortByDesc(fn ($group) => $group->count())->keys()->first();
    if ($topCategory) {
      $insights[] = 'The largest inventory category is '.Str::headline((string) $topCategory).'.';
    }

    return $insights ?: ['Inventory levels are within monitored thresholds across all categories.'];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function lowStockInsights(Collection $rows): array
  {
    $critical = $rows->where('is_critical', true);
    if ($critical->isNotEmpty()) {
      return [
        $critical->count().' item(s) require immediate attention due to critical stock levels.',
        'Highest priority items: '.$critical->pluck('name')->take(3)->implode(', ').'.',
      ];
    }

    return [
      $rows->count().' item(s) are currently below reorder level.',
      'Review purchase orders for: '.$rows->pluck('name')->take(3)->implode(', ').'.',
    ];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function expiringInsights(Collection $rows): array
  {
    $soonest = $rows->sortBy('days_remaining')->first();
    $insights = [$rows->count().' inventory item(s) will expire within the selected window.'];

    if ($soonest) {
      $insights[] = 'Earliest expiry: '.$soonest['name'].' ('.$soonest['days_remaining'].' days remaining).';
    }

    return $insights;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function stockMovementInsights(Collection $rows): array
  {
    $topItem = $rows->groupBy('item')->sortByDesc(fn ($group) => $group->count())->keys()->first();
    $insights = ['Recorded '.$rows->count().' stock movement transaction(s) for the selected period.'];

    if ($topItem) {
      $insights[] = 'Most active item: '.$topItem.'.';
    }

    return $insights;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function mortalityInsights(array $summary, Collection $rows): array
  {
    $threshold = FarmSetting::mortalityThreshold();
    $totalDeaths = (int) ($summary['total_deaths'] ?? $rows->sum('death_count'));
    $insights = [];

    $maxDay = $rows->sortByDesc('death_count')->first();
    if ($maxDay && ($maxDay['death_count'] ?? 0) > 0) {
      $insights[] = 'Highest single-day mortality: '.$maxDay['death_count'].' birds on '.ReportFormatter::date($maxDay['record_date'] ?? null).' ('.$maxDay['batch_code'].').';
    }

    $byBatch = $rows->groupBy('batch_code')->map(fn ($group) => $group->sum('death_count'))->sortDesc();
    if ($byBatch->isNotEmpty()) {
      $topBatch = $byBatch->keys()->first();
      $insights[] = 'Batch '.$topBatch.' recorded the highest mortality in this period ('.number_format((float) $byBatch->first(), 0).' birds).';
    }

    $maxDaily = (int) $rows->max('death_count');
    if ($maxDaily < $threshold) {
      $insights[] = 'Daily mortality remained below the farm alert threshold of '.$threshold.' birds.';
    } else {
      $insights[] = 'One or more days exceeded the farm mortality alert threshold of '.$threshold.' birds.';
    }

    if (($summary['total_photos'] ?? 0) > 0) {
      $insights[] = number_format((float) $summary['total_photos'], 0).' mortality photo(s) were attached for traceability.';
    }

    $byMonth = $rows->groupBy(fn ($row) => Carbon::parse($row['record_date'])->format('Y-m'))
      ->map(fn ($group) => $group->sum('death_count'))
      ->sortKeys();
    if ($byMonth->count() >= 2) {
      $previous = (float) $byMonth->values()->slice(-2, 1)->first();
      $current = (float) $byMonth->values()->last();
      if ($previous > 0) {
        $change = round((($current - $previous) / $previous) * 100, 1);
        $insights[] = 'Mortality '.($change >= 0 ? 'increased' : 'decreased').' by '.abs($change).'% compared with the previous recorded month.';
      }
    }

    return $insights ?: ['Total mortality for the period: '.number_format($totalDeaths, 0).' birds.'];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function feedInsights(array $summary, Collection $rows): array
  {
    $byBatch = $rows->groupBy('batch_code')->map(fn ($group) => $group->sum('quantity'))->sortDesc();
    $insights = [];

    if ($byBatch->isNotEmpty()) {
      $top = $byBatch->keys()->first();
      $insights[] = 'Batch '.$top.' consumed the highest amount of feed ('.ReportFormatter::quantity($byBatch->first()).').';
    }

    $byMonth = $rows->groupBy(fn ($row) => Carbon::parse($row['record_date'])->format('Y-m'))
      ->map(fn ($group) => $group->sum('quantity'))
      ->sortKeys();

    if ($byMonth->count() >= 2) {
      $values = $byMonth->values();
      $first = (float) $values->first();
      $last = (float) $values->last();
      if ($first > 0) {
        $change = round((($last - $first) / $first) * 100, 1);
        $direction = $change >= 0 ? 'increased' : 'decreased';
        $insights[] = 'Average monthly feed usage '.$direction.' by '.abs($change).'%.';
      }
    }

    $avgPerBatch = $byBatch->isNotEmpty() ? round($byBatch->avg(), 2) : 0;
    if ($avgPerBatch > 0) {
      $insights[] = 'Average feed consumption per batch: '.ReportFormatter::quantity($avgPerBatch).'.';
    }

    return $insights ?: ['Total feed recorded: '.ReportFormatter::quantity($summary['total_quantity'] ?? 0).'.'];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function medicineInsights(Collection $rows): array
  {
    $byItem = $rows->groupBy('item_name')->map(fn ($group) => $group->sum('quantity'))->sortDesc();
    $insights = [];

    if ($byItem->isNotEmpty()) {
      $top = $byItem->keys()->first();
      $insights[] = 'Most frequently used medicine: '.$top.' ('.ReportFormatter::quantity($byItem->first()).').';
    }

    $byBatch = $rows->groupBy('batch_code')->map(fn ($group) => $group->sum('quantity'))->sortDesc();
    if ($byBatch->isNotEmpty()) {
      $insights[] = 'Highest medicine usage batch: '.$byBatch->keys()->first().'.';
    }

    $byMonth = $rows->groupBy(fn ($row) => Carbon::parse($row['record_date'])->format('Y-m'))
      ->map(fn ($group) => $group->sum('quantity'))
      ->sortKeys();
    if ($byMonth->count() >= 2) {
      $previous = (float) $byMonth->values()->slice(-2, 1)->first();
      $current = (float) $byMonth->values()->last();
      $change = $previous > 0 ? abs((($current - $previous) / $previous) * 100) : 0;
      $insights[] = $change <= 10
        ? 'Medicine usage remained stable compared with the previous recorded month.'
        : 'Medicine usage changed by '.number_format($change, 1).'% compared with the previous recorded month.';
    }

    return $insights ?: ['Recorded '.$rows->count().' medicine administration entries.'];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function weightInsights(array $summary, Collection $rows): array
  {
    $insights = [];
    $avg = (float) ($summary['avg_weight_kg'] ?? $rows->avg('avg_weight_kg'));
    $max = $rows->sortByDesc('avg_weight_kg')->first();
    $min = $rows->sortBy('avg_weight_kg')->first();

    if ($max) {
      $insights[] = 'Heaviest recorded average: '.$max['batch_code'].' at '.ReportFormatter::weight($max['avg_weight_kg']).'.';
    }

    if ($min && $max && $min['batch_code'] !== $max['batch_code']) {
      $insights[] = 'Lowest recorded average: '.$min['batch_code'].' at '.ReportFormatter::weight($min['avg_weight_kg']).'.';
    }

    $byBatch = $rows->groupBy('batch_code')->map(function ($group) {
      $sorted = $group->sortBy('record_date')->values();

      if ($sorted->count() < 2) {
        return 0;
      }

      return (float) $sorted->last()['avg_weight_kg'] - (float) $sorted->first()['avg_weight_kg'];
    })->sortDesc();

    if ($byBatch->isNotEmpty() && $byBatch->first() > 0) {
      $insights[] = 'Fastest growing batch: '.$byBatch->keys()->first().' with '.ReportFormatter::weight($byBatch->first()).' gain over the period.';
    }

    if ($avg >= 1.8) {
      $insights[] = 'Average weight of '.ReportFormatter::weight($avg).' is approaching typical harvest targets.';
    }

    return $insights ?: ['Average batch weight: '.ReportFormatter::weight($avg).'.'];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function environmentalInsights(Collection $rows): array
  {
    $temps = $rows->pluck('temperature')->filter();
    $humidity = $rows->pluck('humidity')->filter();
    $insights = [];

    if ($temps->isNotEmpty()) {
      $insights[] = 'Temperature ranged from '.number_format((float) $temps->min(), 1).'°C to '.number_format((float) $temps->max(), 1).'°C.';
    }

    if ($humidity->isNotEmpty()) {
      $insights[] = 'Humidity ranged from '.number_format((float) $humidity->min(), 1).'% to '.number_format((float) $humidity->max(), 1).'%.';
    }

    $risky = $rows->filter(fn ($row) => ! empty($row['environmental_conditions']) && $row['environmental_conditions'] !== 'normal');
    if ($risky->isNotEmpty()) {
      $insights[] = $risky->count().' observation(s) flagged non-normal environmental conditions.';
    }

    return $insights ?: ['Recorded '.$rows->count().' environmental observation(s) for the selected period.'];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function visitorInsights(array $summary, Collection $rows): array
  {
    $insights = [
      'Total visitor entries: '.number_format((float) ($summary['visitor_count'] ?? $rows->count()), 0).'.',
    ];

    if (($summary['still_checked_in'] ?? 0) > 0) {
      $insights[] = (int) $summary['still_checked_in'].' visitor(s) remain checked in without a recorded time out.';
    }

    $byPurpose = $rows->groupBy('purpose')->sortByDesc(fn ($group) => $group->count());
    if ($byPurpose->isNotEmpty()) {
      $insights[] = 'Most common visit purpose: '.$byPurpose->keys()->first().'.';
    }

    return $insights;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function batchPerformanceInsights(Collection $rows): array
  {
    $insights = [];
    $highestMortality = $rows->sortByDesc('mortality_rate_percent')->first();
    $highestFeed = $rows->sortByDesc('feed_consumed')->first();
    $heaviest = $rows->sortByDesc('avg_weight_kg')->first();

    if ($highestMortality) {
      $insights[] = 'Highest mortality rate: '.$highestMortality['batch_code'].' at '.ReportFormatter::percent($highestMortality['mortality_rate_percent']).'.';
    }

    if ($highestFeed) {
      $insights[] = 'Highest feed consumption: '.$highestFeed['batch_code'].' ('.ReportFormatter::quantity($highestFeed['feed_consumed']).').';
    }

    if ($heaviest && $heaviest['avg_weight_kg']) {
      $insights[] = 'Best average weight: '.$heaviest['batch_code'].' at '.ReportFormatter::weight($heaviest['avg_weight_kg']).'.';
    }

    return $insights ?: ['Compared '.$rows->count().' batch performance record(s).'];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function revenueInsights(Collection $rows, string $label): array
  {
    $total = (float) $rows->sum('amount');
    $insights = ['Total '.$label.' revenue: '.ReportFormatter::money($total).'.'];

    $topBatch = $rows->groupBy('batch_code')->map(fn ($group) => $group->sum('amount'))->sortDesc();
    if ($topBatch->isNotEmpty() && $topBatch->keys()->first()) {
      $insights[] = 'Top contributing batch: '.$topBatch->keys()->first().' ('.ReportFormatter::money($topBatch->first()).').';
    }

    return $insights;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, string>
   */
  private function expenseInsights(array $summary, Collection $rows): array
  {
    $byCategory = $rows->groupBy('category')->map(fn ($group) => $group->sum('amount'))->sortDesc();
    $total = (float) ($summary['total_expenses'] ?? $rows->sum('amount'));
    $insights = ['Total operational expenses: '.ReportFormatter::money($total).'.'];

    if ($byCategory->isNotEmpty()) {
      $top = $byCategory->keys()->first();
      $share = $total > 0 ? round(($byCategory->first() / $total) * 100, 1) : 0;
      $insights[] = 'Largest expense category: '.$top.' ('.ReportFormatter::percent($share).').';
    }

    return $insights;
  }

  /**
   * @param  array<string, mixed>  $summary
   * @return array<int, string>
   */
  private function financialInsights(array $summary): array
  {
    $revenue = (float) ($summary['total_revenue'] ?? 0);
    $expenses = (float) ($summary['operational_expenses'] ?? 0);
    $profit = (float) ($summary['estimated_net_profit'] ?? 0);
    $manure = (float) ($summary['manure_revenue'] ?? 0);
    $insights = [];

    if ($revenue > 0) {
      $expenseShare = round(($expenses / $revenue) * 100, 1);
      $insights[] = 'Operational expenses account for '.ReportFormatter::percent($expenseShare).' of total revenue.';
      $insights[] = 'Manure sales contributed '.ReportFormatter::percent(round(($manure / $revenue) * 100, 1)).' of farm income.';
    }

    $insights[] = $profit >= 0
      ? 'Estimated net profit for the period is '.ReportFormatter::money($profit).'.'
      : 'Estimated net loss for the period is '.ReportFormatter::money(abs($profit)).'.';

    return $insights;
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<string, array{value: float|int, type: string}>
   */
  private function tableTotalsFor(string $type, Collection $rows): array
  {
    if ($rows->isEmpty()) {
      return [];
    }

    return match ($type) {
      'inventory', 'low-stock' => [
        'current_stock' => ['value' => (float) $rows->sum('current_stock'), 'type' => 'quantity'],
      ],
      'mortality' => [
        'death_count' => ['value' => (int) $rows->sum('death_count'), 'type' => 'population'],
        'photo_count' => ['value' => (int) $rows->sum('photo_count'), 'type' => 'integer'],
      ],
      'feed', 'medicine' => [
        'quantity' => ['value' => (float) $rows->sum('quantity'), 'type' => 'quantity'],
      ],
      'weight' => [
        'estimated_total_kg' => ['value' => (float) $rows->sum('estimated_total_kg'), 'type' => 'weight'],
        'projected_revenue' => ['value' => (float) $rows->sum('projected_revenue'), 'type' => 'money'],
      ],
      'vitarich-revenue', 'manure-revenue' => [
        'quantity' => ['value' => (float) $rows->sum('quantity'), 'type' => 'quantity'],
        'amount' => ['value' => (float) $rows->sum('amount'), 'type' => 'money'],
      ],
      'expenses' => [
        'amount' => ['value' => (float) $rows->sum('amount'), 'type' => 'money'],
      ],
      default => [],
    };
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function photoEvidenceFor(string $type, Collection $rows): array
  {
    if ($type !== 'mortality') {
      return [];
    }

    return $rows
      ->flatMap(fn ($row) => $row['photo_evidence'] ?? [])
      ->filter(function ($photo) {
        $path = $photo['path'] ?? null;

        return $path && Storage::disk('public')->exists($path);
      })
      ->map(function ($photo) {
        $path = $photo['path'];

        return array_merge($photo, [
          'file_path' => Storage::disk('public')->path($path),
          'url' => Storage::disk('public')->url($path),
        ]);
      })
      ->values()
      ->all();
  }

  /**
   * @param  array<string, mixed>  $summary
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<int, array<string, mixed>>
   */
  private function chartsFor(string $type, array $summary, Collection $rows, ?User $user = null): array
  {
    if ($rows->isEmpty()) {
      return [];
    }

    return match ($type) {
      'inventory', 'low-stock' => [
        $this->barChart('Stock levels (top items)', $rows->sortByDesc('current_stock')->take(8), 'name', 'current_stock', '#2e7d32'),
        $this->doughnutChart('Inventory by category', $rows->groupBy('category')->map->count()),
        $this->barChart('Stock utilization (%)', $rows->take(8)->mapWithKeys(fn ($r) => [
          $r['name'] => ($r['reorder_level'] ?? 0) > 0
            ? round(((float) $r['current_stock'] / (float) $r['reorder_level']) * 100, 1)
            : 100,
        ]), null, null, '#43a047'),
      ],
      'expiring-inventory' => [
        $this->barChart('Items expiring soon', $rows->sortBy('days_remaining')->take(8), 'name', 'days_remaining', '#f57c00', 'Days remaining'),
      ],
      'stock-movement' => [
        $this->barChart('Movements by item', $rows->groupBy('item')->map->count()->sortDesc()->take(8), null, null, '#2e7d32'),
      ],
      'mortality' => [
        $this->lineChart('Mortality trend', $rows->groupBy('record_date')->map(fn ($g) => $g->sum('death_count'))->sortKeys(), 'Daily deaths'),
        $this->barChart('Mortality by batch', $rows->groupBy('batch_code')->map(fn ($g) => $g->sum('death_count'))->sortDesc()->take(8), null, null, '#c62828'),
        $this->heatmapChart('Mortality heat map by house', $rows),
        $this->doughnutChart('Mortality causes', $rows->groupBy(fn ($r) => trim((string) ($r['cause'] ?? '')) ?: 'Unspecified')->map(fn ($g) => $g->sum('death_count'))->sortDesc()),
      ],
      'feed' => [
        $this->lineChart('Monthly feed consumption', $this->monthlyTotals($rows, 'record_date', 'quantity'), 'Feed quantity'),
        $this->barChart('Feed usage by batch', $rows->groupBy('batch_code')->map(fn ($g) => $g->sum('quantity'))->sortDesc()->take(8), null, null, '#2e7d32'),
      ],
      'medicine' => [
        $this->barChart('Medicine usage by item', $rows->groupBy('item_name')->map(fn ($g) => $g->sum('quantity'))->sortDesc()->take(8), null, null, '#1565c0'),
        $this->barChart('Medicine usage by batch', $rows->groupBy('batch_code')->map(fn ($g) => $g->sum('quantity'))->sortDesc()->take(8), null, null, '#42a5f5'),
      ],
      'weight' => [
        $this->lineChart('Weight progression', $rows->sortBy('record_date')->groupBy('record_date')->map(fn ($g) => round((float) $g->avg('avg_weight_kg'), 3)), 'Avg weight (kg)'),
        $this->barChart('Average weight by batch', $rows->groupBy('batch_code')->map(fn ($g) => round((float) $g->avg('avg_weight_kg'), 3))->sortDesc()->take(8), null, null, '#2e7d32'),
      ],
      'environmental' => [
        $this->lineChart('Temperature trend', $rows->sortBy('record_date')->groupBy('record_date')->map(fn ($g) => round((float) $g->avg('temperature'), 1)), 'Temperature (°C)', '#e65100'),
        $this->lineChart('Humidity trend', $rows->sortBy('record_date')->groupBy('record_date')->map(fn ($g) => round((float) $g->avg('humidity'), 1)), 'Humidity (%)', '#1565c0'),
      ],
      'visitors' => [
        $this->barChart('Daily visitor count', $rows->groupBy('visit_date')->map->count()->sortKeys(), null, null, '#2e7d32'),
        $this->doughnutChart('Visitors by purpose', $rows->groupBy('purpose')->map->count()),
      ],
      'batch-performance', 'comparative' => [
        $this->barChart('Mortality rate by batch (%)', $rows->sortByDesc('mortality_rate_percent')->take(8)->mapWithKeys(fn ($r) => [$r['batch_code'] => $r['mortality_rate_percent']]), null, null, '#c62828'),
        $this->barChart('Feed consumed by batch', $rows->sortByDesc('feed_consumed')->take(8)->mapWithKeys(fn ($r) => [$r['batch_code'] => $r['feed_consumed']]), null, null, '#2e7d32'),
      ],
      'vitarich-revenue', 'manure-revenue' => [
        $this->lineChart('Revenue trend', $this->monthlyTotals($rows, 'transaction_date', 'amount'), 'Revenue (₱)', '#2e7d32'),
        $this->barChart('Revenue by batch', $rows->groupBy('batch_code')->map(fn ($g) => $g->sum('amount'))->sortDesc()->take(8), null, null, '#2e7d32'),
      ],
      'expenses' => [
        $this->barChart('Expense breakdown', $rows->groupBy('category')->map(fn ($g) => $g->sum('amount'))->sortDesc(), null, null, '#e65100'),
      ],
      'profit-summary', 'financial' => [
        $this->doughnutChart('Revenue breakdown', collect([
          'Vitarich harvest' => (float) ($summary['vitarich_revenue'] ?? 0),
          'Manure sales' => (float) ($summary['manure_revenue'] ?? 0),
        ])->filter()),
        $this->barChart('Financial summary', collect([
          'Revenue' => (float) ($summary['total_revenue'] ?? 0),
          'Expenses' => (float) ($summary['operational_expenses'] ?? 0),
          'Net profit' => max(0, (float) ($summary['estimated_net_profit'] ?? 0)),
        ]), null, null, '#2e7d32'),
        $this->lineChart(
          'Monthly profit trend',
          collect($summary['monthly_trends'] ?? [])->mapWithKeys(fn ($row) => [$row['label'] => $row['profit']]),
          'Net profit (₱)',
          '#2e7d32'
        ),
        $this->barChart(
          'Expense distribution',
          $rows->filter(fn ($row) => ! in_array(strtolower((string) ($row['category'] ?? '')), [
            'total revenue', 'vitarich harvest revenue', 'chicken manure revenue', 'estimated net profit',
          ], true))->mapWithKeys(fn ($row) => [$row['category'] => $row['amount']]),
          null,
          null,
          '#e65100'
        ),
      ],
      default => [],
    };
  }

  /**
   * @param  Collection<int, array<string, mixed>>|Collection<string, float|int>  $data
   * @return array<string, mixed>
   */
  private function barChart(string $title, Collection $data, ?string $labelKey = null, ?string $valueKey = null, string $color = '#2e7d32', ?string $valueLabel = null): array
  {
    if ($labelKey && $valueKey) {
      $labels = $data->pluck($labelKey)->map(fn ($v) => Str::limit((string) $v, 18))->values()->all();
      $values = $data->pluck($valueKey)->map(fn ($v) => (float) $v)->values()->all();
    } else {
      $labels = $data->keys()->map(fn ($v) => Str::limit((string) $v, 18))->values()->all();
      $values = $data->values()->map(fn ($v) => (float) $v)->values()->all();
    }

    return [
      'type' => 'bar',
      'title' => $title,
      'labels' => $labels,
      'values' => $values,
      'color' => $color,
      'value_label' => $valueLabel,
    ];
  }

  /**
   * @param  Collection<string, float|int>  $data
   * @return array<string, mixed>
   */
  private function lineChart(string $title, Collection $data, string $seriesLabel, string $color = '#2e7d32'): array
  {
    return [
      'type' => 'line',
      'title' => $title,
      'labels' => $data->keys()->map(fn ($d) => ReportFormatter::date($d))->values()->all(),
      'values' => $data->values()->map(fn ($v) => (float) $v)->values()->all(),
      'color' => $color,
      'series_label' => $seriesLabel,
    ];
  }

  /**
   * @param  Collection<string, float|int>  $segments
   * @return array<string, mixed>
   */
  private function doughnutChart(string $title, Collection $segments): array
  {
    $palette = ['#2e7d32', '#66bb6a', '#ffa726', '#42a5f5', '#ab47bc', '#8d6e63'];

    return [
      'type' => 'doughnut',
      'title' => $title,
      'segments' => $segments->map(fn ($value, $label) => [
        'label' => Str::limit((string) $label, 20),
        'value' => (float) $value,
      ])->values()->all(),
      'colors' => $palette,
    ];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return array<string, mixed>
   */
  private function heatmapChart(string $title, Collection $rows): array
  {
    $dates = $rows->pluck('record_date')->filter()->unique()->sort()->take(7)->values();
    $houses = $rows->pluck('house_name')->filter()->unique()->sort()->take(6)->values();
    $max = max(1, (int) $rows->max('death_count'));
    $cells = [];

    foreach ($houses as $house) {
      foreach ($dates as $date) {
        $value = (int) $rows
          ->where('house_name', $house)
          ->where('record_date', $date)
          ->sum('death_count');
        $cells[] = [
          'house' => $house,
          'date' => $date,
          'value' => $value,
          'intensity' => round($value / $max, 2),
        ];
      }
    }

    return [
      'type' => 'heatmap',
      'title' => $title,
      'dates' => $dates->all(),
      'houses' => $houses->all(),
      'cells' => $cells,
    ];
  }

  /**
   * @param  Collection<int, array<string, mixed>>  $rows
   * @return Collection<string, float>
   */
  private function monthlyTotals(Collection $rows, string $dateKey, string $valueKey): Collection
  {
    return $rows
      ->groupBy(fn ($row) => Carbon::parse($row[$dateKey])->format('Y-m'))
      ->map(fn ($group) => round((float) $group->sum($valueKey), 2))
      ->sortKeys();
  }
}
