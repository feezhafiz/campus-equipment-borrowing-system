<?php

namespace Tests\Feature;

use App\Models\BorrowingRecord;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceImprovementsTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $admin;

    private Equipment $camera;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-15 10:00:00');
        $this->student = User::factory()->create(['matric_staff_no' => 'NONAME01']);
        $this->admin = User::factory()->create(['role' => 'Administrator', 'name' => 'Admin Person']);
        $this->camera = Equipment::create(['name' => 'Camera', 'category' => 'Photography', 'quantity' => 3]);
    }

    private function loan(string $status, string $to = '2026-11-22', ?User $user = null): BorrowingRecord
    {
        return BorrowingRecord::forceCreate(['equipment_id' => $this->camera->equipment_id, 'equipment_name' => 'Camera', 'user_id' => ($user ?? $this->student)->user_id, 'borrow_date' => '2026-11-10', 'expected_return_date' => $to, 'purpose' => 'Event', 'status' => $status]);
    }

    public function test_status_tabs_show_counts_and_filter(): void
    {
        $this->loan('Pending');
        $this->loan('Pending');
        $this->loan('Collected', '2026-11-12');
        $this->loan('Returned');

        $page = $this->actingAs($this->admin)->get('/requests')->assertOk();
        $this->assertEquals(['Pending' => 2, 'Collected' => 1, 'Returned' => 1, 'Overdue' => 1], $page->viewData('counts'));
        $page->assertSee('aria-label="Filter by status"', false)->assertSee('<span class="tab-count">2</span>', false);

        $this->get('/requests?status=Pending')->assertOk()->assertSee('aria-current="page"', false)->assertViewHas('records', fn ($records) => $records->total() === 2);
        $this->get('/requests?status=Overdue&q=Camera')->assertOk()->assertSee('name="status" value="Overdue"', false);
        $this->get('/requests?q=Nothing')->assertOk()->assertViewHas('counts', ['Overdue' => 0]);
    }

    public function test_account_without_name_shows_its_id_once(): void
    {
        $record = $this->loan('Pending');

        $review = $this->actingAs($this->admin)->get("/requests/{$record->record_id}/review")->assertOk();
        $review->assertSee('<p class="ticket-borrower">NONAME01</p>', false)->assertDontSee('(NONAME01)');

        $this->get('/users')->assertOk()->assertSee('No name on file');
    }

    public function test_approve_asks_for_confirmation(): void
    {
        $record = $this->loan('Pending');

        $this->actingAs($this->admin)->get("/requests/{$record->record_id}/review")
            ->assertSee('data-confirm="Approve request #'.$record->record_id.'?"', false);
    }

    public function test_new_student_dashboard_leads_to_equipment(): void
    {
        $this->actingAs($this->student)->get('/dashboard')->assertOk()
            ->assertSee('Borrow your first item')
            ->assertDontSee('Waiting for approval')
            ->assertDontSee('New request');

        $this->loan('Pending');
        $this->get('/dashboard')->assertOk()->assertSee('Waiting for approval')->assertSee('New request')->assertDontSee('Borrow your first item');
    }

    public function test_request_page_shows_loan_ticket_with_next_step(): void
    {
        $approved = BorrowingRecord::forceCreate(['equipment_id' => $this->camera->equipment_id, 'equipment_name' => 'Camera', 'user_id' => $this->student->user_id, 'borrow_date' => '2026-11-20', 'expected_return_date' => '2026-11-22', 'purpose' => 'Event', 'status' => 'Approved', 'processed_at' => '2026-11-15 09:00:00', 'processed_by' => $this->admin->user_id]);
        $late = $this->loan('Collected', '2026-11-12');

        $this->actingAs($this->student)->get("/requests/{$approved->record_id}")->assertOk()
            ->assertSee('ticket ticket-approved', false)
            ->assertSee('Collect from 20 Nov')
            ->assertSee('3 days')
            ->assertSee('Approved by')
            ->assertDontSee('ticket-borrower', false);

        $this->get("/requests/{$late->record_id}")->assertOk()->assertSee('ticket ticket-overdue', false)->assertSee('3 days late');
        $this->actingAs($this->admin)->get("/requests/{$approved->record_id}")->assertSee('<p class="ticket-borrower">NONAME01</p>', false);
    }

    public function test_student_dashboard_shows_open_loans_as_tickets_and_closed_as_history(): void
    {
        $this->loan('Collected');
        $this->loan('Returned');

        $page = $this->actingAs($this->student)->get('/dashboard')->assertOk()->assertSee('Your loans')->assertSee('History');
        $this->assertSame(1, $page->viewData('tickets')->count());
        $this->assertSame(1, $page->viewData('history')->count());
    }

    public function test_short_availability_is_marked(): void
    {
        $this->loan('Collected', '2026-11-20');
        $this->loan('Collected', '2026-11-20');

        $this->actingAs($this->admin)->get('/equipment')->assertOk()->assertSee('stock short', false);
    }

    public function test_request_form_links_to_the_selected_items_calendar(): void
    {
        $this->actingAs($this->student)->get("/requests/create?equipment={$this->camera->equipment_id}")->assertOk()
            ->assertSee(route('equipment.show', $this->camera), false)
            ->assertSee('See which dates are free')
            ->assertSee('id="return_date_error"', false);
    }
}
