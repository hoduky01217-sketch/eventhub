<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Giá vé (VND), 0 là miễn phí
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedInteger('price')->default(0);
        });

        // Hạn giữ chỗ khi đang chờ thanh toán
        Schema::table('registrations', function (Blueprint $table) {
            $table->dateTime('payment_expires_at')->nullable();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')
                ->constrained('registrations')
                ->cascadeOnDelete();

            $table->string('order_id', 64)->unique();
            $table->unsignedInteger('amount');
            $table->string('method', 30);
            $table->string('status', 20)->default('pending');
            $table->text('pay_url')->nullable();
            $table->string('trans_id', 40)->nullable();
            $table->integer('result_code')->nullable();
            $table->string('message')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('payment_expires_at');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
