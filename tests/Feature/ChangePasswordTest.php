<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $change = []): array
    {
        return [...['current_password' => 'Student@123', 'password' => 'NewPass456', 'password_confirmation' => 'NewPass456'], ...$change];
    }

    public function test_guest_cannot_open_or_change_password(): void
    {
        $this->get('/password')->assertRedirect('/');
        $this->put('/password', $this->data())->assertRedirect('/');
    }

    public function test_user_can_change_password_and_stays_signed_in(): void
    {
        $user = User::factory()->create();
        $login = fn (string $password) => $this->post('/login', ['account' => $user->matric_staff_no, 'password' => $password]);

        $login('Student@123')->assertRedirect('/dashboard');
        $this->get('/password')->assertOk()->assertSee('Change password');
        $this->put('/password', $this->data())->assertRedirect('/password')->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertOk();

        $this->post('/logout');
        $login('Student@123')->assertSessionHasErrors('account');
        $login('NewPass456')->assertRedirect('/dashboard');
    }

    public function test_invalid_changes_are_rejected(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $cases = [
            ['current_password', ['current_password' => 'wrong']],
            ['password', ['password_confirmation' => 'Different456']],
            ['password', ['password' => 'abc123', 'password_confirmation' => 'abc123']],
            ['password', ['password' => 'onlyletters', 'password_confirmation' => 'onlyletters']],
            ['password', ['password' => 'Student@123', 'password_confirmation' => 'Student@123']],
        ];
        foreach ($cases as [$field, $change]) {
            $this->put('/password', $this->data($change))->assertSessionHasErrors($field);
        }
        $this->assertTrue(Hash::check('Student@123', $user->fresh()->password_hash));
    }

    public function test_other_sessions_end_after_password_change(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        // Password ditukar dari peranti lain.
        User::find($user->user_id)->update(['password_hash' => Hash::make('NewPass456')]);
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertRedirect('/');
        $this->assertGuest();
    }
}
