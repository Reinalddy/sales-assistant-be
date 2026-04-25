<?php

namespace Tests\Feature\Api;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test admin can register a user.
     */
    public function test_admin_can_register_user(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $response = $this->actingAs($admin)
            ->postJson('/api/register', [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'marketing',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', ['email' => 'new@example.com']);
    }

    /**
     * Test marketing cannot register a user.
     */
    public function test_marketing_cannot_register_user(): void
    {
        $marketing = User::factory()->create(['role' => UserRole::Marketing]);

        $response = $this->actingAs($marketing)
            ->postJson('/api/register', [
                'name' => 'New User',
                'email' => 'new@example.com',
                'password' => 'password',
                'password_confirmation' => 'password',
                'role' => 'marketing',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test marketing can create a lead.
     */
    public function test_marketing_can_create_lead(): void
    {
        $marketing = User::factory()->create(['role' => UserRole::Marketing]);

        $response = $this->actingAs($marketing)
            ->postJson('/api/leads', [
                'name' => 'Customer A',
                'phone' => '123456789',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('customer_leads', ['name' => 'Customer A', 'user_id' => $marketing->id]);
    }

    /**
     * Test admin can see all leads.
     */
    public function test_admin_can_see_all_leads(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $marketing1 = User::factory()->create(['role' => UserRole::Marketing]);
        $marketing2 = User::factory()->create(['role' => UserRole::Marketing]);

        $marketing1->customerLeads()->create(['name' => 'Lead 1', 'phone' => '111']);
        $marketing2->customerLeads()->create(['name' => 'Lead 2', 'phone' => '222']);

        $response = $this->actingAs($admin)->getJson('/api/leads');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data.data');
    }

    /**
     * Test marketing only sees own leads.
     */
    public function test_marketing_only_sees_own_leads(): void
    {
        $marketing1 = User::factory()->create(['role' => UserRole::Marketing]);
        $marketing2 = User::factory()->create(['role' => UserRole::Marketing]);

        $marketing1->customerLeads()->create(['name' => 'Lead 1', 'phone' => '111']);
        $marketing2->customerLeads()->create(['name' => 'Lead 2', 'phone' => '222']);

        $response = $this->actingAs($marketing1)->getJson('/api/leads');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.name', 'Lead 1');
    }

    /**
     * Test customer can see their own lead by email.
     */
    public function test_customer_can_see_own_lead_by_email(): void
    {
        $marketing = User::factory()->create(['role' => UserRole::Marketing]);
        $customerUser = User::factory()->create([
            'role' => UserRole::Customer,
            'email' => 'customer@example.com',
        ]);

        $marketing->customerLeads()->create([
            'name' => 'Customer A',
            'email' => 'customer@example.com',
            'phone' => '12345',
        ]);

        $marketing->customerLeads()->create([
            'name' => 'Other Lead',
            'email' => 'other@example.com',
            'phone' => '67890',
        ]);

        $response = $this->actingAs($customerUser)->getJson('/api/leads');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.email', 'customer@example.com');
    }
}
