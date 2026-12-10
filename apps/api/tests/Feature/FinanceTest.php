<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\DonationPackage;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DonationPackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_donation_catalog_is_seeded_by_category(): void
    {
        $this->seed(DonationPackageSeeder::class);

        $this->assertDatabaseCount('donation_packages', 33);
        $this->assertDatabaseHas('donation_packages', ['name' => 'Bronze VIP', 'category' => 'prestigious_vip', 'price_cents' => 50000, 'status' => 'active']);
        $this->assertDatabaseHas('donation_packages', ['name' => 'Illegal Product 1 — Premium', 'category' => 'illegal_product_businesses', 'slot_limit' => 3]);
        $this->assertDatabaseHas('donation_packages', ['name' => '10/10 Exclusive Vehicle', 'category' => 'exclusive_vehicles', 'price_cents' => 1000000]);
    }

    public function test_only_active_packages_are_public_and_donor_data_is_never_returned(): void
    {
        config()->set('services.donator_discord.invite_url', 'https://discord.gg/donators');
        $active = DonationPackage::query()->create($this->package(['name' => 'City Supporter', 'slug' => 'city-supporter', 'status' => 'active']));
        DonationPackage::query()->create($this->package(['name' => 'Draft Package', 'slug' => 'draft-package', 'status' => 'draft']));
        Donation::query()->create(['donation_package_id' => $active->id, 'donor_name' => 'Private Donor', 'donor_email' => 'private@example.com', 'amount_cents' => 50000, 'status' => 'paid']);

        $response = $this->getJson('/api/v1/donation-packages')->assertOk()->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.name', 'City Supporter')->assertJsonPath('meta.donator_discord_invite_url', 'https://discord.gg/donators')->assertJsonMissing(['donor_name' => 'Private Donor'])->assertJsonMissing(['donor_email' => 'private@example.com']);
    }

    public function test_administrator_can_manage_private_finances(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', 'administrator')->firstOrFail());
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/admin/finance/donations', ['donor_name' => 'Juan Supporter', 'donor_email' => 'juan@example.com', 'amount_cents' => 150000, 'provider' => 'manual', 'provider_reference' => 'discord-1001', 'status' => 'paid', 'paid_at' => now()->toIso8601String()])->assertCreated();
        $this->postJson('/api/v1/admin/finance/expenses', ['category' => 'server_hosting', 'vendor' => 'Hosting Co', 'description' => 'December hosting', 'amount_cents' => 50000, 'spent_at' => now()->toDateString()])->assertCreated();

        $this->getJson('/api/v1/admin/finance')->assertOk()->assertJsonPath('data.summary.gross_income_cents', 150000)->assertJsonPath('data.summary.available_cents', 100000)->assertJsonPath('data.donations.0.donor_name', 'Juan Supporter');
    }

    public function test_finance_staff_cannot_open_owner_finance_records(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', 'finance-staff')->firstOrFail());
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/admin/finance')->assertForbidden();
    }

    private function package(array $overrides): array
    {
        return array_merge(['category' => 'community_support', 'description' => 'Support city operations.', 'price_cents' => 50000, 'currency' => 'PHP', 'included_benefits' => [], 'sort_order' => 0], $overrides);
    }
}
