<?php

namespace Tests\Feature;

use App\Models\BorrowingRecord;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-15 10:00:00');
        $this->student = User::factory()->create();
        $this->admin = User::factory()->create(['role' => 'Administrator']);
    }

    private function data(array $change = []): array
    {
        return [...['name' => 'Aina Rahman', 'matric_staff_no' => 'D2026001', 'role' => 'Student', 'is_active' => 1], ...$change];
    }

    private function loan(string $status): BorrowingRecord
    {
        $equipment = Equipment::firstOrCreate(['name' => 'Camera'], ['category' => 'Photography', 'quantity' => 1]);
        $record = new BorrowingRecord(['equipment_id' => $equipment->equipment_id, 'borrow_date' => '2026-11-20', 'expected_return_date' => '2026-11-22', 'purpose' => 'Event']);
        $record->equipment_name = 'Camera';
        $record->user_id = $this->student->user_id;
        $record->status = $status;
        $record->save();

        return $record;
    }

    public function test_student_cannot_manage_users(): void
    {
        $url = "/users/{$this->admin->user_id}";
        $this->actingAs($this->student);
        $this->get('/users')->assertForbidden();
        $this->get('/users/create')->assertForbidden();
        $this->post('/users', $this->data(['role' => 'Administrator']))->assertForbidden();
        $this->get("$url/edit")->assertForbidden();
        $this->put($url, $this->data())->assertForbidden();
        $this->post("$url/reset-password")->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->get('/dashboard')->assertDontSee('/users');
    }

    public function test_new_user_signs_in_with_temporary_password_and_must_change_it(): void
    {
        $this->actingAs($this->admin)->post('/users', $this->data())->assertRedirect('/users');
        $password = session('temporary')['password'];
        $this->get('/users')->assertOk()->assertSee($password)->assertSee('Aina Rahman');
        $this->get('/users')->assertDontSee($password);
        $this->post('/users', $this->data())->assertSessionHasErrors('matric_staff_no');
        $this->post('/logout');

        $this->post('/login', ['account' => 'D2026001', 'password' => $password]);
        $this->get('/dashboard')->assertRedirect('/password');
        $this->get('/requests/create')->assertRedirect('/password');
        $this->get('/password')->assertOk()->assertSee('temporary password');
        $this->put('/password', ['current_password' => $password, 'password' => 'MyOwnPass1', 'password_confirmation' => 'MyOwnPass1'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();
    }

    public function test_reset_replaces_the_old_password(): void
    {
        $this->actingAs($this->admin)->post("/users/{$this->student->user_id}/reset-password")->assertRedirect('/users');
        $student = $this->student->fresh();
        $this->assertTrue($student->must_change_password);
        $this->assertTrue(Hash::check(session('temporary')['password'], $student->password_hash));
        $this->post("/users/{$this->admin->user_id}/reset-password")->assertStatus(409);
    }

    public function test_deactivated_user_is_signed_out_and_cannot_sign_in(): void
    {
        $this->student->update(['is_active' => false]);
        $this->actingAs($this->student)->get('/dashboard')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/login', ['account' => $this->student->matric_staff_no, 'password' => 'Student@123'])->assertSessionHasErrors('account');
        $this->assertGuest();
    }

    public function test_admin_cannot_lock_themselves_out(): void
    {
        $url = "/users/{$this->admin->user_id}";
        $data = $this->data(['matric_staff_no' => $this->admin->matric_staff_no, 'role' => 'Administrator']);
        $this->actingAs($this->admin);
        $this->put($url, ['role' => 'Student'] + $data)->assertSessionHasErrors('role');
        $this->put($url, ['is_active' => 0] + $data)->assertSessionHasErrors('role');
        $this->delete($url)->assertStatus(409);
        $this->get("$url/edit")->assertOk()->assertDontSee('Reset password');
        $this->put($url, $data)->assertSessionHasNoErrors();
    }

    public function test_borrowing_history_is_protected(): void
    {
        $record = $this->loan('Returned');
        $url = "/users/{$this->student->user_id}";
        $this->actingAs($this->admin);
        $this->delete($url)->assertStatus(409);
        $this->put($url, $this->data(['role' => 'Administrator']))->assertSessionHasErrors('role');
        $this->delete("/equipment/{$record->equipment_id}")->assertStatus(409);
        $this->assertDatabaseCount('borrowing_records', 1);

        $record->delete();
        $this->delete($url)->assertRedirect('/users');
        $this->actingAs(User::factory()->create())->delete("/equipment/{$record->equipment_id}")->assertForbidden();
        $this->actingAs($this->admin)->delete("/equipment/{$record->equipment_id}")->assertRedirect('/equipment');
        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_approved_request_can_be_cancelled_before_collection(): void
    {
        $record = $this->loan('Approved');
        $url = "/requests/{$record->record_id}/cancel";
        $equipment = $record->equipment;
        $this->assertSame(0, $equipment->availableBetween('2026-11-20', '2026-11-22'));

        $this->actingAs(User::factory()->create())->post($url)->assertNotFound();
        $this->actingAs($this->student)->post($url)->assertRedirect("/requests/{$record->record_id}");
        $this->assertDatabaseHas('borrowing_records', ['record_id' => $record->record_id, 'status' => 'Cancelled', 'cancelled_by' => $this->student->user_id]);
        $this->assertSame(1, $equipment->fresh()->availableBetween('2026-11-20', '2026-11-22'));
        $this->get("/requests/{$record->record_id}")->assertOk()->assertSee('Cancelled');
        $this->post($url)->assertStatus(409);

        $this->actingAs($this->student)->post("/requests/{$this->loan('Collected')->record_id}/cancel")->assertStatus(409);
        $this->actingAs($this->admin)->post("/requests/{$this->loan('Approved')->record_id}/cancel")->assertRedirect();
    }

    public function test_first_administrator_is_created_from_the_terminal(): void
    {
        $ask = fn (string $password) => $this->artisan('app:create-admin')
            ->expectsQuestion('Staff No.', 'K1001')->expectsQuestion('Full name', 'Encik Faiz')
            ->expectsQuestion('Password (at least 8 characters, with letters and numbers)', $password)
            ->expectsQuestion('Confirm password', $password);

        $ask('short')->assertFailed()->run();
        $this->assertDatabaseMissing('users', ['matric_staff_no' => 'K1001']);
        $ask('SecurePass1')->assertSuccessful()->run();
        $this->post('/login', ['account' => 'K1001', 'password' => 'SecurePass1'])->assertRedirect('/dashboard');
        $this->get('/users')->assertOk();
    }
}
