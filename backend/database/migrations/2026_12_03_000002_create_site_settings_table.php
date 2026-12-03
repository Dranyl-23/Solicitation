<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('site_title', 160)->default('My Graduation Journey');
            $table->string('tagline', 280)->nullable();
            $table->string('owner_display_name', 120)->nullable();
            $table->string('story_title', 180)->nullable();
            $table->longText('story_body')->nullable();
            $table->string('portrait_path', 255)->nullable();
            $table->decimal('goal_amount', 12, 2)->default(30000.00);
            $table->char('currency', 3)->default('PHP');
            $table->string('contact_email', 191)->nullable();
            $table->text('contact_note')->nullable();
            $table->longText('privacy_policy')->nullable();
            $table->longText('donation_policy')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
