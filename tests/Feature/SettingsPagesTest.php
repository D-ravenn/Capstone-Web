<?php

namespace Tests\Feature;

use App\Models\FarmSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_view_general_settings_page(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)
            ->get(route('web.settings.edit'))
            ->assertOk()
            ->assertSee('Settings')
            ->assertSee('Farm information')
            ->assertSee('Inventory category colors')
            ->assertSee('Notification preferences')
            ->assertSee('Account & security', false);
    }

    public function test_manager_can_view_rules_and_thresholds_page(): void
    {
        $manager = User::factory()->manager()->create();

        $this->actingAs($manager)
            ->get(route('web.rules-thresholds.edit'))
            ->assertOk()
            ->assertSee('Farm rules & thresholds')
            ->assertSee('Sustained mortality threshold')
            ->assertSee('Weighing interval')
            ->assertSee('Visitor overstay limit');
    }

    public function test_manager_can_update_general_settings_without_touching_threshold_keys(): void
    {
        $manager = User::factory()->manager()->create();
        FarmSetting::ensureDefaults();
        FarmSetting::setValue('mortality_daily_threshold', '9');

        $this->actingAs($manager)
            ->put(route('web.settings.update'), [
                'farm_name' => 'Riamel Poultry Farm',
                'integrator_name' => 'Vitarich',
                'farm_address' => 'Kidapawan City',
                'farm_contact_number' => '+63 912 345 6789',
                'system_description' => 'Broiler operations',
                'default_harvest_age_days' => 36,
                'default_pagination_size' => 25,
                'timezone' => 'Asia/Manila',
                'date_format' => 'F j, Y',
                'notify_manager_high_mortality' => '1',
                'notify_secretary_low_inventory' => '0',
                'notify_environmental_anomalies' => '1',
                'notify_batch_harvest_age' => '1',
                'notify_visitor_overstay' => '1',
                'inventory_category_color_feed' => '#0F172A',
                'inventory_category_color_medicine' => '#1E3A5F',
                'inventory_category_color_supply' => '#334155',
            ])
            ->assertRedirect(route('web.settings.edit'));

        $this->assertSame('Riamel Poultry Farm', FarmSetting::getValue('farm_name'));
        $this->assertSame('25', FarmSetting::getValue('default_pagination_size'));
        $this->assertSame('0', FarmSetting::getValue('notify_secretary_low_inventory'));
        $this->assertSame('9', FarmSetting::getValue('mortality_daily_threshold'));
        $this->assertSame('#1E3A5F', FarmSetting::getValue('inventory_category_color_medicine'));
    }

    public function test_manager_can_update_inventory_category_colors(): void
    {
        $manager = User::factory()->manager()->create();
        FarmSetting::ensureDefaults();

        $this->actingAs($manager)
            ->put(route('web.settings.update'), [
                'farm_name' => 'Riamel Poultry Farm',
                'integrator_name' => 'Vitarich',
                'farm_address' => 'Kidapawan City',
                'farm_contact_number' => '',
                'system_description' => '',
                'default_harvest_age_days' => 35,
                'default_pagination_size' => 30,
                'timezone' => 'Asia/Manila',
                'date_format' => 'F j, Y',
                'notify_manager_high_mortality' => '1',
                'notify_secretary_low_inventory' => '1',
                'notify_environmental_anomalies' => '1',
                'notify_batch_harvest_age' => '1',
                'notify_visitor_overstay' => '1',
                'inventory_category_color_feed' => '#14532D',
                'inventory_category_color_medicine' => '#9A3412',
                'inventory_category_color_supply' => '#1E40AF',
            ])
            ->assertRedirect(route('web.settings.edit'));

        $this->assertSame('#14532D', FarmSetting::inventoryCategoryColor('feed'));
        $this->assertSame('#9A3412', FarmSetting::inventoryCategoryColor('medicine'));
        $this->assertSame('#1E40AF', FarmSetting::inventoryCategoryColor('supply'));
    }

    public function test_manager_can_update_thresholds_on_rules_page(): void
    {
        $manager = User::factory()->manager()->create();
        FarmSetting::ensureDefaults();
        FarmSetting::setValue('farm_name', 'Custom Farm Name');

        $this->actingAs($manager)
            ->put(route('web.rules-thresholds.update'), [
                'mortality_daily_threshold' => 90,
                'mortality_sustained_threshold' => 92,
                'mortality_sustained_days' => 3,
                'weight_interval_days' => 4,
                'manure_default_unit_price' => 80,
                'temp_min' => 19,
                'temp_max' => 33,
                'humidity_min' => 38,
                'humidity_max' => 78,
                'harvest_age_days' => 34,
                'visitor_max_hours' => 5,
            ])
            ->assertRedirect(route('web.rules-thresholds.edit'));

        $this->assertSame('90', FarmSetting::getValue('mortality_daily_threshold'));
        $this->assertSame('92', FarmSetting::getValue('mortality_sustained_threshold'));
        $this->assertSame('Custom Farm Name', FarmSetting::getValue('farm_name'));
    }

    public function test_secretary_can_view_but_not_update_general_settings(): void
    {
        $secretary = User::factory()->secretary()->create();

        $this->actingAs($secretary)
            ->get(route('web.settings.edit'))
            ->assertOk();

        $this->actingAs($secretary)
            ->put(route('web.settings.update'), [
                'farm_name' => 'Blocked',
                'integrator_name' => 'Blocked',
                'farm_address' => 'Blocked',
                'default_harvest_age_days' => 30,
                'default_pagination_size' => 30,
                'timezone' => 'Asia/Manila',
                'date_format' => 'F j, Y',
                'notify_manager_high_mortality' => '1',
                'notify_secretary_low_inventory' => '1',
                'notify_environmental_anomalies' => '1',
                'notify_batch_harvest_age' => '1',
                'notify_visitor_overstay' => '1',
                'inventory_category_color_feed' => '#0F172A',
                'inventory_category_color_medicine' => '#1E3A5F',
                'inventory_category_color_supply' => '#334155',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }
}
