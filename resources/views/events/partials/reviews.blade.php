<div id="reviews" class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">

    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
        <h2 class="text-xl font-black text-slate-900">Đánh giá sự kiện</h2>

        @if($reviewStats['count'] > 0)
            <p class="text-sm font-bold text-slate-700">
                <span class="text-amber-600">★ {{ number_format($reviewStats['average'], 1) }}</span>
                / 5 từ {{ $reviewStats['count'] }} đánh giá
            </p>
        @endif
    </div>

    @if($errors->has('rating') || $errors->has('comment'))
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm mb-4">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    @if($canReview)
        <form method="POST" action="{{ route('reviews.store', $event) }}" class="space-y-3 mb-8">
            @csrf

            <label for="rating" class="block text-sm font-bold text-slate-700">Số sao</label>
            <select id="rating" name="rating" required class="rounded-lg border-slate-300 text-sm">
                <option value="">-- Chọn --</option>
                @for($star = 5; $star >= 1; $star--)
                    <option value="{{ $star }}" @selected((int) old('rating', $myReview?->rating) === $star)>
                        {{ str_repeat('★', $star) }} ({{ $star }})
                    </option>
                @endfor
            </select>

            <label for="comment" class="block text-sm font-bold text-slate-700">Nhận xét (không bắt buộc)</label>
            <textarea id="comment" name="comment" rows="3" maxlength="1000"
                      class="w-full rounded-lg border-slate-300 text-sm">{{ old('comment', $myReview?->comment) }}</textarea>

            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-bold">
                {{ $myReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' }}
            </button>
        </form>
    @else
        <p class="text-sm text-slate-500 mb-6">
            Chỉ người đã check-in tại sự kiện mới gửi được đánh giá.
        </p>
    @endif

    <div class="divide-y divide-slate-100">
        @forelse($reviews as $review)
            <div class="py-4">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-bold text-slate-900">
                        {{ $review->user->name }}
                        <span class="ml-2 text-amber-600">{{ str_repeat('★', $review->rating) }}</span>
                    </p>

                    @auth
                        @if(Auth::user()->isAdmin() || Auth::id() === $review->user_id)
                            <form method="POST" action="{{ route('reviews.destroy', $review) }}"
                                  onsubmit="return confirm('Xóa đánh giá này?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-rose-600 hover:underline">Xóa</button>
                            </form>
                        @endif
                    @endauth
                </div>

                @if($review->comment)
                    <p class="text-sm text-slate-600 mt-1 whitespace-pre-line">{{ $review->comment }}</p>
                @endif

                <p class="text-xs text-slate-400 mt-1">{{ $review->updated_at->format('d/m/Y H:i') }}</p>
            </div>
        @empty
            <p class="text-sm text-slate-400">Chưa có đánh giá nào.</p>
        @endforelse
    </div>

    <div class="mt-4">{{ $reviews->links() }}</div>
</div>
