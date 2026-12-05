<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

// Gọi API MoMo v2. Định dạng chữ ký theo mẫu chính thức momo-wallet/payment
class MomoGateway
{
    public function isConfigured(): bool
    {
        return filled(config('services.momo.partner_code'))
            && filled(config('services.momo.access_key'))
            && filled(config('services.momo.secret_key'));
    }

    // Tạo giao dịch, trả về URL trang thanh toán
    public function create(
        string $orderId,
        int $amount,
        string $orderInfo,
        string $method,
        string $redirectUrl,
        string $ipnUrl
    ): string {
        $fields = [
            'partnerCode' => config('services.momo.partner_code'),
            'requestId' => $orderId,
            'amount' => $amount,
            'orderId' => $orderId,
            'orderInfo' => $orderInfo,
            'redirectUrl' => $redirectUrl,
            'ipnUrl' => $ipnUrl,
            'extraData' => '',
            'requestType' => $method,
        ];

        // Thứ tự các khóa trong chuỗi ký là theo bảng chữ cái
        $signature = $this->sign($fields + [
            'accessKey' => config('services.momo.access_key'),
        ]);

        $result = $this->post('create', $fields + [
            'lang' => 'vi',
            'signature' => $signature,
        ]);

        if (($result['resultCode'] ?? null) !== 0 || empty($result['payUrl'])) {
            throw new RuntimeException(
                'MoMo từ chối tạo giao dịch: ' . ($result['message'] ?? 'không rõ lý do')
            );
        }

        return $result['payUrl'];
    }

    // Hỏi MoMo trạng thái thật của giao dịch
    public function query(string $orderId): array
    {
        $fields = [
            'partnerCode' => config('services.momo.partner_code'),
            'orderId' => $orderId,
            'requestId' => (string) Str::uuid(),
        ];

        $signature = $this->sign($fields + [
            'accessKey' => config('services.momo.access_key'),
        ]);

        $result = $this->post('query', $fields + [
            'lang' => 'vi',
            'signature' => $signature,
        ]);

        if (!isset($result['resultCode'])) {
            throw new RuntimeException('Phản hồi của MoMo không hợp lệ.');
        }

        return $result;
    }

    private function sign(array $fields): string
    {
        ksort($fields);

        $raw = collect($fields)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->implode('&');

        return hash_hmac('sha256', $raw, config('services.momo.secret_key'));
    }

    private function post(string $action, array $body): array
    {
        $response = Http::withHeaders(['User-Agent' => 'EventHub/1.0'])
            ->acceptJson()
            ->timeout(30)
            ->post(
                rtrim(config('services.momo.endpoint'), '/') . "/v2/gateway/api/{$action}",
                $body
            );

        $json = $response->json();

        if (!is_array($json)) {
            throw new RuntimeException("MoMo trả về lỗi HTTP {$response->status()}.");
        }

        return $json;
    }
}
