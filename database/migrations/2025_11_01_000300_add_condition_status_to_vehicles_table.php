<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * เปลี่ยนสถานะรถจาก is_active (เปิด/ปิดใช้งาน) เป็นสภาพรถ: normal (ปกติ) | repair (ชำรุด/ซ่อมอยู่)
 * พร้อมหมายเหตุอาการ — ไม่ลบข้อมูลเดิม
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('status', 20)->default('normal')->after('type');
            $table->string('status_note')->nullable()->after('status');
        });

        DB::table('vehicles')->where('is_active', false)->update(['status' => 'repair']);

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
        });

        DB::table('vehicles')->where('status', 'repair')->update(['is_active' => false]);

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropColumn(['status', 'status_note']);
        });
    }
};
