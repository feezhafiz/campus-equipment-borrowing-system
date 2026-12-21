<?php

namespace Tests\Feature;

use App\Models\BorrowingRecord;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BorrowingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Equipment $projector;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-15 10:00:00');
        $this->projector = Equipment::create(['name' => 'Projector', 'category' => 'Presentation', 'quantity' => 10]);
    }

    private function account(string $name = 'student', string $role = 'Student'): User
    {
        return User::create(['matric_staff_no' => $name, 'password_hash' => Hash::make('Demo@123'), 'role' => $role]);
    }

    private function details(): array
    {
        return ['equipment_id' => $this->projector->equipment_id, 'borrow_date' => '2026-11-20', 'expected_return_date' => '2026-11-22', 'purpose' => 'Presentation'];
    }

    private function record(User $user, string $status = 'Pending'): BorrowingRecord
    {
        $record = new BorrowingRecord($this->details());
        $record->equipment_name = 'Projector';
        $record->user_id = $user->user_id;
        $record->status = $status;
        $record->save();

        return $record;
    }

    public function test_login_and_logout(): void
    {
        $user = $this->account();
        $this->get('/dashboard')->assertRedirect('/');
        $this->post('/login', ['account' => 'student', 'password' => 'wrong'])->assertSessionHasErrors('account');
        $this->post('/login', ['account' => 'student', 'password' => 'Demo@123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->get('/dashboard')->assertOk()->assertSee('Borrow your first item')->assertDontSee('@include');
        $this->get('/requests/create')->assertOk()->assertSee('id="equipment_id"', false)->assertSee('id="purpose"', false)->assertDontSee('@include');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_create_ignores_forged_owner_and_status(): void
    {
        $user = $this->account();
        $this->actingAs($user)->post('/requests', $this->details() + ['user_id' => 999, 'status' => 'Approved', 'equipment_name' => 'Forged'])->assertRedirect('/requests/1');
        $this->assertDatabaseHas('borrowing_records', ['user_id' => $user->user_id, 'status' => 'Pending', 'equipment_name' => 'Projector']);
    }

    public function test_invalid_requests_are_not_saved(): void
    {
        $user = $this->account();
        $this->actingAs($user);
        foreach ([['expected_return_date' => '2026-11-19'], ['borrow_date' => '2026-02-30'], ['purpose' => ' '], ['equipment_id' => 999], ['borrow_date' => '2026-11-14'], ['expected_return_date' => '2026-12-05']] as $change) {
            $this->post('/requests', array_replace($this->details(), $change))->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('borrowing_records', 0);
    }

    public function test_student_only_sees_own_records_and_html_is_escaped(): void
    {
        $first = $this->account('one');
        $second = $this->account('two');
        $own = $this->record($first);
        $own->purpose = '<script>alert(1)</script>';
        $own->save();
        $other = $this->record($second);
        $other->equipment_name = 'PRIVATE-EQUIPMENT';
        $other->save();
        $this->actingAs($first)->get('/dashboard')->assertOk()->assertDontSee('PRIVATE-EQUIPMENT');
        $this->get('/requests')->assertOk()->assertDontSee('PRIVATE-EQUIPMENT');
        $this->get('/requests/'.$other->record_id)->assertNotFound();
        $this->get('/requests/'.$own->record_id)->assertOk()->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('PRIVATE-EQUIPMENT');
    }

    public function test_owner_can_edit_then_delete_pending_record(): void
    {
        $user = $this->account();
        $record = $this->record($user);
        $this->actingAs($user);
        $this->get('/requests/'.$record->record_id.'/edit')->assertOk()->assertSee('Projector');
        $data = array_replace($this->details(), ['purpose' => 'Updated', 'status' => 'Approved', 'user_id' => 999]);
        $this->put('/requests/'.$record->record_id, $data)->assertRedirect('/requests/'.$record->record_id);
        $this->assertDatabaseHas('borrowing_records', ['record_id' => $record->record_id, 'purpose' => 'Updated', 'status' => 'Pending', 'user_id' => $user->user_id]);
        $this->get('/requests/'.$record->record_id.'/delete')->assertOk();
        $this->assertDatabaseCount('borrowing_records', 1);
        $this->delete('/requests/'.$record->record_id)->assertRedirect('/requests');
        $this->assertDatabaseCount('borrowing_records', 0);
    }

    public function test_other_student_cannot_access_or_modify_record(): void
    {
        $one = $this->account('one');
        $two = $this->account('two');
        $record = $this->record($one);
        $this->actingAs($two);
        $this->get('/requests/'.$record->record_id.'/edit')->assertNotFound();
        $this->put('/requests/'.$record->record_id, $this->details())->assertNotFound();
        $this->delete('/requests/'.$record->record_id)->assertNotFound();
        $this->assertDatabaseCount('borrowing_records', 1);
    }

    public function test_admin_can_approve_and_reject_once(): void
    {
        $student = $this->account();
        $admin = $this->account('admin', 'Administrator');
        $this->actingAs($admin);
        foreach (['Approved', 'Rejected'] as $decision) {
            $record = $this->record($student);
            $this->get('/requests/'.$record->record_id.'/review')->assertOk()->assertSee('Projector');
            $this->post('/requests/'.$record->record_id.'/process', ['version' => $record->reviewVersion(), 'decision' => $decision, 'admin_remark' => 'Noted'])->assertRedirect('/requests/'.$record->record_id);
            $this->assertDatabaseHas('borrowing_records', ['record_id' => $record->record_id, 'status' => $decision, 'admin_remark' => 'Noted', 'processed_by' => $admin->user_id]);
            $this->post('/requests/'.$record->record_id.'/process', ['version' => $record->reviewVersion(), 'decision' => 'Approved'])->assertStatus(409);
        }
        $this->get('/dashboard')->assertOk()->assertSee('Nothing to review');
    }

    public function test_processed_records_are_locked_for_student(): void
    {
        $user = $this->account();
        $this->actingAs($user);
        foreach (['Approved', 'Rejected'] as $status) {
            $record = $this->record($user, $status);
            $this->get('/requests/'.$record->record_id.'/edit')->assertStatus(409);
            $this->put('/requests/'.$record->record_id, $this->details())->assertStatus(409);
            $this->delete('/requests/'.$record->record_id)->assertStatus(409);
        }
        $this->assertDatabaseCount('borrowing_records', 2);
    }

    public function test_student_cannot_process_and_admin_cannot_create(): void
    {
        $student = $this->account();
        $admin = $this->account('admin', 'Administrator');
        $record = $this->record($student);
        $this->actingAs($student)->get('/requests/'.$record->record_id.'/review')->assertForbidden();
        $this->post('/requests/'.$record->record_id.'/process', ['decision' => 'Approved', 'version' => $record->reviewVersion()])->assertForbidden();
        $this->actingAs($admin)->post('/requests', $this->details())->assertForbidden();
        $this->get('/requests/'.$record->record_id.'/edit')->assertForbidden();
    }

    public function test_review_detects_student_changes_and_invalid_decisions(): void
    {
        $student = $this->account();
        $admin = $this->account('admin', 'Administrator');
        $record = $this->record($student);
        $version = $record->reviewVersion();
        $record->purpose = 'Updated by student';
        $record->save();
        $this->actingAs($admin);
        $this->post('/requests/'.$record->record_id.'/process', ['decision' => 'Pending', 'version' => $version])->assertSessionHasErrors('decision');
        $this->post('/requests/'.$record->record_id.'/process', ['decision' => 'Approved', 'version' => $version])->assertStatus(409)->assertSee('Updated by student');
        $this->assertDatabaseHas('borrowing_records', ['record_id' => $record->record_id, 'status' => 'Pending']);
        $this->post('/requests/'.$record->record_id.'/process', ['decision' => 'Rejected', 'version' => $record->fresh()->reviewVersion(), 'admin_remark' => 'No'])->assertRedirect('/requests/'.$record->record_id);
    }
}
