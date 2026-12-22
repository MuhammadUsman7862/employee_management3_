<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Contracts\Encryption\Encrypter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_admin_routes_to_login(): void
    {
        $this->get(route('departments.index'))
            ->assertRedirect(route('login'));
    }

    public function test_employee_is_redirected_from_admin_routes_with_a_flash_message(): void
    {
        $user = $this->employeeAccount();

        $this->actingAs($user)
            ->get(route('departments.index'))
            ->assertRedirect(route('portal.index'))
            ->assertSessionHas('error', 'Only administrators may access that area.');
    }

    public function test_admin_can_access_management_routes(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('departments.index'))
            ->assertOk();
    }

    public function test_role_and_employee_link_are_not_mass_assignable(): void
    {
        $employee = Employee::factory()->create();
        $user = User::factory()->create();

        $user->fill([
            'employee_id' => $employee->id,
            'role' => User::ROLE_ADMIN,
        ]);

        $this->assertNull($user->employee_id);
        $this->assertSame(User::ROLE_EMPLOYEE, $user->role);
    }

    public function test_active_employee_can_access_their_own_portal(): void
    {
        $user = $this->employeeAccount();

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertOk()
            ->assertSee($user->employee->employee_code)
            ->assertSee($user->employee->email);
    }

    public function test_inactive_employee_is_logged_out_of_the_portal(): void
    {
        $user = $this->employeeAccount(['is_active' => false]);

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error', 'Your employee account is inactive.');

        $this->assertGuest();
    }

    public function test_employee_without_a_linked_employee_record_is_logged_out(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('portal.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_employee_can_sign_in_and_receive_a_flash_message(): void
    {
        $user = $this->employeeAccount();

        $this->from(route('login'))
            ->followingRedirects()
            ->post(route('login.store'), [
                'email' => $user->email,
                'password' => 'test-password',
            ])
            ->assertOk()
            ->assertSee('Signed in successfully.');

        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_employee_cannot_sign_in(): void
    {
        $user = $this->employeeAccount(['is_active' => false]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'test-password',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_invalid_login_flashes_errors_without_old_password(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => 'nobody@example.test',
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email')
            ->assertSessionHas('_old_input.email', 'nobody@example.test')
            ->assertSessionMissing('_old_input.password');
    }

    public function test_login_rejects_non_string_email_input(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), [
                'email' => ['attacker@example.test'],
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
    }

    public function test_logout_invalidates_authentication_and_flashes_confirmation(): void
    {
        $user = User::factory()->admin()->create();

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success', 'You have been signed out.');

        $this->assertGuest();
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), [
                'email' => 'limited@example.test',
                'password' => 'wrong-password',
            ]);
        }

        $this->post(route('login.store'), [
            'email' => 'limited@example.test',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_login_form_contains_a_csrf_token(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="_token"', false);
    }

    public function test_login_request_without_a_valid_csrf_token_is_rejected(): void
    {
        $this->app->bind(PreventRequestForgery::class, function ($app) {
            return new class($app, $app->make(Encrypter::class)) extends PreventRequestForgery
            {
                protected function runningUnitTests(): bool
                {
                    return false;
                }
            };
        });

        $this->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post(route('login.store'), [
                'email' => 'person@example.test',
                'password' => 'test-password',
            ])
            ->assertStatus(419);
    }

    private function employeeAccount(array $employeeAttributes = []): User
    {
        $employee = Employee::factory()->create($employeeAttributes);

        return User::factory()
            ->forEmployee($employee)
            ->create(['email' => $employee->email]);
    }
}
