<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

// Tích hợp cổng thanh toán VNPay v2.1.0 (HMAC-SHA512)
class VnpayGateway
{
    public function isConfigured(): bool
    {
        return filled(config('services.vnpay.tmn_code'))
            && filled(config('services.vnpay.hash_secret'));
    }

    // Tạo URL chuyển hướng sang trang thanh toán VNPay
    public function create(
        string $orderId,
        int $amount,
        string $orderInfo,
        string $returnUrl,
        ?string $ipAddr = null
    ): string {
        $now = now('Asia/Ho_Chi_Minh');

        $params = [
            'vnp_Version' => '2.1.0',
            'vnp_TmnCode' => config('services.vnpay.tmn_code'),
            'vnp_Amount' => $amount * 100,
            'vnp_Command' => 'pay',
            'vnp_CreateDate' => $now->format('YmdHis'),
            'vnp_CurrCode' => 'VND',
            'vnp_IpAddr' => $ipAddr ?: '127.0.0.1',
            'vnp_Locale' => app()->getLocale() === 'en' ? 'en' : 'vn',
            'vnp_OrderInfo' => Str::ascii($orderInfo),
            'vnp_OrderType' => 'other',
            'vnp_ReturnUrl' => $returnUrl,
            'vnp_TxnRef' => $orderId,
            'vnp_ExpireDate' => $now->copy()->addMinutes(15)->format('YmdHis'),
        ];

        ksort($params);

        $query = $this->buildQuery($params);
        $secureHash = hash_hmac('sha512', $query, (string) config('services.vnpay.hash_secret'));

        return rtrim((string) config('services.vnpay.url'), '?')
            . '?' . $query
            . '&vnp_SecureHash=' . $secureHash;
    }

    // Kiểm tra chữ ký vnp_SecureHash khi VNPay chuyển về hoặc gọi IPN
    public function verifySignature(array $params): bool
    {
        $secureHash = $params['vnp_SecureHash'] ?? null;

        if (!is_string($secureHash) || $secureHash === '' || !$this->isConfigured()) {
            return false;
        }

        $filtered = [];
        foreach ($params as $key => $value) {
            if (is_string($key) && str_starts_with($key, 'vnp_') && !in_array($key, ['vnp_SecureHash', 'vnp_SecureHashType'], true)) {
                $filtered[$key] = $value;
            }
        }

        ksort($filtered);

        $expected = hash_hmac(
            'sha512',
            $this->buildQuery($filtered),
            (string) config('services.vnpay.hash_secret')
        );

        return hash_equals($expected, strtolower($secureHash));
    }

    // Truy vấn trạng thái giao dịch (QueryDR) tại VNPay
    public function query(string $orderId, string $transactionDate, ?string $ipAddr = null): array
    {
        $requestId = (string) Str::uuid();
        $version = '2.1.0';
        $command = 'querydr';
        $tmnCode = (string) config('services.vnpay.tmn_code');
        $createDate = now('Asia/Ho_Chi_Minh')->format('YmdHis');
        $ip = $ipAddr ?: '127.0.0.1';
        $orderInfo = 'Kiem tra giao dich ' . $orderId;

        $raw = implode('|', [
            $requestId,
            $version,
            $command,
            $tmnCode,
            $orderId,
            $transactionDate,
            $createDate,
            $ip,
            $orderInfo,
        ]);

        $body = [
            'vnp_RequestId' => $requestId,
            'vnp_Version' => $version,
            'vnp_Command' => $command,
            'vnp_TmnCode' => $tmnCode,
            'vnp_TxnRef' => $orderId,
            'vnp_OrderInfo' => $orderInfo,
            'vnp_TransactionDate' => $transactionDate,
            'vnp_CreateDate' => $createDate,
            'vnp_IpAddr' => $ip,
            'vnp_SecureHash' => hash_hmac('sha512', $raw, (string) config('services.vnpay.hash_secret')),
        ];

        $response = Http::acceptJson()
            ->timeout(30)
            ->post((string) config('services.vnpay.query_url'), $body);

        $json = $response->json();

        if (!is_array($json) || !isset($json['vnp_ResponseCode'])) {
            throw new RuntimeException("VNPay trả về lỗi HTTP {$response->status()}.");
        }

        return $json;
    }

    private function buildQuery(array $params): string
    {
        $parts = [];
        foreach ($params as $key => $value) {
            $parts[] = urlencode((string) $key) . '=' . urlencode((string) $value);
        }

        return implode('&', $parts);
    }
}
