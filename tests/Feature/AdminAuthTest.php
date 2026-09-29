<?php

namespace Tests\Feature;

use App\Models\Admin;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    public function test_login_page_and_protected_routes(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Нэвтрэх нэр');
        foreach (['/admin', '/admin/products', '/admin/categories', '/admin/brands', '/admin/orders', '/admin/payments'] as $uri) {
            $this->get($uri)->assertRedirect('/admin/login');
        }
        foreach (['/register', '/profile'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
        // /login is the customer sign-in page and never exposes the admin form.
        $this->get('/login')->assertOk()->assertDontSee('Нэвтрэх нэр');
    }

    public function test_login_uses_admin_guard_and_rotates_session(): void
    {
        $admin = Admin::factory()->create(['username' => 'operator']);
        $this->get('/admin/login');
        $before = session()->getId();
        $this->post('/admin/login', ['username' => 'OPERATOR', 'password' => 'Testing-only!12345'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
        $this->assertNotSame($before, session()->getId());
        $this->assertNotNull($admin->fresh()->last_login_at);
        $this->get('/admin')->assertOk();
    }

    public function test_wrong_missing_and_inactive_accounts_have_same_error(): void
    {
        Admin::factory()->create(['username' => 'active']);
        Admin::factory()->create(['username' => 'inactive', 'is_active' => false]);
        foreach (['active', 'inactive', 'missing'] as $username) {
            $this->post('/admin/login', ['username' => $username, 'password' => $username === 'inactive' ? 'Testing-only!12345' : 'wrong'])
                ->assertSessionHasErrors(['username' => 'Нэвтрэх мэдээлэл буруу байна.']);
            $this->assertGuest('admin');
        }
    }

    public function test_login_is_rate_limited_by_normalized_username_and_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['username' => 'locked', 'password' => 'bad'])->assertSessionHasErrors('username');
        }
        $this->post('/admin/login', ['username' => 'LOCKED', 'password' => 'bad'])->assertStatus(429);
        $this->assertGuest('admin');
    }

    public function test_inactive_session_is_revoked_and_logout_works(): void
    {
        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin')->get('/admin')->assertOk();
        $admin->update(['is_active' => false]);
        $this->get('/admin/products')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
        $admin->update(['is_active' => true]);
        $this->actingAs($admin, 'admin')->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
    }

    public function test_csrf_and_separate_admin_session_cookie(): void
    {
        $cookie = config('session.cookie');
        $this->get('/admin/login')->assertCookie($cookie.'_admin')->assertCookieMissing($cookie);
        $this->get('/')->assertCookie($cookie)->assertCookieMissing($cookie.'_admin');
        $this->app->instance('env', 'local');
        $this->post('/admin/login', ['username' => 'x', 'password' => 'x'])->assertStatus(419);
    }

    public function test_create_command_hashes_password_and_rejects_duplicates(): void
    {
        $this->artisan('admin:create')->expectsQuestion('Name', 'Test Admin')->expectsQuestion('Username', 'operator')
            ->expectsQuestion('Password', 'A-secure-test-123!')->expectsQuestion('Confirm Password', 'A-secure-test-123!')
            ->expectsOutput('Admin created successfully.')->assertSuccessful();
        $admin = Admin::where('username', 'operator')->firstOrFail();
        $this->assertTrue(Hash::check('A-secure-test-123!', $admin->password));
        $this->assertArrayNotHasKey('password', $admin->toArray());
        $this->artisan('admin:create')->expectsQuestion('Name', 'Duplicate')->expectsQuestion('Username', 'operator')
            ->expectsQuestion('Password', 'A-secure-test-123!')->expectsQuestion('Confirm Password', 'A-secure-test-123!')->assertFailed();
        $this->assertDatabaseCount('admins', 1);
    }

    public function test_errors_do_not_expose_debug_information(): void
    {
        config(['app.debug' => true]);
        $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin/products/99999/edit')
            ->assertNotFound()->assertDontSee('stack', false)->assertDontSee('vendor/', false);
    }
}
