<?php

use App\Http\Controllers\AdminPayrollController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AttendanceRecordController;
use App\Http\Controllers\DemoLoginController;
use App\Http\Controllers\MonthlyReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

// トップページ: Laravelの初期画面は出さず、ログイン前はログイン画面、ログイン後は打刻画面へ移動する
Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'dashboard' : 'login');
});

// デモモード(DEMO_MODE=true)のときだけ使えるデモアカウントのログイン
Route::post('/demo-login', [DemoLoginController::class, 'store'])
    ->middleware(['guest', 'throttle:10,1'])
    ->name('demo.login');

// 登録完了画面(登録後は自動ログインせず、ログインボタンを出す)
Route::get('/register/complete', function () {
    return view('auth.register-complete');
})->middleware('guest')->name('register.complete');

Route::get('/dashboard', [AttendanceController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/attendance/clock-in', [AttendanceController::class, 'clockIn'])->name('attendance.clock-in');
    Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock-out');

    // 勤怠の手入力・修正(自分の記録のみ)
    Route::get('/attendance/records', [AttendanceRecordController::class, 'index'])->name('attendance.records');
    Route::post('/attendance/records', [AttendanceRecordController::class, 'store'])->name('attendance.records.store');
    Route::get('/attendance/records/{attendance}/edit', [AttendanceRecordController::class, 'edit'])->name('attendance.records.edit');
    Route::put('/attendance/records/{attendance}', [AttendanceRecordController::class, 'update'])->name('attendance.records.update');
    Route::delete('/attendance/records/{attendance}', [AttendanceRecordController::class, 'destroy'])->name('attendance.records.destroy');

    // 月次給与(画面表示 + 印刷でPDF保存)
    Route::get('/attendance/monthly', [MonthlyReportController::class, 'show'])->name('attendance.monthly');

    // 管理者のみ: ユーザーの時給・権限の管理
    Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::put('/payroll', [AdminPayrollController::class, 'update'])->name('payroll.update');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
