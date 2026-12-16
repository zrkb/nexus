<?php

namespace Nexus\Tests\Feature;

use Illuminate\Foundation\Auth\User;
use Nexus\Models\Admin;
use Nexus\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class LoginTest extends TestCase
{
    #[Test]
    public function guests_are_sent_to_the_login(): void
    {
        $this->get(route('admins.index'))->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('name="password"', false);
    }

    /**
     * The panel has its own guard: the host app's customers are not admins.
     */
    #[Test]
    public function the_users_of_the_host_app_are_guests(): void
    {
        $this->actingAs((new User)->forceFill(['id' => 1]), 'web');

        $this->get(route('admins.index'))->assertRedirect('/admin/login');
    }

    #[Test]
    public function the_right_password_signs_in_and_opens_the_page_that_was_asked_for(): void
    {
        $admin = $this->createAdmin('ana@example.com', 'view_roles');

        $this->get(route('roles.index'));
        $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'secret'])->assertRedirect(route('roles.index'));
        $this->assertAuthenticatedAs($admin, 'admin');

        // Who is in already doesn't see the login
        $this->get('/admin/login')->assertRedirect(route('app'));
    }

    /**
     * Going back to another page of the panel lost the message on the way.
     */
    #[Test]
    public function a_wrong_password_shows_its_error_on_the_login_form(): void
    {
        $this->createAdmin('ana@example.com');

        $this->from(route('admins.index'))
            ->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'wrong'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');

        $this->get('/admin/login')->assertOk()->assertSee(__('auth.failed'));
        $this->assertGuest('admin');
    }

    #[Test]
    public function disabled_admins_can_not_sign_in(): void
    {
        $this->createAdmin('ana@example.com')->delete();

        $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'secret'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    #[Test]
    public function disabling_an_admin_ends_their_session(): void
    {
        $admin = $this->createAdmin('ana@example.com', 'view_roles');
        $this->post('/admin/login', ['email' => 'ana@example.com', 'password' => 'secret']);
        $this->get(route('roles.index'))->assertOk();

        $admin->delete();
        $this->app['auth']->forgetGuards();

        $this->get(route('roles.index'))->assertRedirect('/admin/login');
    }

    #[Test]
    public function signing_out_ends_the_session(): void
    {
        $this->actingAsAdmin();

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
    }

    #[Test]
    public function nobody_can_register_unless_it_is_enabled(): void
    {
        $data = ['firstname' => 'Eva', 'lastname' => 'Nueva', 'email' => 'eva@example.com', 'password' => 'secret', 'password_confirmation' => 'secret'];

        $this->get('/admin/register')->assertRedirect('/admin/login');
        $this->post('/admin/register', $data)->assertRedirect('/admin/login');
        $this->assertSame(0, Admin::count());

        config(['nexus.registration_enabled' => true]);
        $this->createRole('Admin', 'view_roles');

        $this->get('/admin/register')->assertOk();
        $this->post('/admin/register', $data)->assertRedirect();

        $admin = Admin::sole();
        $this->assertTrue(password_verify('secret', $admin->password));
        $this->assertSame(['Admin'], $admin->getRoleNames()->all());
    }
}
