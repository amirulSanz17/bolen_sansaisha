<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_users_list(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->get('/owner/users');

        $response->assertStatus(200);
    }

    public function test_staff_cannot_view_users_list(): void
    {
        $staff = User::factory()->create([
            'role' => 'staff',
            'is_active' => true,
        ]);

        $response = $this->actingAs($staff)->get('/owner/users');

        $response->assertStatus(403);
    }

    public function test_owner_can_create_new_staff_user(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->post('/owner/users', [
            'name' => 'Staf Baru',
            'email' => 'stafbaru@bolensansaisha.com',
            'password' => 'password123',
            'role' => 'staff',
            'is_active' => true,
        ]);

        $response->assertRedirect(route('owner.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'stafbaru@bolensansaisha.com',
            'role' => 'staff',
            'is_active' => true,
        ]);
    }

    public function test_owner_can_update_user(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $staff = User::factory()->create([
            'name' => 'Staf Lama',
            'email' => 'staflama@bolensansaisha.com',
            'role' => 'staff',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->put("/owner/users/{$staff->id}", [
            'name' => 'Staf Diperbarui',
            'email' => 'staflama@bolensansaisha.com',
            'role' => 'staff',
            'is_active' => false,
        ]);

        $response->assertRedirect(route('owner.users.index'));
        $this->assertDatabaseHas('users', [
            'id' => $staff->id,
            'name' => 'Staf Diperbarui',
            'is_active' => false,
        ]);
    }

    public function test_owner_cannot_delete_their_own_account(): void
    {
        $owner = User::factory()->create([
            'role' => 'owner',
            'is_active' => true,
        ]);

        $response = $this->actingAs($owner)->delete("/owner/users/{$owner->id}");

        $response->assertStatus(403);
        $this->assertDatabaseHas('users', [
            'id' => $owner->id,
        ]);
    }
}
