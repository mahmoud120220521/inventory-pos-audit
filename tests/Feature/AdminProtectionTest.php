<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->admin = User::where('email', 'admin@test.com')->firstOrFail();

        $role = Role::create(['name' => 'hr', 'guard_name' => 'web']);
        $role->syncPermissions(['read user', 'create user', 'update user', 'delete user']);
        $staff = User::factory()->create(['email_verified_at' => now()]);
        $staff->assignRole('hr');
        $this->actingAs($staff);
    }

    public function test_a_non_admin_cannot_create_an_admin(): void
    {
        $this->post(route('users.store'), [
            'name' => 'New Admin',
            'email' => 'new-admin@test.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'roles' => ['admin'],
        ])->assertSessionHasErrors('roles.0');

        $this->assertDatabaseMissing('users', ['email' => 'new-admin@test.com']);
    }

    public function test_a_non_admin_cannot_change_an_admin_account(): void
    {
        $password = $this->admin->password;

        $this->put(route('users.update', $this->admin->id), [
            'name' => 'Taken Over',
            'email' => $this->admin->email,
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'roles' => ['hr'],
        ])->assertForbidden();
        $this->patchJson(route('users.delete', $this->admin->id))->assertJson(['status' => false]);
        $this->deleteJson(route('users.destroy', $this->admin->id))->assertJson(['status' => false]);

        $this->assertSame($password, $this->admin->fresh()->password);
        $this->assertFalse($this->admin->fresh()->trashed());
        $this->assertTrue($this->admin->fresh()->hasRole('admin'));
    }
}
