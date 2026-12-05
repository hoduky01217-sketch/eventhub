<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationConfirmed;
use App\Notifications\WaitlistPromoted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private const VNPAY_URL = 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';
    private const HASH_SECRET = 'secret-vnpay-test';

    // Kết quả VNPay QueryDR giả lập khi truy vấn
    private string $queryResponseCode = '91';
    private string $queryTransactionStatus = '01';
    private ?int $queryAmount = null;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.vnpay' => [
            'url' => self::VNPAY_URL,
            'query_url' => 'https://sandbox.vnpayment.vn/merchant_webapi/api/transaction',
            'tmn_code' => 'EVENTHUB',
            'hash_secret' => self::HASH_SECRET,
        ]]);

        Notification::fake();

        Http::fake([
            '*/merchant_webapi/api/transaction' => function (HttpRequest $request) {
                $amount = $this->queryAmount
                    ?? (int) Payment::where('order_id', $request['vnp_TxnRef'])->value('amount');

                return Http::response([
                    'vnp_ResponseCode' => $this->queryResponseCode,
                    'vnp_TransactionStatus' => $this->queryTransactionStatus,
                    'vnp_Amount' => $amount * 100,
                    'vnp_TransactionNo' => '123456',
                    'vnp_Message' => 'x',
                ]);
            },
        ]);
    }

    private function makeUser(string $role = 'user'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    private function makeEvent(array $attributes = []): Event
    {
        $category = Category::firstOrCreate(['slug' => 'workshop'], ['name' => 'Workshop']);

        $event = new Event(array_merge([
            'category_id' => $category->id,
            'title' => 'Khóa học',
            'slug' => 'khoa-hoc-' . Str::random(8),
            'description' => 'Mô tả',
            'location' => 'Hà Nội',
            'starts_at' => now()->addWeek(),
            'ends_at' => now()->addWeek()->addHours(2),
            'registration_deadline' => now()->addDays(6),
            'capacity' => 1,
            'price' => 50000,
            'status' => 'published',
        ], $attributes));
        $event->created_by = $this->makeUser('admin')->id;
        $event->save();

        return $event;
    }

    // Đăng ký vé có phí và trả về vé cùng giao dịch
    private function buy(Event $event, ?User $user = null): array
    {
        $user ??= $this->makeUser();

        $response = $this->actingAs($user)
            ->post(route('registrations.store', $event), ['method' => 'vnpay']);

        $response->assertRedirect();
        $this->assertStringStartsWith(self::VNPAY_URL . '?', $response->headers->get('Location'));

        $registration = Registration::where('user_id', $user->id)->where('event_id', $event->id)->firstOrFail();

        return [$registration, $registration->payments()->latest('id')->firstOrFail(), $user, $response->headers->get('Location')];
    }

    private function signReturn(Payment $payment, array $overrides = []): array
    {
        $params = array_merge([
            'vnp_TmnCode' => 'EVENTHUB',
            'vnp_Amount' => $payment->amount * 100,
            'vnp_BankCode' => 'NCB',
            'vnp_OrderInfo' => 'EventHub',
            'vnp_PayDate' => now('Asia/Ho_Chi_Minh')->format('YmdHis'),
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_TransactionNo' => '123456',
            'vnp_TxnRef' => $payment->order_id,
        ], $overrides);

        ksort($params);

        $parts = [];
        foreach ($params as $key => $value) {
            $parts[] = urlencode((string) $key) . '=' . urlencode((string) $value);
        }

        $params['vnp_SecureHash'] = hash_hmac('sha512', implode('&', $parts), self::HASH_SECRET);

        return $params;
    }

    private function comeBack(Payment $payment, array $overrides = [], bool $signed = true)
    {
        $params = $signed
            ? $this->signReturn($payment, $overrides)
            : array_merge(['vnp_TxnRef' => $payment->order_id], $overrides);

        return $this->get(route('payments.vnpay.return', $params));
    }

    public function test_paid_event_holds_a_seat_and_signs_the_request(): void
    {
        $event = $this->makeEvent();
        [$registration, $payment, $user, $payUrl] = $this->buy($event);

        $this->assertSame('pending_payment', $registration->status);
        $this->assertSame(50000, $payment->amount);
        Notification::assertNothingSent();

        parse_str((string) parse_url($payUrl, PHP_URL_QUERY), $query);
        $this->assertSame('5000000', $query['vnp_Amount'] ?? null);
        $this->assertSame($payment->order_id, $query['vnp_TxnRef'] ?? null);
        $this->assertNotEmpty($query['vnp_SecureHash'] ?? null);

        $hash = $query['vnp_SecureHash'];
        unset($query['vnp_SecureHash']);
        ksort($query);
        $parts = [];
        foreach ($query as $k => $v) {
            $parts[] = urlencode($k) . '=' . urlencode($v);
        }
        $this->assertSame(hash_hmac('sha512', implode('&', $parts), self::HASH_SECRET), $hash);

        // Chỗ đang giữ được tính vào sức chứa
        $this->actingAs($this->makeUser())->post(route('registrations.store', $event))
            ->assertSessionHasErrors('registration');

        $this->actingAs($user)->get(route('tickets.show', $registration))
            ->assertRedirect(route('registrations.index'));
        $this->actingAs($user)->get(route('events.show', $event->slug))
            ->assertOk()->assertSee('Vé đang chờ thanh toán')->assertSee('50.000 ₫');
        $this->actingAs($user)->get(route('registrations.index'))->assertSee('Chờ thanh toán');

        // Bấm thanh toán lại thì dùng lại liên kết vừa tạo
        $this->actingAs($user)->post(route('payments.pay', $registration), ['method' => 'vnpay'])
            ->assertRedirect($payUrl);
        $this->assertSame(1, Payment::count());
    }

    public function test_forged_return_parameters_do_not_issue_a_ticket(): void
    {
        [$registration, $payment] = $this->buy($this->makeEvent());

        $this->comeBack($payment, [
            'vnp_ResponseCode' => '00',
            'vnp_TransactionStatus' => '00',
            'vnp_Amount' => 5000000,
            'vnp_SecureHash' => 'gia',
        ], signed: false);

        $this->assertSame('pending_payment', $registration->refresh()->status);
        $this->assertSame('pending', $payment->refresh()->status);
    }

    public function test_confirmed_payment_issues_ticket_once(): void
    {
        [$registration, $payment, $user] = $this->buy($this->makeEvent());

        $this->comeBack($payment)->assertSessionHas('success');
        $this->get(route('payments.vnpay.ipn', $this->signReturn($payment)))
            ->assertOk()
            ->assertJson(['RspCode' => '02']);
        $this->comeBack($payment);

        $this->assertSame('registered', $registration->refresh()->status);
        $this->assertSame('paid', $payment->refresh()->status);
        $this->assertSame('123456', $payment->trans_id);
        Notification::assertSentToTimes($user, RegistrationConfirmed::class, 1);
    }

    public function test_declined_payment_can_be_retried(): void
    {
        [$registration, $payment, $user] = $this->buy($this->makeEvent());

        $this->comeBack($payment, [
            'vnp_ResponseCode' => '24',
            'vnp_TransactionStatus' => '02',
        ])->assertSessionHas('error');

        $this->assertSame('failed', $payment->refresh()->status);
        $this->assertSame('pending_payment', $registration->refresh()->status);

        $this->actingAs($user)->post(route('payments.pay', $registration), ['method' => 'vnpay'])
            ->assertRedirect();
        $this->assertSame(2, Payment::count());
    }

    public function test_wrong_amount_never_issues_a_ticket(): void
    {
        [$registration, $payment] = $this->buy($this->makeEvent());

        $this->comeBack($payment, ['vnp_Amount' => 100000]);

        $this->assertSame('refund_required', $payment->refresh()->status);
        $this->assertNotSame('registered', $registration->refresh()->status);
    }

    public function test_unpaid_seat_is_released_to_the_waitlist(): void
    {
        $event = $this->makeEvent();
        [$registration, $payment] = $this->buy($event);
        $next = $this->makeUser();
        $this->actingAs($next)->post(route('registrations.waitlist', $event))->assertSessionHasNoErrors();

        $this->travel(20)->minutes();
        $this->artisan('payments:expire')->assertSuccessful();

        $this->assertSame('cancelled', $registration->refresh()->status);
        $this->assertSame('expired', $payment->refresh()->status);

        $promoted = Registration::where('user_id', $next->id)->firstOrFail();
        $this->assertSame('pending_payment', $promoted->status);
        Notification::assertSentTo($next, WaitlistPromoted::class);

        // Người cũ trả tiền muộn khi chỗ đã thuộc về người khác
        $this->comeBack($payment);
        $this->assertSame('refund_required', $payment->refresh()->status);
        $this->assertSame('cancelled', $registration->refresh()->status);
    }

    public function test_paid_but_never_returned_is_recovered_by_the_scheduled_check(): void
    {
        [$registration, $payment] = $this->buy($this->makeEvent());
        $this->queryResponseCode = '00';
        $this->queryTransactionStatus = '00';

        $this->travel(20)->minutes();
        $this->artisan('payments:expire');

        $this->assertSame('registered', $registration->refresh()->status);
        $this->assertSame('paid', $payment->refresh()->status);
    }

    public function test_cancellations_flag_refunds_and_admin_resolves_them(): void
    {
        $event = $this->makeEvent(['capacity' => 5]);
        [$first, $firstPayment, $user] = $this->buy($event);
        [$second, $secondPayment] = $this->buy($event);
        $this->comeBack($firstPayment);
        $this->comeBack($secondPayment);

        $this->actingAs($user)->delete(route('registrations.destroy', $first));
        $this->assertSame('refund_required', $firstPayment->refresh()->status);

        $admin = $this->makeUser('admin');
        $form = [
            'category_id' => $event->category_id, 'title' => $event->title,
            'description' => 'Mô tả', 'location' => 'Hà Nội',
            'starts_at' => $event->starts_at->format('Y-m-d H:i:s'),
            'ends_at' => $event->ends_at->format('Y-m-d H:i:s'),
            'registration_deadline' => $event->registration_deadline->format('Y-m-d H:i:s'),
            'capacity' => 5, 'price' => 50000, 'status' => 'cancelled',
        ];
        $this->actingAs($admin)->put(route('admin.events.update', $event), $form)->assertSessionHasNoErrors();
        $this->assertSame('refund_required', $secondPayment->refresh()->status);

        $this->actingAs($admin)->put(route('admin.events.update', $event), ['status' => 'published'] + $form)
            ->assertSessionHasErrors('status');

        $this->actingAs($admin)->get(route('admin.payments.index'))
            ->assertOk()->assertSee($secondPayment->order_id)->assertSee('100.000 ₫');
        $this->actingAs($admin)->patch(route('admin.payments.refunded', $secondPayment));
        $this->assertSame('refunded', $secondPayment->refresh()->status);

        $this->actingAs($user)->get(route('admin.payments.index'))->assertForbidden();
    }

    public function test_deleting_account_releases_every_ticket(): void
    {
        $user = $this->makeUser();
        [, $pending] = $this->buy($this->makeEvent(), $user);
        [, $paid] = $this->buy($this->makeEvent(), $user);
        $this->comeBack($paid);

        $this->actingAs($user)->delete('/profile', ['password' => 'password']);

        $this->assertSame('cancelled', $pending->refresh()->status);
        $this->assertSame('refund_required', $paid->refresh()->status);
    }

    public function test_only_the_owner_can_pay(): void
    {
        [$registration] = $this->buy($this->makeEvent());

        $this->actingAs($this->makeUser())
            ->post(route('payments.pay', $registration), ['method' => 'vnpay'])
            ->assertForbidden();
    }

    public function test_unconfigured_vnpay_keeps_the_seat_and_price_is_validated(): void
    {
        $event = $this->makeEvent();
        config(['services.vnpay.tmn_code' => null]);
        $user = $this->makeUser();

        $this->actingAs($user)->post(route('registrations.store', $event))
            ->assertSessionHasErrors('registration');
        $this->assertSame('pending_payment', Registration::where('user_id', $user->id)->value('status'));

        $this->actingAs($this->makeUser('admin'))
            ->put(route('admin.events.update', $event), ['price' => 500])
            ->assertSessionHasErrors('price');
        $this->actingAs($this->makeUser('admin'))->get(route('admin.events.edit', $event))
            ->assertOk()->assertSee('Giá vé');
        $this->get(route('home'))->assertSee('50.000 ₫');
    }
}
