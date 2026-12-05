<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\EventController as PublicEventController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;

// Trang chủ Laravel tạm thời
Route::get('/', [
    PublicEventController::class, 'index'
])->name('home');

// Chuyển đổi ngôn ngữ giao diện (vi / en)
Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, \App\Http\Middleware\SetLocale::SUPPORTED, true)) {
        session(['locale' => $locale]);
    }

    return back();
})->whereIn('locale', ['vi', 'en'])->name('locale.switch');

// Dashboard mặc định của Breeze

Route::get('/dashboard', function () {

    // Nếu là Admin, chuyển đến trang quản trị
    if (auth()->user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }

    // Nhân viên vào thẳng trang check-in
    if (auth()->user()->canCheckIn()) {
        return redirect()->route('admin.checkin.index');
    }

    // Nếu là User, chuyển đến trang chủ EventHub
    return redirect()->route('home');

})->middleware(['auth'])->name('dashboard');


// Quản lý hồ sơ tài khoản
Route::middleware('auth')->group(function () {
    Route::get('/profile', [
        ProfileController::class, 'edit'
    ])->name('profile.edit');

    Route::patch('/profile', [
        ProfileController::class, 'update'
    ])->name('profile.update');

    Route::delete('/profile', [
        ProfileController::class, 'destroy'
    ])->name('profile.destroy');

    Route::get('/registrations/{registration}/ticket', [
        TicketController::class, 'show'
    ])->name('tickets.show');
});

// Các đường dẫn dành riêng cho Admin
Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard Admin tạm thời
        Route::get('/dashboard', [
            DashboardController::class, 'index'
        ])->name('dashboard');

        // CRUD chuyên mục
        Route::resource('categories', CategoryController::class)
            ->except(['show']);

        // CRUD sự kiện
        Route::resource('events', AdminEventController::class)
            ->except(['show']);

        // Thanh toán
        Route::get('/payments', [AdminPaymentController::class, 'index'])
            ->name('payments.index');

        Route::patch('/payments/{payment}/refunded', [AdminPaymentController::class, 'refunded'])
            ->name('payments.refunded');

        // Quản lý người dùng
        Route::get('/users', [UserController::class, 'index'])
            ->name('users.index');

        Route::patch('/users/{user}/role', [UserController::class, 'updateRole'])
            ->name('users.role');

        Route::patch('/users/{user}/block', [UserController::class, 'toggleBlock'])
            ->name('users.block');

        Route::get('/events/{event}/registrations', [
            AdminRegistrationController::class, 'index'
        ])->name('events.registrations');

        Route::get('/events/{event}/registrations/export', [
            AdminRegistrationController::class, 'export'
        ])->name('events.registrations.export');

        // scopeBindings: vé phải thuộc đúng sự kiện trên URL
        Route::post('/events/{event}/registrations/{registration}/check-in', [
            AdminRegistrationController::class, 'checkIn'
        ])->scopeBindings()->name('events.registrations.check-in');

        Route::delete('/events/{event}/registrations/{registration}', [
            AdminRegistrationController::class, 'cancel'
        ])->scopeBindings()->name('events.registrations.cancel');
        
    });


// Check-in: dành cho Admin và nhân viên
Route::middleware(['auth', 'checkin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/check-in', [
            CheckInController::class, 'index'
        ])->name('checkin.index');

        Route::post('/check-in', [
            CheckInController::class, 'store'
        ])->middleware('throttle:30,1')
        ->name('checkin.store');

        Route::post('/check-in/events/{event}/registrations/{registration}', [
            CheckInController::class, 'manual'
        ])->scopeBindings()->name('checkin.manual');

    });

// VNPay chuyển người dùng về và gọi IPN thông báo kết quả
Route::get('/payments/vnpay/return', [
    PaymentController::class, 'vnpayReturn'
])->middleware('throttle:30,1')
  ->name('payments.vnpay.return');

Route::get('/payments/vnpay/ipn', [
    PaymentController::class, 'vnpayIpn'
])->middleware('throttle:60,1')
  ->name('payments.vnpay.ipn');

// Chi tiết sự kiện, không yêu cầu đăng nhập
Route::get('/events/{event:slug}', [
    PublicEventController::class, 'show'
])->name('events.show');

// Các chức năng dành cho tài khoản đã đăng nhập
Route::middleware('auth')->group(function () {

    // Danh sách sự kiện đã đăng ký
    Route::get('/my-events', [
        RegistrationController::class, 'index'
    ])->name('registrations.index');

    // Đăng ký tham gia
    Route::post('/events/{event}/register', [
        RegistrationController::class, 'store'
    ])->middleware('throttle:10,1')
      ->name('registrations.store');

    // Thanh toán vé có phí
    Route::post('/registrations/{registration}/pay', [
        PaymentController::class, 'pay'
    ])->middleware('throttle:10,1')
      ->name('payments.pay');

    Route::post('/registrations/{registration}/pay/check', [
        PaymentController::class, 'check'
    ])->middleware('throttle:10,1')
      ->name('payments.check');

    // Danh sách chờ
    Route::post('/events/{event}/waitlist', [
        RegistrationController::class, 'waitlist'
    ])->middleware('throttle:10,1')
      ->name('registrations.waitlist');

    // Đánh giá sự kiện
    Route::post('/events/{event}/reviews', [
        ReviewController::class, 'store'
    ])->middleware('throttle:10,1')
      ->name('reviews.store');

    Route::delete('/reviews/{review}', [
        ReviewController::class, 'destroy'
    ])->name('reviews.destroy');

    // Hủy đăng ký
    Route::delete('/registrations/{registration}', [
        RegistrationController::class, 'destroy'
    ])->name('registrations.destroy');

});

// Phục vụ ảnh sự kiện trong storage/app/public/events khi host (như InfinityFree) không hỗ trợ symlink public/storage
Route::get('/storage/events/{path}', function (string $path) {
    $base = realpath(storage_path('app/public/events'));
    $target = $base ? realpath($base . DIRECTORY_SEPARATOR . $path) : false;

    abort_unless(
        $base && $target && str_starts_with($target, $base . DIRECTORY_SEPARATOR) && is_file($target),
        404
    );

    return response()->file($target);
})->where('path', '.*');

require __DIR__.'/auth.php';