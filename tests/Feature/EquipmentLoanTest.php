<?php

namespace Tests\Feature;

use App\Models\BorrowingRecord;
use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\SampleEquipmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EquipmentLoanTest extends TestCase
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

    private function equipment(int $quantity = 1, array $extra = []): Equipment
    {
        return Equipment::create(['name' => 'Camera', 'category' => 'Photography', 'quantity' => $quantity, ...$extra]);
    }

    private function loan(Equipment $equipment, string $from, string $to, string $status = 'Pending'): BorrowingRecord
    {
        $record = new BorrowingRecord(['equipment_id' => $equipment->equipment_id, 'borrow_date' => $from, 'expected_return_date' => $to, 'purpose' => 'Event']);
        $record->equipment_name = $equipment->name;
        $record->user_id = $this->student->user_id;
        $record->status = $status;
        $record->save();

        return $record;
    }

    private function decide(BorrowingRecord $record, string $decision, array $extra = [])
    {
        return $this->actingAs($this->admin)->post("/requests/{$record->record_id}/process", ['decision' => $decision, 'version' => $record->fresh()->reviewVersion(), ...$extra]);
    }

    public function test_last_unit_cannot_be_approved_twice(): void
    {
        $camera = $this->equipment();
        $first = $this->loan($camera, '2026-11-20', '2026-11-22');
        $second = $this->loan($camera, '2026-11-22', '2026-11-24');
        $later = $this->loan($camera, '2026-11-23', '2026-11-24');

        $this->decide($first, 'Approved')->assertRedirect();
        $this->decide($second, 'Approved')->assertStatus(409)->assertSee('already booked');
        $this->assertSame('Pending', $second->fresh()->status);
        $this->decide($later, 'Approved')->assertRedirect();
    }

    public function test_fully_booked_equipment_cannot_be_requested(): void
    {
        $camera = $this->equipment();
        $this->loan($camera, '2026-11-20', '2026-11-22', 'Approved');
        $data = ['equipment_id' => $camera->equipment_id, 'borrow_date' => '2026-11-21', 'expected_return_date' => '2026-11-25', 'purpose' => 'Event'];

        $this->actingAs($this->student)->post('/requests', $data)->assertSessionHasErrors('equipment_id');
        $this->post('/requests', ['borrow_date' => '2026-11-23'] + $data)->assertSessionHasNoErrors();
    }

    public function test_availability_counts_units_used_at_the_same_time(): void
    {
        $camera = $this->equipment(2);
        $this->loan($camera, '2026-11-16', '2026-11-17', 'Approved');
        $this->loan($camera, '2026-11-19', '2026-11-20', 'Approved');

        // Dua pinjaman berasingan boleh berkongsi unit yang sama.
        $this->assertSame(1, $camera->fresh()->availableBetween('2026-11-15', '2026-11-25'));
        $this->loan($camera, '2026-11-17', '2026-11-19', 'Approved');
        $this->assertSame(0, $camera->fresh()->availableBetween('2026-11-15', '2026-11-25'));
    }

    public function test_overdue_unit_stays_unavailable_until_returned(): void
    {
        $camera = $this->equipment();
        $record = $this->loan($camera, '2026-11-10', '2026-11-12', 'Collected');

        $this->assertSame(0, $camera->fresh()->availableBetween('2026-12-01', '2026-12-02'));
        $this->actingAs($this->student)->get('/dashboard')->assertOk()->assertSee('1 overdue item');
        $this->get('/requests?status=Overdue')->assertOk()->assertSee('#'.$record->record_id);

        $this->actingAs($this->admin)->post("/requests/{$record->record_id}/return", ['condition' => 'Good'])->assertRedirect();
        $this->assertSame(1, $camera->fresh()->availableBetween('2026-12-01', '2026-12-02'));
        $this->get("/requests/{$record->record_id}")->assertOk()->assertSee('Returned');
    }

    public function test_collection_and_return_follow_the_correct_order(): void
    {
        $record = $this->loan($this->equipment(), '2026-11-16', '2026-11-18', 'Approved');
        $url = "/requests/{$record->record_id}";

        $this->actingAs($this->student)->post("$url/collect")->assertForbidden();
        $this->actingAs($this->admin)->post("$url/collect")->assertStatus(409);
        $this->travelTo('2026-11-16 09:00:00');
        $this->post("$url/return", ['condition' => 'Good'])->assertStatus(409);
        $this->post("$url/collect")->assertRedirect($url);
        $this->assertNotNull($record->fresh()->collected_at);
        $this->post("$url/collect")->assertStatus(409);
        $this->actingAs($this->student)->post("$url/return", ['condition' => 'Good'])->assertForbidden();
        $this->actingAs($this->admin)->post("$url/return", ['condition' => 'Good'])->assertRedirect($url);
        $this->assertSame('Returned', $record->fresh()->status);
    }

    public function test_rejection_needs_a_reason_shown_to_the_student(): void
    {
        $record = $this->loan($this->equipment(), '2026-11-20', '2026-11-22');

        $this->decide($record, 'Rejected')->assertSessionHasErrors('admin_remark');
        $this->decide($record, 'Rejected', ['admin_remark' => 'Under repair'])->assertRedirect();
        $this->actingAs($this->student)->get("/requests/{$record->record_id}")->assertOk()->assertSee('Under repair');
    }

    public function test_expired_or_withdrawn_equipment_cannot_be_approved(): void
    {
        $camera = $this->equipment();
        $expired = $this->loan($camera, '2026-11-01', '2026-11-03');
        $this->decide($expired, 'Approved')->assertStatus(409)->assertSee('already passed');

        $pending = $this->loan($camera, '2026-11-20', '2026-11-22');
        $camera->update(['is_active' => false]);
        $this->decide($pending, 'Approved')->assertStatus(409)->assertSee('not available for borrowing');
    }

    public function test_only_admin_manages_equipment(): void
    {
        $camera = $this->equipment();
        $data = ['name' => 'Tripod', 'category' => 'Photography', 'quantity' => 3, 'is_active' => 1];

        $this->actingAs($this->student)->get('/equipment')->assertOk()->assertSee('Camera');
        $this->get('/equipment/create')->assertForbidden();
        $this->post('/equipment', $data)->assertForbidden();
        $this->put("/equipment/{$camera->equipment_id}", $data)->assertForbidden();

        $this->actingAs($this->admin)->get('/equipment/create')->assertOk();
        $this->post('/equipment', $data)->assertRedirect('/equipment');
        $this->post('/equipment', $data)->assertSessionHasErrors('name');
        $this->get("/equipment/{$camera->equipment_id}/edit")->assertOk();
        $this->put("/equipment/{$camera->equipment_id}", ['name' => 'Camera', 'is_active' => 0] + $data)->assertRedirect('/equipment');
        $this->actingAs($this->student)->get('/equipment')->assertDontSee('Request Camera');
    }

    public function test_quantity_cannot_drop_below_booked_units(): void
    {
        $camera = $this->equipment(3);
        $this->loan($camera, '2026-11-20', '2026-11-22', 'Approved');
        $this->loan($camera, '2026-11-20', '2026-11-22', 'Approved');
        $data = ['name' => 'Camera', 'category' => 'Photography', 'is_active' => 1];

        $this->actingAs($this->admin)->put("/equipment/{$camera->equipment_id}", $data + ['quantity' => 1])->assertSessionHasErrors('quantity');
        $this->put("/equipment/{$camera->equipment_id}", $data + ['quantity' => 2])->assertSessionHasNoErrors();
    }

    public function test_request_list_can_be_searched_filtered_and_paged(): void
    {
        $camera = $this->equipment();
        for ($i = 0; $i < 12; $i++) {
            $this->loan($camera, '2026-11-20', '2026-11-22');
        }
        $this->actingAs($this->admin)->get('/requests')->assertOk()->assertSee('1&ndash;10 of 12', false);
        $this->get('/requests?page=2')->assertSee('11&ndash;12 of 12', false);
        $this->get('/requests?q='.$this->student->matric_staff_no)->assertSee('of 12');
        $this->get('/requests?q=nothing')->assertSee('No matching requests');
        $this->get('/requests?status=Returned')->assertSee('No matching requests');
        $this->get('/requests?status=bad&q[]=x')->assertOk()->assertSee('of 12');
    }

    public function test_request_form_can_check_availability(): void
    {
        $camera = $this->equipment(2);
        $this->loan($camera, '2026-11-20', '2026-11-22', 'Approved');
        $url = "/equipment/{$camera->equipment_id}/availability";

        $this->getJson("$url?from=2026-11-20&to=2026-11-21")->assertUnauthorized();
        $this->actingAs($this->student)->getJson("$url?from=2026-11-20&to=2026-11-21")->assertExactJson(['available' => 1, 'quantity' => 2]);
        $this->getJson("$url?from=2026-11-21&to=2026-11-20")->assertUnprocessable();
        $camera->update(['is_active' => false]);
        $this->getJson("$url?from=2026-11-20&to=2026-11-21")->assertNotFound();
    }

    public function test_loans_show_time_left(): void
    {
        $camera = $this->equipment(4);
        $expected = ['2026-11-13' => '2 days late', '2026-11-14' => '1 day late', '2026-11-15' => 'Due today', '2026-11-16' => 'Due tomorrow', '2026-11-18' => 'Due in 3 days'];
        foreach ($expected as $date => $text) {
            $this->assertSame($text, $this->loan($camera, '2026-11-10', $date, 'Collected')->dueText());
        }
        $this->assertNull($this->loan($camera, '2026-11-20', '2026-11-22', 'Approved')->dueText());
    }

    public function test_admin_can_add_replace_and_remove_a_picture(): void
    {
        $disk = Storage::fake('uploads');
        $data = ['name' => 'Camera', 'category' => 'Photography', 'quantity' => 1, 'is_active' => 1];
        $this->actingAs($this->admin);

        foreach ([UploadedFile::fake()->create('page.php', 5, 'image/png'), UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'), UploadedFile::fake()->image('big.jpg')->size(2049)] as $bad) {
            $this->post('/equipment', $data + ['image' => $bad])->assertSessionHasErrors('image');
        }
        $this->post('/equipment', $data + ['image' => UploadedFile::fake()->image('a.jpg', 40, 26)])->assertSessionHasNoErrors();
        $camera = Equipment::firstOrFail();
        $first = $camera->image_path;
        $disk->assertExists(Str::after($first, 'uploads/'));
        $this->actingAs($this->student)->get('/equipment')->assertOk()->assertSee($first);

        $url = "/equipment/{$camera->equipment_id}";
        $this->actingAs($this->admin)->put($url, $data)->assertSessionHasNoErrors();
        $this->assertSame($first, $camera->fresh()->image_path);

        $this->put($url, $data + ['image' => UploadedFile::fake()->image('b.png', 40, 26)])->assertSessionHasNoErrors();
        $second = $camera->fresh()->image_path;
        $disk->assertMissing(Str::after($first, 'uploads/'));
        $disk->assertExists(Str::after($second, 'uploads/'));

        $this->put($url, $data + ['remove_image' => 1])->assertSessionHasNoErrors();
        $this->assertNull($camera->fresh()->image_path);
        $disk->assertMissing(Str::after($second, 'uploads/'));
    }

    public function test_sample_equipment_has_pictures_and_keeps_existing_items(): void
    {
        Equipment::create(['name' => 'Laptop', 'category' => 'Computing', 'quantity' => 99]);
        $this->seed(SampleEquipmentSeeder::class);

        $this->assertSame(16, Equipment::count());
        $this->assertSame(99, Equipment::firstWhere('name', 'Laptop')->quantity);
        foreach (Equipment::whereNotNull('image_path')->get() as $item) {
            $this->assertFileExists(public_path($item->image_path));
        }
    }
}
