<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_institutional_registration_is_pending_and_cannot_create_expedients_until_approved(): void
    {
        $register = $this->postJson('/api/register', [
            'name' => 'Alumno Pendiente',
            'email' => 'hu123456789@lahuerta.tecmm.edu.mx',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'career_code' => 'ISC',
        ])->assertCreated()
            ->assertJsonPath('user.role', 'institutional')
            ->assertJsonPath('user.approved', false);

        $token = $register->json('token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.approved', false);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/student/expedients', [
                'career_code' => 'ISC',
                'period_name' => 'Ago-Dic',
                'year' => 2026,
            ])
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::where('email', 'hu123456789@lahuerta.tecmm.edu.mx')->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/users/pending')
            ->assertOk()
            ->assertJsonCount(1, 'users')
            ->assertJsonPath('users.0.id', $student->id);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/users/'.$student->id.'/approve')
            ->assertOk()
            ->assertJsonPath('user.approved', true);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/student/expedients', [
                'career_code' => 'ISC',
                'period_name' => 'Ago-Dic',
                'year' => 2026,
            ])
            ->assertCreated();
    }

    public function test_reader_registration_is_auto_approved(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Visitante Externo',
            'email' => 'visitante@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertCreated()
            ->assertJsonPath('user.role', 'reader')
            ->assertJsonPath('user.approved', true);
    }

    public function test_non_admin_cannot_list_or_approve_pending_users(): void
    {
        $student = User::factory()->create([
            'role' => 'institutional',
            'career_code' => 'ISC',
        ]);

        $pending = User::factory()->create([
            'role' => 'institutional',
            'career_code' => 'ISC',
            'approved_at' => null,
        ]);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/admin/users/pending')
            ->assertForbidden();

        $this->actingAs($student, 'sanctum')
            ->patchJson('/api/admin/users/'.$pending->id.'/approve')
            ->assertForbidden();
    }

    public function test_rejecting_a_pending_user_deletes_the_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $pending = User::factory()->create([
            'role' => 'institutional',
            'career_code' => 'ISC',
            'approved_at' => null,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/users/'.$pending->id)
            ->assertOk();

        $this->assertDatabaseMissing('users', ['id' => $pending->id]);
    }
}
