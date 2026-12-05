<div id="reviews" class="bg-white rounded-3 border p-4 p-sm-5 mt-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h2 class="h5 fw-bold mb-0">Đánh giá sự kiện</h2>

        @if($reviewStats['count'] > 0)
            <p class="small fw-bold text-dark mb-0">
                <i class="bi bi-star-fill text-warning me-1" aria-hidden="true"></i>
                {{ number_format($reviewStats['average'], 1) }} / 5 từ {{ $reviewStats['count'] }} đánh giá
            </p>
        @endif
    </div>

    @if($errors->has('rating') || $errors->has('comment'))
        <div class="alert alert-danger small mb-4">
            @foreach($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    @endif

    @if($canReview)
        <form method="POST" action="{{ route('reviews.store', $event) }}" class="mb-4 pb-4 border-bottom">
            @csrf

            <div class="mb-3">
                <label for="rating" class="form-label small fw-bold">Số sao</label>
                <select id="rating" name="rating" required class="form-select form-select-sm" style="max-width: 220px;">
                    <option value="">Chọn mức đánh giá</option>
                    @for($star = 5; $star >= 1; $star--)
                        <option value="{{ $star }}" @selected((int) old('rating', $myReview?->rating) === $star)>
                            {{ $star }} sao
                        </option>
                    @endfor
                </select>
            </div>

            <div class="mb-3">
                <label for="comment" class="form-label small fw-bold">Nhận xét (không bắt buộc)</label>
                <textarea id="comment" name="comment" rows="3" maxlength="1000" class="form-control">{{ old('comment', $myReview?->comment) }}</textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-sm">
                {{ $myReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' }}
            </button>
        </form>
    @else
        <p class="small text-secondary mb-4">
            Chỉ người đã check-in tại sự kiện mới gửi được đánh giá.
        </p>
    @endif

    <div class="divide-y">
        @forelse($reviews as $review)
            <div class="py-3 border-top">
                <div class="d-flex align-items-center justify-content-between gap-3">
                    <div class="small fw-bold text-dark">
                        {{ $review->user->name }}
                        <span class="ms-2 text-warning">
                            @for($i = 0; $i < $review->rating; $i++)
                                <i class="bi bi-star-fill" aria-hidden="true"></i>
                            @endfor
                        </span>
                    </div>

                    @auth
                        @if(Auth::user()->isAdmin() || Auth::id() === $review->user_id)
                            <form method="POST" action="{{ route('reviews.destroy', $review) }}"
                                  onsubmit="return confirm('Xóa đánh giá này?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-link btn-sm text-danger p-0 text-decoration-none">Xóa</button>
                            </form>
                        @endif
                    @endauth
                </div>

                @if($review->comment)
                    <p class="small text-secondary mt-2 mb-1" style="white-space: pre-line;">{{ $review->comment }}</p>
                @endif

                <div class="text-secondary" style="font-size: 0.75rem;">{{ $review->updated_at->format('d/m/Y H:i') }}</div>
            </div>
        @empty
            <p class="small text-secondary mb-0">Chưa có đánh giá nào.</p>
        @endforelse
    </div>

    @if($reviews->hasPages())
        <div class="mt-4">{{ $reviews->links() }}</div>
    @endif
</div>
