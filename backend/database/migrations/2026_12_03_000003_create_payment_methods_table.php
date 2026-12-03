<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('channel_type', 32)->index();
            $table->string('account_name', 160);
            $table->string('account_number', 100);
            $table->string('bank_name', 120)->nullable();
            $table->text('instructions')->nullable();
            $table->string('qr_image_path', 255)->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
