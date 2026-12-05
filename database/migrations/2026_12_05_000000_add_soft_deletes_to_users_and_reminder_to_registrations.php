<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Giữ lại lịch sử đăng ký khi người dùng xóa tài khoản
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });

        // Đánh dấu đã gửi email nhắc lịch, tránh gửi trùng
        Schema::table('registrations', function (Blueprint $table) {
            $table->dateTime('reminder_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('reminder_sent_at');
        });
    }
};
