<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithDesk;
use Tests\TestCase;

class DeskAuthenticationTest extends TestCase
{
    use InteractsWithDesk, RefreshDatabase;

    public function test_guests_reach_the_login_for_the_area_they_opened(): void
    {
        $this->get('/backend')->assertRedirect(route('backend.login'));
        $this->get('/desk')->assertRedirect(route('desk.login'));

        $this->get('/backend/login')
            ->assertOk()
            ->assertSee('Sign in to continue to Admin Dashboard.')
            ->assertDontSee('حجوزات العيادات');

        $this->get('/desk/login')
            ->assertOk()
            ->assertSee('حجوزات العيادات')
            ->assertDontSee('Sign in to continue to Admin Dashboard.');
    }

    public function test_admin_login_still_opens_the_website_backend(): void
    {
        $admin = $this->deskUser(RoleName::Admin);

        $this->post(route('backend.login'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/backend');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_an_authenticated_admin_is_sent_away_from_each_login_form(): void
    {
        $admin = $this->deskUser(RoleName::Admin);

        $this->actingAs($admin)->get('/backend/login')->assertRedirect('/backend');
        $this->actingAs($admin)->get('/desk/login')->assertRedirect(route('desk.home'));
        $this->actingAs($admin)->get('/desk')->assertOk();
    }

    public function test_logging_out_of_the_desk_ends_the_shared_session(): void
    {
        $admin = $this->deskUser(RoleName::Admin);

        $this->actingAs($admin)
            ->post(route('desk.logout'))
            ->assertRedirect(route('desk.login'));

        $this->assertGuest();
        $this->get('/backend')->assertRedirect(route('backend.login'));
    }

    public function test_logging_out_of_the_backend_ends_the_desk_session(): void
    {
        $admin = $this->deskUser(RoleName::Admin);

        $this->actingAs($admin)
            ->post(route('backend.logout'))
            ->assertRedirect();

        $this->assertGuest();
        $this->get('/desk')->assertRedirect(route('desk.login'));
    }

    public function test_secretary_login_opens_the_desk_and_cannot_see_the_website_admin(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);

        $this->post(route('desk.login'), [
            'email' => $secretary->email,
            'password' => 'password',
        ])->assertRedirect(route('desk.bookings'));

        $this->actingAs($secretary)
            ->get('/desk')
            ->assertRedirect(route('desk.bookings'));

        $this->actingAs($secretary)
            ->get('/backend')
            ->assertRedirect(route('desk.bookings'));

        $this->actingAs($secretary)
            ->followingRedirects()
            ->get('/backend/login')
            ->assertOk()
            ->assertSee('حجوزات العيادات')
            ->assertDontSee('Sign in to continue to Admin Dashboard.');
    }

    public function test_an_account_without_desk_access_does_not_keep_a_desk_session(): void
    {
        $user = User::factory()->create();

        $this->from(route('desk.login'))
            ->post(route('desk.login'), [
                'email' => $user->email,
                'password' => 'password',
            ])
            ->assertRedirect(route('desk.login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_secretary_cannot_open_reports_or_role_management(): void
    {
        $secretary = $this->deskUser(RoleName::Secretary);

        $this->actingAs($secretary)->get(route('desk.reports'))->assertForbidden();
        $this->actingAs($secretary)->get(route('desk.reports.export'))->assertForbidden();
        $this->actingAs($secretary)->get(route('backend.roles.index'))->assertRedirect(route('desk.bookings'));
    }

    public function test_the_default_guard_stays_web(): void
    {
        $this->assertSame('web', config('auth.defaults.guard'));
        $this->assertSame(['web'], array_keys(config('auth.guards')));
    }
}
