<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Services\CheckInService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    // Trang quét QR dành cho Admin
    public function index(Request $request)
    {
        // Sự kiện đã công bố và mới kết thúc hoặc chưa kết thúc
        $events = Event::where('status', 'published')
            ->where('ends_at', '>=', now()->subDay())
            ->orderBy('starts_at')
            ->get();

        $selectedEvent = $request->filled('event_id')
            ? Event::find($request->integer('event_id'))
            : null;

        if ($selectedEvent && !$events->contains($selectedEvent)) {
            $events->push($selectedEvent);
        }

        $query = Registration::where('status', 'registered')
            ->when($selectedEvent, fn ($q) =>
                $q->where('event_id', $selectedEvent->id));

        $registeredCount = (clone $query)->count();

        $checkedInCount = (clone $query)
            ->whereNotNull('checked_in_at')
            ->count();

        $recentCheckIns = (clone $query)
            ->with(['user', 'event'])
            ->whereNotNull('checked_in_at')
            ->orderByDesc('checked_in_at')
            ->limit(10)
            ->get();

        // Tìm người tham gia của sự kiện đang soát để check-in thủ công
        $keyword = trim((string) $request->query('q'));

        $matches = $selectedEvent && mb_strlen($keyword) >= 2
            ? $selectedEvent->registrations()
                ->with('user')
                ->where('status', 'registered')
                ->whereHas('user', fn ($user) => $user->where(
                    fn ($q) => $q
                        ->where('name', 'like', "%{$keyword}%")
                        ->orWhere('email', 'like', "%{$keyword}%")
                ))
                ->limit(20)
                ->get()
            : null;

        return view('admin.checkin.index', compact(
            'matches',
            'events',
            'selectedEvent',
            'registeredCount',
            'checkedInCount',
            'recentCheckIns'
        ));
    }

    // Check-in thủ công từ kết quả tìm kiếm
    public function manual(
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

    // Xác nhận check-in
    public function store(
        Request $request,
        CheckInService $service
    ): JsonResponse {
        $data = $request->validate([
            'token' => ['required', 'string', 'size:64'],
            'event_id' => ['nullable', 'integer'],
        ]);

        $registration = $service->checkIn(
            $data['token'],
            $request->user(),
            isset($data['event_id']) ? (int) $data['event_id'] : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Check-in thành công!',
            'participant' => $registration->user->name,
            'event' => $registration->event->title,
            'checked_in_at' => $registration
                ->checked_in_at
                ->format('d/m/Y H:i:s'),
        ]);
    }
}
