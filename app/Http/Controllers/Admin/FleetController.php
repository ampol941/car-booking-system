<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Driver;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** จัดการข้อมูลรถและพนักงานขับรถ */
class FleetController extends Controller
{
    public function index(): View
    {
        return view('admin.fleet', [
            'vehicles' => Vehicle::withCount('bookings')->ordered()->get(),
            'drivers' => Driver::withCount('bookings')->orderBy('id')->get(),
            'types' => Vehicle::TYPES,
        ]);
    }

    public function storeVehicle(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'plate_number' => ['required', 'string', 'max:50', 'unique:vehicles,plate_number'],
            'type' => ['required', Rule::in(array_keys(Vehicle::TYPES))],
        ]);

        Vehicle::create($data);

        return back()->with('success', 'เพิ่มข้อมูลรถเรียบร้อยแล้ว');
    }

    /** แจ้งซ่อม / ซ่อมเสร็จ */
    public function updateVehicleStatus(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Vehicle::STATUSES))],
            'status_note' => ['nullable', 'string', 'max:255'],
        ]);

        $vehicle->update([
            'status' => $data['status'],
            'status_note' => $data['status'] === Vehicle::STATUS_REPAIR ? ($data['status_note'] ?? null) : null,
        ]);

        return back()->with('success', "บันทึกสถานะรถ {$vehicle->plate_number} เป็น \"{$vehicle->statusLabel()}\" แล้ว");
    }

    public function destroyVehicle(Vehicle $vehicle): RedirectResponse
    {
        $vehicle->delete();

        return back()->with('success', 'ลบข้อมูลรถเรียบร้อยแล้ว');
    }

    public function storeDriver(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
        ]);

        Driver::create($data);

        return back()->with('success', 'เพิ่มพนักงานขับรถเรียบร้อยแล้ว');
    }

    public function toggleDriver(Driver $driver): RedirectResponse
    {
        $driver->update(['is_active' => ! $driver->is_active]);

        return back()->with('success', 'อัปเดตสถานะพนักงานขับรถเรียบร้อยแล้ว');
    }

    public function destroyDriver(Driver $driver): RedirectResponse
    {
        $driver->delete();

        return back()->with('success', 'ลบพนักงานขับรถเรียบร้อยแล้ว');
    }
}
