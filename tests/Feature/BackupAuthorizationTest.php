<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class BackupAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_superadmin_cannot_create_backup()
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/backup')
            ->assertStatus(403);
    }

    /**
     * Authorisation is the app_users.role column read through HasSupabaseRoles;
     * a spatie Role row is not part of it, which is why this test no longer
     * skips itself when that model is unavailable.
     */
    public function test_superadmin_can_create_backup()
    {
        // Authorisation is app_users.role (HasSupabaseRoles); no spatie roles row
        // is involved, so the test sets the column the controller reads.
        $user = User::factory()->create(['role' => 'superadmin']);

        // Mock Artisan call
        Artisan::shouldReceive('call')->once()->with('backup:database', ['--disk' => 'local'])->andReturn(0);
        Artisan::shouldReceive('output')->andReturn('backup OK');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/backup')
            ->assertStatus(200)
            ->assertJsonFragment(['message' => 'Backup created successfully.']);
    }
}
