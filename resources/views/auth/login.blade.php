@extends('layouts.app')
@section('title', 'เข้าสู่ระบบ')

@section('content')
<x-page-header title="เข้าสู่ระบบ" subtitle="สำหรับบุคลากรและเจ้าหน้าที่งานพัสดุ" />

<section class="mx-auto max-w-md px-4 py-10">
    <div class="card">
        <div class="card-header"><h2 class="card-title">ลงชื่อเข้าใช้งาน</h2></div>
        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4 p-6">
            @csrf
            <div>
                <label for="email" class="label">อีเมล</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="input @error('email') input-error @enderror" placeholder="name@uttvc.ac.th">
                @error('email')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="label">รหัสผ่าน</label>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="input @error('password') input-error @enderror">
                @error('password')<p class="error-text">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" name="remember" class="h-4 w-4 accent-brand-700"> จดจำการเข้าสู่ระบบ
            </label>
            <button type="submit" class="btn-primary w-full py-2.5">เข้าสู่ระบบ</button>
        </form>
    </div>

    <div class="mt-4 rounded border border-pastel-line bg-pastel px-4 py-3 text-xs text-pastel-ink">
        <div class="font-semibold">บัญชีสำหรับทดสอบระบบ</div>
        <table class="mt-1">
            <tr><td class="pr-3">เจ้าหน้าที่ (admin)</td><td>admin@uttvc.ac.th / password123</td></tr>
            <tr><td class="pr-3">บุคลากร (staff)</td><td>staff@uttvc.ac.th / password123</td></tr>
        </table>
    </div>
</section>
@endsection
