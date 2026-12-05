<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    // Chặn test chạy trên database thật (ví dụ khi config đang được cache).
    // Kiểm tra ở đây vì RefreshDatabase chạy ngay sau khi tạo ứng dụng.
    public function createApplication()
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");

        if ($connection !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Test chỉ được chạy trên SQLite in-memory, hiện đang là '{$connection}'. " .
                'Hãy chạy "php artisan config:clear" rồi thử lại.'
            );
        }

        return $app;
    }
}
