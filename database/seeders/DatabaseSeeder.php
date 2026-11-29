<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- บัญชีทดสอบ ----------
        $admin = User::updateOrCreate(
            ['email' => 'admin@uttvc.ac.th'],
            [
                'name' => 'เจ้าหน้าที่งานพัสดุ',
                'password' => 'password123',
                'role' => User::ROLE_ADMIN,
                'department' => 'หน่วยเบิกงานพัสดุ',
                'phone' => '055-411-000',
            ]
        );

        $staff = User::updateOrCreate(
            ['email' => 'staff@uttvc.ac.th'],
            [
                'name' => 'นางสาวสมใจ ใจดี',
                'password' => 'password123',
                'role' => User::ROLE_STAFF,
                'department' => 'สาขาวิชาเทคโนโลยีธุรกิจดิจิทัล',
                'phone' => '081-234-5678',
            ]
        );

        // ---------- ยานพาหนะ ----------
        $vehicles = collect([
            // รถตู้
            ['plate_number' => 'นข 1676 อุตรดิตถ์', 'type' => 'van'],
            ['plate_number' => 'นข 3633 อุตรดิตถ์', 'type' => 'van'],
            // รถกระบะ 4 ประตู
            ['plate_number' => 'กง 2355 อุตรดิตถ์', 'type' => 'pickup4'],
            ['plate_number' => 'กข 8877 อุตรดิตถ์', 'type' => 'pickup4'],
            // รถหกล้อโดยสาร
            ['plate_number' => '40-0068 อุตรดิตถ์', 'type' => 'truck6'],
            // รถกระบะสำหรับขนของ
            ['plate_number' => 'ก 4476 อุตรดิตถ์', 'type' => 'cargo'],
            ['plate_number' => 'บบ 4617 อุตรดิตถ์', 'type' => 'cargo', 'status' => 'repair', 'status_note' => '(ข้อมูลตัวอย่าง) อยู่ระหว่างซ่อมระบบเบรก'],
        ])->map(fn ($v) => Vehicle::updateOrCreate(['plate_number' => $v['plate_number']], $v));

        // ---------- พนักงานขับรถ ----------
        $drivers = collect([
            ['name' => 'นายวสันต์ พิมพ์เอี่ยม'],
            ['name' => 'นายจรุญ มาตัน'],
            ['name' => 'นักการ'],
            ['name' => 'ขับเอง'],
        ])->map(fn ($d) => Driver::updateOrCreate(['name' => $d['name']], $d));

        // ---------- ตัวอย่างรายการจอง ----------
        $samples = [
            [
                'booking_code' => '20251101',
                'user_id' => $staff->id,
                'requester_name' => $staff->name,
                'department' => $staff->department,
                'phone' => $staff->phone,
                'purpose' => 'นำนักเรียนเข้าร่วมการแข่งขันทักษะวิชาชีพระดับภาค',
                'destination' => 'วิทยาลัยเทคนิคพิษณุโลก จ.พิษณุโลก',
                'travel_date' => now()->addDays(3)->toDateString(),
                'depart_time' => '07:00',
                'return_date' => now()->addDays(3)->toDateString(),
                'return_time' => '18:00',
                'passengers' => 10,
                'status' => Booking::STATUS_APPROVED,
                'vehicle_id' => $vehicles[0]->id,
                'driver_id' => $drivers[0]->id,
                'admin_note' => 'กรุณามาถึงจุดขึ้นรถก่อนเวลา 15 นาที',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now()->subDay(),
            ],
            [
                'booking_code' => '20251102',
                'user_id' => $staff->id,
                'requester_name' => $staff->name,
                'department' => $staff->department,
                'phone' => $staff->phone,
                'purpose' => 'ประชุมเครือข่ายอาชีวศึกษาภาคเหนือ',
                'destination' => 'สำนักงานอาชีวศึกษาจังหวัดอุตรดิตถ์',
                'travel_date' => now()->addDays(5)->toDateString(),
                'depart_time' => '08:30',
                'return_date' => now()->addDays(5)->toDateString(),
                'return_time' => '16:30',
                'passengers' => 3,
                'status' => Booking::STATUS_PENDING,
                'vehicle_id' => $vehicles[2]->id, // รถที่ขอใช้ (จองคิวไว้)
            ],
            [
                'booking_code' => '20251103',
                'user_id' => null,
                'requester_name' => 'นายธนากร รักเรียน',
                'department' => 'หน่วยเบิกงานอาชีวศึกษาระบบทวิภาคีและความร่วมมือ',
                'phone' => '086-777-8888',
                'purpose' => 'ศึกษาดูงานสถานประกอบการ',
                'destination' => 'บริษัท ไทยฮอนด้า จ.สุโขทัย',
                'travel_date' => now()->addDays(7)->toDateString(),
                'depart_time' => '06:30',
                'return_date' => now()->addDays(7)->toDateString(),
                'return_time' => '19:00',
                'passengers' => 12,
                'status' => Booking::STATUS_PENDING,
                'vehicle_id' => $vehicles[4]->id, // รถหกล้อโดยสาร
            ],
            [
                'booking_code' => '20251104',
                'user_id' => null,
                'requester_name' => 'นางวรรณา ศรีสุข',
                'department' => 'สาขาวิชาการบัญชี',
                'phone' => '082-999-0000',
                'purpose' => 'รับวัสดุอุปกรณ์การเรียนการสอน',
                'destination' => 'ตัวเมืองอุตรดิตถ์',
                'travel_date' => now()->addDay()->toDateString(),
                'depart_time' => '13:00',
                'return_date' => null,
                'return_time' => '15:00',
                'passengers' => 2,
                'status' => Booking::STATUS_REJECTED,
                'admin_note' => 'รถไม่ว่างในช่วงเวลาดังกล่าว กรุณาเลือกวันใหม่',
                'reviewed_by' => $admin->id,
                'reviewed_at' => now()->subHours(5),
            ],
        ];

        // การจองวันนี้ (สำหรับทดสอบหน้าตารางจองรถ / สถานะรถ)
        $samples[] = [
            'booking_code' => '20251105',
            'user_id' => $staff->id,
            'requester_name' => $staff->name,
            'department' => $staff->department,
            'phone' => $staff->phone,
            'purpose' => 'ติดต่อราชการ ส่งเอกสารโครงการ',
            'destination' => 'ศาลากลางจังหวัดอุตรดิตถ์',
            'travel_date' => now()->toDateString(),
            'depart_time' => '09:00',
            'return_date' => now()->toDateString(),
            'return_time' => '12:00',
            'passengers' => 2,
            'status' => Booking::STATUS_APPROVED,
            'vehicle_id' => $vehicles[1]->id,
            'driver_id' => $drivers[1]->id,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now()->subDay(),
        ];

        foreach ($samples as $data) {
            Booking::updateOrCreate(['booking_code' => $data['booking_code']], $data);
        }
    }
}
