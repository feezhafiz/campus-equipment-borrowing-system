<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationAndDemoAccountsTest extends TestCase
{
    use RefreshDatabase;

    private function data(array $change = []): array
    {
        return [...['name' => 'Aina Rahman', 'matric_staff_no' => 'D2026001', 'password' => 'Secret123', 'password_confirmation' => 'Secret123'], ...$change];
    }

    public function test_login_page_links_to_sign_up(): void
    {
        $this->get('/')->assertOk()->assertSee(route('register'));
        $this->get('/register')->assertOk()->assertSee('Create account');
    }

    public function test_student_can_sign_up_and_is_signed_in(): void
    {
        $this->post('/register', $this->data())->assertRedirect('/dashboard');

        $user = User::where('matric_staff_no', 'D2026001')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('Student', $user->role);
        $this->assertSame('Aina Rahman', $user->name);
        $this->assertTrue(Hash::check('Secret123', $user->password_hash));
        $this->assertFalse($user->must_change_password);
        $this->get('/dashboard')->assertOk();
    }

    public function test_sign_up_cannot_create_an_administrator(): void
    {
        $this->post('/register', $this->data(['role' => 'Administrator']));

        $this->assertSame('Student', User::where('matric_staff_no', 'D2026001')->value('role'));
    }

    public function test_sign_up_validates_input(): void
    {
        User::factory()->create(['matric_staff_no' => 'TAKEN01']);

        $this->post('/register', $this->data(['matric_staff_no' => 'TAKEN01']))->assertSessionHasErrors('matric_staff_no');
        $this->post('/register', $this->data(['password' => 'short1', 'password_confirmation' => 'short1']))->assertSessionHasErrors('password');
        $this->post('/register', $this->data(['password_confirmation' => 'Different123']))->assertSessionHasErrors('password');
        $this->post('/register', $this->data(['name' => '']))->assertSessionHasErrors('name');
        $this->assertGuest();
    }

    public function test_signed_in_user_cannot_open_sign_up(): void
    {
        $this->actingAs(User::factory()->create())->get('/register')->assertRedirect();
    }

    public function test_demo_accounts_can_sign_in_and_are_not_overwritten(): void
    {
        $this->seed(DemoAccountsSeeder::class);
        $this->seed(DemoAccountsSeeder::class);
        $this->assertSame(2, User::count());

        foreach (DemoAccountsSeeder::ACCOUNTS as [$account, , $role, $password]) {
            $this->post('/login', ['account' => $account, 'password' => $password])->assertRedirect('/dashboard');
            $this->assertSame($role, auth()->user()->role);
            $this->post('/logout');
        }
    }
}
