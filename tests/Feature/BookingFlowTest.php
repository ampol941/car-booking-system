<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): User
    {
        return User::where('email', 'admin@uttvc.ac.th')->first();
    }

    private function staff(): User
    {
        return User::where('email', 'staff@uttvc.ac.th')->first();
    }

    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('จองง่าย สะดวก รวดเร็ว')->assertSee('เริ่มจองรถ');
        $this->get('/login')->assertOk();
        $this->get('/status?code=20251101')->assertOk()->assertSee('20251101')->assertSee('อนุมัติ');
        $this->get('/status?code=99999999')->assertOk()->assertSee('ไม่พบข้อมูลรหัสการจอง');
    }

    public function test_seeded_accounts_can_log_in(): void
    {
        $this->post('/login', ['email' => 'admin@uttvc.ac.th', 'password' => 'password123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post('/logout');

        $this->post('/login', ['email' => 'staff@uttvc.ac.th', 'password' => 'password123'])
            ->assertRedirect(route('bookings.create'));
    }

    public function test_guest_is_redirected_to_login_when_booking(): void
    {
        $this->get('/bookings/create')->assertRedirect('/login');
    }

    public function test_staff_can_book_and_see_history(): void
    {
        $this->actingAs($this->staff());

        $this->get('/bookings/create')->assertOk();

        $res = $this->post('/bookings', [
            'requester_name' => 'ทดสอบ ระบบ',
            'department' => 'หน่วยเบิกงานพัสดุ',
            'phone' => '0812345678',
            'purpose' => 'ทดสอบการจอง',
            'destination' => 'จ.พิษณุโลก',
            'travel_date' => now()->addDays(2)->toDateString(),
            'depart_time' => '08:00',
            'passengers' => 5,
            'vehicle_id' => 2,
        ]);

        $booking = Booking::where('purpose', 'ทดสอบการจอง')->firstOrFail();
        $res->assertRedirect(route('status', ['code' => $booking->booking_code]));
        $this->assertSame('pending', $booking->status);
        $this->assertStringStartsWith(now()->format('Ym'), $booking->booking_code);

        $this->get('/my-bookings')->assertOk()->assertSee($booking->booking_code);
    }

    public function test_staff_cannot_access_admin(): void
    {
        $this->actingAs($this->staff())->get('/admin')->assertForbidden();
    }

    public function test_admin_can_search_change_status_assign_delete_and_export(): void
    {
        $this->actingAs($this->admin());
        $booking = Booking::where('booking_code', '20251102')->first();

        $this->get('/admin?q=20251103')->assertOk()->assertSee('20251103')->assertDontSee('20251104');

        $this->patch("/admin/bookings/{$booking->id}/status", ['status' => 'rejected'])->assertRedirect();
        $this->assertSame('rejected', $booking->fresh()->status);

        $this->patch("/admin/bookings/{$booking->id}/assign", ['vehicle_id' => 1, 'driver_id' => 1, 'approve' => 1])->assertRedirect();
        $fresh = $booking->fresh();
        $this->assertSame('approved', $fresh->status);
        $this->assertSame(1, $fresh->vehicle_id);

        $this->get("/admin/bookings/{$booking->id}")->assertOk();
        $this->get('/admin/fleet')->assertOk();

        $this->get('/admin/bookings/export')->assertOk()->assertDownload();

        $this->delete("/admin/bookings/{$booking->id}")->assertRedirect(route('admin.dashboard'));
        $this->assertNull($booking->fresh());
    }

    public function test_admin_can_add_van_with_plate_only(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/vehicles', ['plate_number' => 'นค 1111 อุตรดิตถ์', 'type' => 'van'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('vehicles', ['plate_number' => 'นค 1111 อุตรดิตถ์', 'type' => 'van']);
        $this->assertSame(3, \App\Models\Vehicle::where('type', 'van')->count());
        $this->assertSame('รถตู้ (นค 1111 อุตรดิตถ์)', \App\Models\Vehicle::where('plate_number', 'นค 1111 อุตรดิตถ์')->first()->label());
    }

    public function test_vehicle_status_page_shows_plates_condition_and_today_usage(): void
    {
        $this->get('/vehicles')->assertOk()
            ->assertSee('นข 1676 อุตรดิตถ์')
            ->assertSee('ปกติ พร้อมใช้งาน')
            ->assertSee('ชำรุด/ซ่อมอยู่')           // บบ 4617 เป็นรถซ่อม (ข้อมูลตัวอย่าง)
            ->assertSee('ศาลากลางจังหวัดอุตรดิตถ์');  // ภารกิจวันนี้ของ นข 3633
    }

    public function test_schedule_shows_todays_bookings_and_hides_rejected(): void
    {
        $this->get('/schedule')->assertOk()->assertSee('20251105')->assertDontSee('20251104');

        $tomorrow = now()->addDay()->toDateString();   // 20251104 (ไม่อนุมัติ) เดินทางพรุ่งนี้
        $this->get('/schedule?date='.$tomorrow)->assertOk()->assertDontSee('20251104');

        $this->get('/schedule?date='.now()->addDays(3)->toDateString())->assertOk()->assertSee('20251101');
        $this->get('/schedule?date=not-a-date')->assertOk()->assertSee('20251105'); // วันที่ผิด → กลับเป็นวันนี้
    }

    public function test_multi_day_trip_appears_on_every_day(): void
    {
        Booking::where('booking_code', '20251102')->update([
            'travel_date' => now()->addDays(10)->toDateString(),
            'return_date' => now()->addDays(12)->toDateString(),
        ]);

        foreach ([10, 11, 12] as $d) {
            $this->get('/schedule?date='.now()->addDays($d)->toDateString())->assertSee('20251102');
        }
        $this->get('/schedule?date='.now()->addDays(13)->toDateString())->assertDontSee('20251102');
    }

    public function test_admin_can_report_repair_and_repair_vehicle_cannot_be_assigned(): void
    {
        $this->actingAs($this->admin());
        $van = \App\Models\Vehicle::where('plate_number', 'นข 1676 อุตรดิตถ์')->first();

        $this->patch("/admin/vehicles/{$van->id}/status", ['status' => 'repair', 'status_note' => 'แอร์เสีย'])->assertRedirect();
        $this->assertTrue($van->fresh()->isUnderRepair());
        $this->assertSame('แอร์เสีย', $van->fresh()->status_note);

        $pending = Booking::where('booking_code', '20251102')->first();
        $this->patch("/admin/bookings/{$pending->id}/assign", ['vehicle_id' => $van->id])->assertSessionHasErrors('vehicle_id');

        $this->patch("/admin/vehicles/{$van->id}/status", ['status' => 'normal'])->assertRedirect();
        $this->assertFalse($van->fresh()->isUnderRepair());
        $this->assertNull($van->fresh()->status_note);
        $this->patch("/admin/bookings/{$pending->id}/assign", ['vehicle_id' => $van->id])->assertSessionHasNoErrors();
    }

    public function test_staff_cannot_change_vehicle_status(): void
    {
        $this->actingAs($this->staff())->patch('/admin/vehicles/1/status', ['status' => 'repair'])->assertForbidden();
    }

    // ---------- คิวรถ ----------

    private function bookingPayload(array $override = []): array
    {
        return array_merge([
            'requester_name' => 'ทดสอบ คิว', 'department' => 'สาขาวิชาการบัญชี', 'phone' => '0811111111',
            'purpose' => 'ทดสอบคิว', 'destination' => 'อุตรดิตถ์',
            'travel_date' => now()->addDays(20)->toDateString(), 'depart_time' => '08:00', 'passengers' => 3,
            'vehicle_id' => 1,
        ], $override);
    }

    public function test_vehicle_is_required_when_booking(): void
    {
        $this->actingAs($this->staff())
            ->post('/bookings', $this->bookingPayload(['vehicle_id' => null]))
            ->assertSessionHasErrors('vehicle_id');
    }

    public function test_cannot_book_vehicle_already_queued_that_day_but_can_after_rejection(): void
    {
        $this->actingAs($this->staff());
        $this->post('/bookings', $this->bookingPayload())->assertSessionHasNoErrors();

        // คันเดียวกัน วันเดียวกัน → ไม่ได้ (คิวรออนุมัติก็นับ)
        $this->post('/bookings', $this->bookingPayload(['purpose' => 'ซ้ำ']))->assertSessionHasErrors('vehicle_id');
        // คันอื่น วันเดียวกัน → ได้
        $this->post('/bookings', $this->bookingPayload(['purpose' => 'คันอื่น', 'vehicle_id' => 2]))->assertSessionHasNoErrors();
        // ทริปหลายวันที่คร่อมวันนั้น → ไม่ได้
        $this->post('/bookings', $this->bookingPayload([
            'purpose' => 'คร่อม', 'travel_date' => now()->addDays(19)->toDateString(), 'return_date' => now()->addDays(21)->toDateString(),
        ]))->assertSessionHasErrors('vehicle_id');

        // เจ้าหน้าที่ไม่อนุมัติ → คิวว่าง จองใหม่ได้
        Booking::where('purpose', 'ทดสอบคิว')->update(['status' => 'rejected']);
        $this->post('/bookings', $this->bookingPayload(['purpose' => 'จองใหม่']))->assertSessionHasNoErrors();
    }

    public function test_department_must_come_from_dropdown_list(): void
    {
        $this->actingAs($this->staff());
        $this->post('/bookings', $this->bookingPayload(['department' => 'แผนกที่ไม่มีจริง']))->assertSessionHasErrors('department');
        $this->post('/bookings', $this->bookingPayload(['department' => 'หน่วยเบิกงานสวนพฤกษศาสตร์โรงเรียน']))->assertSessionHasNoErrors();

        $html = $this->get('/bookings/create')->assertOk()->getContent();
        $this->assertStringContainsString('<optgroup label="1. ฝ่ายบริหารทรัพยากร">', $html);
        $this->assertStringContainsString('สาขาวิชาการท่องเที่ยว', $html);
        $this->assertMatchesRegularExpression('/value="สาขาวิชาเทคโนโลยีธุรกิจดิจิทัล"\s+selected/', $html); // ค่าเริ่มต้นจากโปรไฟล์
    }

    public function test_cannot_book_vehicle_under_repair(): void
    {
        $repair = \App\Models\Vehicle::where('status', 'repair')->first();   // บบ 4617
        $this->actingAs($this->staff())
            ->post('/bookings', $this->bookingPayload(['vehicle_id' => $repair->id]))
            ->assertSessionHasErrors('vehicle_id');
    }

    public function test_availability_picker_marks_free_busy_and_repair(): void
    {
        $this->actingAs($this->staff());
        $today = now()->toDateString();   // 20251105 ใช้ นข 3633 วันนี้

        $html = $this->get('/bookings/availability?start='.$today)->assertOk()->getContent();
        $this->assertStringContainsString('คิว 20251105', $html);
        $this->assertStringContainsString('ชำรุด/ซ่อมอยู่', $html);
        $this->assertStringContainsString('ว่าง · สภาพปกติ', $html);
        $this->assertMatchesRegularExpression('/value="2"[^>]*disabled/', $html);   // นข 3633 มีคิว → เลือกไม่ได้
        $this->assertDoesNotMatchRegularExpression('/value="1"[^>]*disabled/', $html);

        $this->get('/bookings/availability')->assertOk()->assertSee('กรุณาเลือก');
    }

    public function test_schedule_grid_links_free_cells_to_prefilled_booking_form(): void
    {
        $today = now()->toDateString();
        $res = $this->get('/schedule')->assertOk();
        $res->assertSee('20251105', false);   // ลิงก์คิวของวันนี้
        $res->assertSee(e(route('bookings.create', ['date' => $today, 'vehicle' => 1])), false);
        $res->assertDontSee(e(route('bookings.create', ['date' => $today, 'vehicle' => 2])), false); // มีคิวแล้ว

        $html = $this->actingAs($this->staff())
            ->get('/bookings/create?date='.$today.'&vehicle=1')
            ->assertOk()
            ->assertSee('value="'.$today.'"', false)
            ->getContent();
        $this->assertMatchesRegularExpression('/name="vehicle_id" value="1"[^>]*\\bchecked\\b/s', $html);
    }
}
