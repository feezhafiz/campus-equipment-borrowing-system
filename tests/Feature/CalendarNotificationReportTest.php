<?php

namespace Tests\Feature;

use App\Models\BorrowingRecord;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CalendarNotificationReportTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $admin;

    private Equipment $camera;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-15 10:00:00');
        $this->student = User::factory()->create();
        $this->admin = User::factory()->create(['role' => 'Administrator']);
        $this->camera = Equipment::create(['name' => 'Camera', 'category' => 'Photography', 'quantity' => 1]);
    }

    private function loan(string $from, string $to, string $status, array $extra = []): BorrowingRecord
    {
        return BorrowingRecord::forceCreate(['equipment_id' => $this->camera->equipment_id, 'equipment_name' => 'Camera', 'user_id' => $this->student->user_id, 'borrow_date' => $from, 'expected_return_date' => $to, 'purpose' => 'Event', 'status' => $status, ...$extra]);
    }

    public function test_calendar_shows_free_units_for_each_day(): void
    {
        $this->loan('2026-11-20', '2026-11-21', 'Approved');
        $url = "/equipment/{$this->camera->equipment_id}";

        $days = collect($this->actingAs($this->student)->get($url)->assertOk()->assertDontSee('Current and upcoming bookings')->viewData('days'))->pluck('free', 'date');
        $this->assertCount(30, $days);
        $this->assertNull($days['2026-11-14']);
        $this->assertSame([1, 0, 0, 1], [$days['2026-11-19'], $days['2026-11-20'], $days['2026-11-21'], $days['2026-11-22']]);

        foreach (['2020-01' => '2026-11', '2099-01' => '2027-05', 'abc' => '2026-11', '2027-02' => '2027-02'] as $asked => $shown) {
            $this->assertSame($shown, $this->get("{$url}?month={$asked}")->assertOk()->viewData('month')->format('Y-m'));
        }
        $this->get("/requests/create?equipment={$this->camera->equipment_id}&from=2026-11-19")->assertOk()->assertSee('value="2026-11-19"', false);

        $this->camera->update(['is_active' => false]);
        $this->get($url)->assertNotFound();
        $this->actingAs($this->admin)->get($url)->assertOk()->assertSee('Current and upcoming bookings');
    }

    public function test_student_is_notified_and_only_sees_own_updates(): void
    {
        $record = $this->loan('2026-11-20', '2026-11-21', 'Pending');
        $this->actingAs($this->admin)->post("/requests/{$record->record_id}/process", ['decision' => 'Approved', 'version' => $record->fresh()->reviewVersion()])->assertRedirect();
        $update = $this->student->notifications()->sole();

        $this->actingAs(User::factory()->create())->get("/notifications/{$update->id}")->assertNotFound();
        $this->get('/notifications')->assertOk()->assertSee('No updates yet');

        $this->actingAs($this->student)->get('/notifications')->assertOk()->assertSee('Your request for Camera was approved.');
        $this->get("/notifications/{$update->id}")->assertRedirect("/requests/{$record->record_id}");
        $this->assertNotNull($update->fresh()->read_at);

        $this->post("/requests/{$record->record_id}/cancel")->assertRedirect();
        $this->assertSame(1, $this->student->notifications()->count());
    }

    public function test_return_records_condition_and_requires_a_note_for_problems(): void
    {
        $record = $this->loan('2026-11-10', '2026-11-16', 'Collected');
        $url = "/requests/{$record->record_id}/return";

        $this->actingAs($this->student)->post($url, ['condition' => 'Good'])->assertForbidden();
        $this->actingAs($this->admin)->post($url)->assertSessionHasErrors('condition');
        $this->post($url, ['condition' => 'Damaged'])->assertSessionHasErrors('return_note');
        $this->assertSame('Collected', $record->fresh()->status);

        $this->post($url, ['condition' => 'Damaged', 'return_note' => 'Cracked lens'])->assertSessionHasNoErrors();
        $this->assertSame(['Returned', 'Damaged'], [$record->fresh()->status, $record->fresh()->return_condition]);
        $this->get("/requests/{$record->record_id}")->assertSee('Cracked lens');
        $this->assertSame(1, $this->student->unreadNotifications()->count());
    }

    public function test_report_totals_and_export(): void
    {
        $this->loan('2026-10-01', '2026-10-03', 'Returned', ['returned_at' => '2026-10-03 16:00:00', 'return_condition' => 'Good']);
        $this->loan('2026-11-01', '2026-11-03', 'Returned', ['returned_at' => '2026-11-05 09:00:00', 'return_condition' => 'Damaged', 'return_note' => '=HYPERLINK("http://x")']);
        $this->loan('2026-11-12', '2026-11-20', 'Collected');
        $this->loan('2026-11-20', '2026-11-21', 'Rejected');
        $this->loan('2025-01-01', '2025-01-02', 'Returned', ['returned_at' => '2025-01-02 09:00:00']);

        $this->actingAs($this->student)->get('/reports')->assertForbidden();
        $this->get('/reports/export')->assertForbidden();

        $page = $this->actingAs($this->admin)->get('/reports')->assertOk();
        $this->assertSame([4, 3, 50, 1], [$page->viewData('total'), $page->viewData('loans'), $page->viewData('onTime'), $page->viewData('problems')->count()]);
        $this->assertSame([0, 0, 0, 0, 1, 2], array_column($page->viewData('months'), 'loans'));

        $csv = $this->get('/reports/export?from=2026-11-01&to=2026-11-30')->assertOk()->streamedContent();
        $this->assertSame(4, count(explode("\n", trim($csv))));
        $this->assertStringContainsString("'=HYPERLINK", $csv);

        $this->get('/reports?from=2026-11-30&to=bad')->assertOk();
        $this->assertSame('2024-11-30', $this->get('/reports?from=1900-01-01&to=2026-11-30')->assertOk()->viewData('from'));
        $this->get('/reports?from=2030-01-01&to=2030-02-01')->assertOk()->assertSee('Nothing was lent in this period');
    }
}
