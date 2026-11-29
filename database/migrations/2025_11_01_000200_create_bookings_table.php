<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('booking_code', 20)->unique(); // รหัสการจอง เช่น 20251101
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            // ข้อมูลผู้จอง
            $table->string('requester_name');
            $table->string('department');
            $table->string('phone', 20);

            // รายละเอียดการเดินทาง
            $table->text('purpose');
            $table->string('destination');
            $table->date('travel_date');
            $table->time('depart_time');
            $table->date('return_date')->nullable();
            $table->time('return_time')->nullable();
            $table->unsignedSmallInteger('passengers');
            $table->text('note')->nullable();

            // การอนุมัติ
            $table->string('status', 20)->default('pending')->index(); // pending | approved | rejected
            $table->foreignId('vehicle_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained()->nullOnDelete();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();

            $table->timestamps();

            $table->index('travel_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
