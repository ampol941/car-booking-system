<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\FleetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

// ---------- หน้าสาธารณะ ----------
Route::get('/', [BookingController::class, 'home'])->name('home');
Route::get('/vehicles', [ScheduleController::class, 'vehicles'])->name('vehicles.status');   // ตรวจสอบสถานะรถ
Route::get('/schedule', [ScheduleController::class, 'schedule'])->name('schedule');          // ตารางจองรถ
Route::get('/status', [BookingController::class, 'status'])->name('status');                 // สถานะการจอง

// ---------- ยืนยันตัวตน ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- บุคลากร (staff) และเจ้าหน้าที่ (admin) จองรถได้ ----------
Route::middleware(['auth', 'role:staff,admin'])->group(function () {
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/availability', [BookingController::class, 'availability'])->name('bookings.availability');
    Route::get('/my-bookings', [BookingController::class, 'mine'])->name('bookings.mine');
});

// ---------- ผู้ดูแลระบบ (admin) ----------
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminBookingController::class, 'index'])->name('dashboard');
    Route::get('/bookings/export', [AdminBookingController::class, 'export'])->name('bookings.export');
    Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('bookings.status');
    Route::patch('/bookings/{booking}/assign', [AdminBookingController::class, 'assign'])->name('bookings.assign');
    Route::delete('/bookings/{booking}', [AdminBookingController::class, 'destroy'])->name('bookings.destroy');

    Route::get('/fleet', [FleetController::class, 'index'])->name('fleet');
    Route::post('/vehicles', [FleetController::class, 'storeVehicle'])->name('vehicles.store');
    Route::patch('/vehicles/{vehicle}/status', [FleetController::class, 'updateVehicleStatus'])->name('vehicles.status');
    Route::delete('/vehicles/{vehicle}', [FleetController::class, 'destroyVehicle'])->name('vehicles.destroy');
    Route::post('/drivers', [FleetController::class, 'storeDriver'])->name('drivers.store');
    Route::patch('/drivers/{driver}/toggle', [FleetController::class, 'toggleDriver'])->name('drivers.toggle');
    Route::delete('/drivers/{driver}', [FleetController::class, 'destroyDriver'])->name('drivers.destroy');
});
