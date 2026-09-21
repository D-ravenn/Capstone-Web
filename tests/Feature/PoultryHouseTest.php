<?php

namespace Tests\Feature;

use App\Models\PoultryBatch;
use App\Models\PoultryHouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoultryHouseTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_roles_can_list_houses(): void
    {
        PoultryHouse::factory()->count(2)->create();

        foreach (['manager', 'secretary', 'flockman'] as $role) {
            $user = User::factory()->{$role}()->create();

            $this->actingAs($user, 'sanctum')
                ->getJson('/api/poultry-houses')
                ->assertOk()
                ->assertJsonCount(2, 'data');
        }
    }

    public function test_archived_houses_are_hidden_by_default(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryHouse::factory()->create(['name' => 'Visible House']);
        PoultryHouse::factory()->archived()->create(['name' => 'Old House']);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/poultry-houses')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Visible House')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'name', 'capacity', 'image_url', 'status', 'display_status'],
                ],
                'house_summary' => ['total', 'occupied', 'empty', 'maintenance'],
            ]);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/poultry-houses?archived=only')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Old House')
            ->assertJsonMissingPath('house_summary');

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/poultry-houses?archived=include')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_api_supports_web_parity_view_filters(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryHouse::factory()->create(['name' => 'Empty House', 'status' => 'active']);
        PoultryHouse::factory()->create(['name' => 'Service House', 'status' => 'maintenance']);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/poultry-houses?view=maintenance')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Service House')
            ->assertJsonPath('data.0.display_status', 'maintenance');

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/poultry-houses?view=empty')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Empty House')
            ->assertJsonPath('data.0.display_status', 'empty');
    }

    public function test_manager_and_secretary_can_create_house(): void
    {
        foreach (['manager', 'secretary'] as $index => $role) {
            $user = User::factory()->{$role}()->create();

            $this->actingAs($user, 'sanctum')->postJson('/api/poultry-houses', [
                'name' => "New House {$index}",
                'capacity' => 40000,
                'description' => 'Broiler house',
            ])->assertCreated()
                ->assertJsonPath('house.name', "New House {$index}")
                ->assertJsonPath('house.status', 'active');
        }
    }

    public function test_flockman_cannot_create_house(): void
    {
        $flockman = User::factory()->flockman()->create();

        $this->actingAs($flockman, 'sanctum')->postJson('/api/poultry-houses', [
            'name' => 'Illegal House',
            'capacity' => 1000,
        ])->assertForbidden();
    }

    public function test_house_creation_is_validated(): void
    {
        $manager = User::factory()->manager()->create();
        PoultryHouse::factory()->create(['name' => 'House 1']);

        $this->actingAs($manager, 'sanctum')->postJson('/api/poultry-houses', [
            'name' => 'House 1',
            'capacity' => 0,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'capacity']);
    }

    public function test_house_can_be_updated(): void
    {
        $secretary = User::factory()->secretary()->create();
        $house = PoultryHouse::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->putJson("/api/poultry-houses/{$house->id}", [
                'name' => 'Renamed House',
                'capacity' => 45000,
                'status' => 'maintenance',
            ])->assertOk()
            ->assertJsonPath('house.name', 'Renamed House')
            ->assertJsonPath('house.capacity', 45000)
            ->assertJsonPath('house.status', 'maintenance');
    }

    public function test_manager_can_archive_and_unarchive_house(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-houses/{$house->id}/archive")
            ->assertOk()
            ->assertJsonPath('house.is_archived', true);

        // Archiving twice is rejected.
        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-houses/{$house->id}/archive")
            ->assertUnprocessable();

        $this->actingAs($manager, 'sanctum')
            ->patchJson("/api/poultry-houses/{$house->id}/unarchive")
            ->assertOk()
            ->assertJsonPath('house.is_archived', false);
    }

    public function test_secretary_cannot_archive_house(): void
    {
        $secretary = User::factory()->secretary()->create();
        $house = PoultryHouse::factory()->create();

        $this->actingAs($secretary, 'sanctum')
            ->patchJson("/api/poultry-houses/{$house->id}/archive")
            ->assertForbidden();
    }

    public function test_creating_a_house_redirects_to_edit_with_place_batch_action(): void
    {
        $manager = User::factory()->manager()->create();

        $response = $this->actingAs($manager)
            ->post(route('web.poultry-houses.store'), [
                'name' => 'House North',
                'capacity' => '25000',
                'status' => 'active',
            ]);

        $house = PoultryHouse::query()->where('name', 'House North')->firstOrFail();

        $response->assertRedirect(route('web.poultry-houses.edit', $house));

        $this->actingAs($manager)
            ->get(route('web.poultry-houses.edit', $house))
            ->assertOk()
            ->assertSee('Place batch in this house')
            ->assertSee('Assigned flockmen');
    }

    public function test_empty_house_card_offers_add_batch(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['name' => 'Empty House']);

        $this->actingAs($manager)
            ->get(route('web.poultry-houses.index'))
            ->assertOk()
            ->assertSee('Add batch')
            ->assertSee(route('web.poultry-batches.create', ['house' => $house->id], false));
    }

    public function test_occupied_house_does_not_offer_add_batch_on_card(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['name' => 'Occupied House']);
        PoultryBatch::factory()->create(['poultry_house_id' => $house->id]);

        $this->actingAs($manager)
            ->get(route('web.poultry-houses.index'))
            ->assertOk()
            ->assertDontSee('Add batch');
    }

    public function test_batch_create_preselects_house_from_query(): void
    {
        $manager = User::factory()->manager()->create();
        $house = PoultryHouse::factory()->create(['name' => 'House Preselect']);

        $html = $this->actingAs($manager)
            ->get(route('web.poultry-batches.create', ['house' => $house->id]))
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<option[^>]*value="'.$house->id.'"[^>]*selected/i',
            $html,
        );
    }
}
