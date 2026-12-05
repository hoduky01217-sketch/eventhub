<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Services\CheckInService;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class RegistrationController extends Controller
{
    public function index(Request $request, Event $event)
    {
        $registrations = $this->filteredQuery($request, $event)
            ->paginate(15)
            ->withQueryString();

        // Thống kê riêng của sự kiện
        $summary = [
            'registered' => $event->registrations()
                ->where('status', 'registered')
                ->count(),

            'checkedIn' => $event->registrations()
                ->where('status', 'registered')
                ->whereNotNull('checked_in_at')
                ->count(),

            'cancelled' => $event->registrations()
                ->where('status', 'cancelled')
                ->count(),

            'waitlisted' => $event->registrations()
                ->where('status', 'waitlisted')
                ->count(),
        ];

        return view('admin.registrations.index', compact(
            'event',
            'registrations',
            'summary'
        ));
    }

    // Xuất CSV theo đúng bộ lọc đang xem
    public function export(Request $request, Event $event)
    {
        $query = $this->filteredQuery($request, $event)
            ->with('checkedInBy');

        $filename = 'nguoi-tham-gia-' . $event->slug . '.csv';

        return response()->streamDownload(function () use ($query) {
            $output = fopen('php://output', 'w');

            // BOM để Excel đọc đúng tiếng Việt
            fwrite($output, "\xEF\xBB\xBF");

            $write = fn (array $row) => fputcsv(
                $output,
                array_map($this->safeCell(...), $row),
                ',',
                '"',
                ''
            );

            $write([
                'Họ tên', 'Email', 'Trạng thái',
                'Ngày đăng ký', 'Check-in', 'Người check-in',
            ]);

            foreach ($query->lazy(200) as $registration) {
                $write([
                    $registration->user->name,
                    $registration->user->email,
                    $registration->statusLabel(),
                    $registration->registered_at->format('d/m/Y H:i'),
                    $registration->checked_in_at?->format('d/m/Y H:i') ?? '',
                    $registration->checkedInBy?->name ?? '',
                ]);
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // Check-in thủ công
    public function checkIn(
        Request $request,
        Event $event,
        Registration $registration,
        CheckInService $service
    ) {
        $service->checkInManually($registration, $request->user());

        return back()->with(
            'success',
            'Đã check-in cho ' . $registration->user->name . '.'
        );
    }

    // Hủy vé của người tham gia
    public function cancel(
        Request $request,
        Event $event,
        Registration $registration,
        RegistrationService $service
    ) {
        $service->cancelByAdmin($registration, $request->user());

        return back()->with(
            'success',
            'Đã hủy vé của ' . $registration->user->name . '.'
        );
    }

    // Truy vấn dùng chung cho danh sách và file xuất
    private function filteredQuery(Request $request, Event $event)
    {
        $query = $event->registrations()
            ->with('user');

        $status = $request->query('status');

        if (array_key_exists((string) $status, Registration::STATUSES)) {
            $query->where('status', $status);
        }

        // Tìm theo tên hoặc email
        $keyword = trim((string) $request->query('q'));

        if ($keyword !== '') {
            $query->whereHas('user', function ($user) use ($keyword) {
                $user->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('email', 'like', "%{$keyword}%");
                });
            });
        }

        return $query
            ->orderByDesc('registered_at')
            ->orderByDesc('id');
    }

    // Chặn Excel hiểu dữ liệu người dùng nhập là công thức
    private function safeCell(string $value): string
    {
        return Str::startsWith($value, ['=', '+', '-', '@', "\t", "\r"])
            ? "'" . $value
            : $value;
    }
}
