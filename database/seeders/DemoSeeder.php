<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

// Dữ liệu mẫu để thử chức năng. Chỉ thêm hoặc làm mới các bản ghi "demo-",
// không đụng đến dữ liệu khác. Chạy: php artisan db:seed --class=DemoSeeder
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Tạo tài khoản có mật khẩu công khai nên chỉ cho chạy trên máy phát triển
        if (!app()->environment('local', 'testing')) {
            throw new RuntimeException('DemoSeeder chỉ dùng cho môi trường local.');
        }

        $admin = User::where('role', 'admin')->first()
            ?? $this->account('admin@eventhub.test', 'Admin mẫu', 'admin');

        $this->account('staff@eventhub.test', 'Nhân viên check-in', 'staff');
        $an = $this->account('an@eventhub.test', 'Nguyễn Văn An', 'user');
        $binh = $this->account('binh@eventhub.test', 'Trần Thị Bình', 'user');

        $category = Category::firstOrCreate(
            ['slug' => 'demo-workshop'],
            ['name' => 'Workshop mẫu', 'is_active' => true]
        );

        $this->event($admin, $category, 'demo-sap-dien-ra', 'Workshop sắp diễn ra', now()->addWeeks(2), 50);

        // Hết chỗ: dùng để thử danh sách chờ
        $full = $this->event($admin, $category, 'demo-het-cho', 'Tọa đàm đã hết chỗ', now()->addWeek(), 1);
        $this->ticket($full, $an);

        // Bắt đầu sau 30 phút: check-in được ngay
        $soon = $this->event($admin, $category, 'demo-check-in', 'Buổi thử check-in', now()->addMinutes(30), 20);
        $this->ticket($soon, $an);
        $this->ticket($soon, $binh);

        // Đã kết thúc và đã check-in: dùng để thử đánh giá
        $ended = $this->event($admin, $category, 'demo-da-ket-thuc', 'Hội thảo đã kết thúc', now()->subDays(3), 30);
        $this->ticket($ended, $an, $admin);
        $this->ticket($ended, $binh, $admin);

        Review::updateOrCreate(
            ['event_id' => $ended->id, 'user_id' => $binh->id],
            ['rating' => 5, 'comment' => 'Nội dung hữu ích, tổ chức tốt.']
        );

        $paid = $this->event($admin, $category, 'demo-co-phi', 'Khóa học có phí', now()->addWeeks(3), 20);
        $paid->update(['price' => 50000]);

        $this->command?->info('Đã tạo dữ liệu mẫu. Tài khoản *@eventhub.test, mật khẩu: password');
    }

    private function account(string $email, string $name, string $role): User
    {
        $user = User::withTrashed()->where('email', $email)->first();

        if (!$user) {
            $user = new User();
            $user->forceFill([
                'email' => $email,
                'name' => $name,
                'password' => 'password',
                'role' => $role,
                'email_verified_at' => now(),
            ])->save();
        }

        return $user;
    }

    private function event(User $admin, Category $category, string $slug, string $title, $startsAt, int $capacity): Event
    {
        $event = Event::where('slug', $slug)->first() ?? new Event(['slug' => $slug]);
        $startsAt = $startsAt->copy()->startOfMinute();

        $event->fill([
            'category_id' => $category->id,
            'title' => $title,
            'description' => 'Sự kiện mẫu dùng để thử chức năng.',
            'location' => 'Hội trường A',
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(3),
            'registration_deadline' => $startsAt->copy()->subMinutes(5),
            'capacity' => $capacity,
            'status' => 'published',
        ]);
        $event->created_by = $admin->id;
        $event->save();

        return $event;
    }

    // Tạo hoặc đặt lại vé; không gửi email
    private function ticket(Event $event, User $user, ?User $checkedInBy = null): void
    {
        $registration = Registration::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->first()
            ?? new Registration(['event_id' => $event->id, 'user_id' => $user->id]);

        $registration->forceFill([
            'status' => 'registered',
            'qr_token' => $registration->qr_token ?? Str::random(64),
            'registered_at' => now()->subDays(5),
            'cancelled_at' => null,
            'checked_in_at' => $checkedInBy ? $event->starts_at : null,
            'checked_in_by' => $checkedInBy?->id,
        ])->save();
    }
}
