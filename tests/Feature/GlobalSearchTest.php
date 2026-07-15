<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\InventoryItem;
use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GlobalSearchTest extends TestCase
{
    use RefreshDatabase;

    private function assignedFlockman(PoultryBatch $batch): User
    {
        $flockman = User::factory()->flockman()->create();
        $batch->poultryHouse->flockmen()->syncWithoutDetaching([$flockman->id]);
        $batch->flockmen()->syncWithoutDetaching([$flockman->id]);

        return $flockman;
    }

    public function test_unauthenticated_users_receive_401(): void
    {
        $this->getJson('/api/search?q=house')->assertUnauthorized();
    }

    public function test_deactivated_users_are_blocked(): void
    {
        $user = User::factory()->manager()->inactive()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/search?q=house')
            ->assertForbidden();
    }

    public function test_query_shorter_than_two_characters_receives_422(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=a')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');
    }

    public function test_query_longer_than_100_characters_receives_422(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q='.str_repeat('x', 101))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');
    }

    public function test_manager_finds_authorized_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $batch = PoultryBatch::factory()->create(['batch_code' => 'PB-000021']);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=PB-000021')
            ->assertOk();

        $response->assertJsonPath('total', fn ($total) => $total >= 1);
        $batchGroup = collect($response->json('groups'))->firstWhere('type', 'poultry_batch');
        $this->assertNotNull($batchGroup);
        $this->assertSame($batch->id, $batchGroup['results'][0]['id']);
        $this->assertSame('PB-000021', $batchGroup['results'][0]['title']);
    }

    public function test_secretary_finds_authorized_visitor(): void
    {
        $secretary = User::factory()->secretary()->create();
        $visitor = Visitor::factory()->create(['visitor_name' => 'Ana Dela Cruz']);

        $response = $this->actingAs($secretary, 'sanctum')
            ->getJson('/api/search?q=Ana%20Dela')
            ->assertOk();

        $group = collect($response->json('groups'))->firstWhere('type', 'visitor');
        $this->assertNotNull($group);
        $this->assertSame($visitor->id, $group['results'][0]['id']);
    }

    public function test_flockman_finds_assigned_batch(): void
    {
        $batch = PoultryBatch::factory()->create(['batch_code' => 'PB-ASSIGNED']);
        $flockman = $this->assignedFlockman($batch);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/search?q=PB-ASSIGNED')
            ->assertOk();

        $group = collect($response->json('groups'))->firstWhere('type', 'poultry_batch');
        $this->assertNotNull($group);
        $this->assertSame($batch->id, $group['results'][0]['id']);
    }

    public function test_flockman_cannot_find_unassigned_batch(): void
    {
        $assigned = PoultryBatch::factory()->create(['batch_code' => 'PB-MINE']);
        $other = PoultryBatch::factory()->create(['batch_code' => 'PB-OTHER']);
        $flockman = $this->assignedFlockman($assigned);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/search?q=PB-OTHER')
            ->assertOk();

        $group = collect($response->json('groups'))->firstWhere('type', 'poultry_batch');
        $this->assertNull($group);
        $this->assertFalse(
            collect($response->json('groups'))
                ->flatMap(fn ($g) => $g['results'])
                ->contains(fn ($r) => ($r['id'] ?? null) === $other->id)
        );
    }

    public function test_flockman_cannot_find_users(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        User::factory()->manager()->create(['name' => 'Elena Vargas']);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/search?q=Elena')
            ->assertOk();

        $this->assertNull(collect($response->json('groups'))->firstWhere('type', 'user'));
    }

    public function test_flockman_cannot_find_visitors(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        Visitor::factory()->create(['visitor_name' => 'Secret Visitor']);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/search?q=Secret%20Visitor')
            ->assertOk();

        $this->assertNull(collect($response->json('groups'))->firstWhere('type', 'visitor'));
    }

    public function test_manager_can_find_inventory_item(): void
    {
        $manager = User::factory()->manager()->create();
        $item = InventoryItem::factory()->feed()->create(['name' => 'Starter Feed']);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=Starter')
            ->assertOk();

        $group = collect($response->json('groups'))->firstWhere('type', 'inventory_item');
        $this->assertNotNull($group);
        $this->assertSame($item->id, $group['results'][0]['id']);
    }

    public function test_search_matches_exact_batch_code(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryBatch::factory()->create(['batch_code' => 'PB-EXACT-99']);
        PoultryBatch::factory()->create(['batch_code' => 'PB-EXACT-990']);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=PB-EXACT-99&type=poultry_batch')
            ->assertOk();

        $results = $response->json('groups.0.results');
        $this->assertSame('PB-EXACT-99', $results[0]['title']);
    }

    public function test_search_supports_partial_house_names(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['name' => 'House 2']);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=House')
            ->assertOk();

        $group = collect($response->json('groups'))->firstWhere('type', 'poultry_house');
        $this->assertNotNull($group);
        $this->assertTrue(collect($group['results'])->contains(fn ($r) => $r['id'] === $house->id));
    }

    public function test_results_do_not_contain_password_or_token_fields(): void
    {
        $manager = User::factory()->manager()->create(['name' => 'Searchable Manager']);
        User::factory()->flockman()->create(['name' => 'Searchable Flockman']);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=Searchable&type=user')
            ->assertOk();

        $json = json_encode($response->json());
        $this->assertStringNotContainsString('password', $json);
        $this->assertStringNotContainsString('remember_token', $json);
        $this->assertStringNotContainsString('plainTextToken', $json);
    }

    public function test_result_type_filter_works(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryHouse::factory()->create(['name' => 'Alpha House']);
        PoultryBatch::factory()->create(['batch_code' => 'ALPHA-BATCH', 'breed' => 'Alpha Breed']);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=Alpha&type=poultry_house')
            ->assertOk();

        $types = collect($response->json('groups'))->pluck('type')->all();
        $this->assertSame(['poultry_house'], $types);
    }

    public function test_per_type_result_limit_is_enforced(): void
    {
        $manager = User::factory()->manager()->create();
        foreach (range(1, 6) as $i) {
            PoultryHouse::factory()->create(['name' => "Limit House {$i}"]);
        }

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=Limit%20House&type=poultry_house&limit=3')
            ->assertOk();

        $this->assertCount(3, $response->json('groups.0.results'));
        $this->assertSame(3, $response->json('groups.0.count'));
    }

    public function test_empty_result_returns_valid_empty_response(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=zzznomatch999')
            ->assertOk()
            ->assertJson([
                'query' => 'zzznomatch999',
                'total' => 0,
                'groups' => [],
                'message' => 'No matching system records found.',
            ]);
    }

    public function test_archived_houses_are_excluded_by_default(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryHouse::factory()->create([
            'name' => 'Archived Omega',
            'archived_at' => now(),
        ]);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=Archived%20Omega&type=poultry_house')
            ->assertOk();

        $this->assertSame([], $response->json('groups'));
    }

    public function test_search_does_not_bypass_flockman_house_scope(): void
    {
        $assignedHouse = PoultryHouse::factory()->create(['name' => 'Assigned Search House']);
        $otherHouse = PoultryHouse::factory()->create(['name' => 'Other Search House']);
        $batch = PoultryBatch::factory()->create(['poultry_house_id' => $assignedHouse->id]);
        $flockman = $this->assignedFlockman($batch);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/search?q=Search%20House&type=poultry_house')
            ->assertOk();

        $ids = collect($response->json('groups.0.results') ?? [])->pluck('id')->all();
        $this->assertContains($assignedHouse->id, $ids);
        $this->assertNotContains($otherHouse->id, $ids);
    }

    public function test_response_structure_is_stable(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryHouse::factory()->create(['name' => 'Structure House']);

        $response = $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=Structure&type=poultry_house')
            ->assertOk()
            ->assertJsonStructure([
                'query',
                'total',
                'message',
                'groups' => [
                    [
                        'type',
                        'label',
                        'count',
                        'results' => [
                            [
                                'type',
                                'id',
                                'title',
                                'subtitle',
                                'status',
                                'status_label',
                                'icon',
                                'destination' => ['name', 'id'],
                                'metadata',
                            ],
                        ],
                    ],
                ],
            ]);

        $result = $response->json('groups.0.results.0');
        $this->assertArrayNotHasKey('password', $result);
        $this->assertArrayNotHasKey('qr_code', $result);
    }

    public function test_flockman_finds_own_notifications(): void
    {
        $batch = PoultryBatch::factory()->create();
        $flockman = $this->assignedFlockman($batch);
        AppNotification::factory()->create([
            'user_id' => $flockman->id,
            'title' => 'Mortality alert for review',
            'message' => 'Check House 1 mortality.',
        ]);

        $response = $this->actingAs($flockman, 'sanctum')
            ->getJson('/api/search?q=Mortality%20alert')
            ->assertOk();

        $group = collect($response->json('groups'))->firstWhere('type', 'notification');
        $this->assertNotNull($group);
    }

    public function test_invalid_type_receives_422(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/search?q=house&type=not_a_real_type')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('type');
    }
}
