<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    // Gửi mới hoặc sửa đánh giá của chính mình
    public function store(Request $request, Event $event)
    {
        abort_unless(
            $event->canBeReviewedBy($request->user()),
            403,
            'Chỉ người đã check-in mới được đánh giá sau khi sự kiện kết thúc.'
        );

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::updateOrCreate(
            ['event_id' => $event->id, 'user_id' => $request->user()->id],
            ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null]
        );

        return back()->with('success', 'Cảm ơn bạn đã đánh giá!');
    }

    // Chủ đánh giá hoặc Admin được xóa
    public function destroy(Request $request, Review $review)
    {
        abort_unless(
            $request->user()->isAdmin() ||
            (int) $review->user_id === (int) $request->user()->id,
            403
        );

        $review->delete();

        return back()->with('success', 'Đã xóa đánh giá.');
    }
}
