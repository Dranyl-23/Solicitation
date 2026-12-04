<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fundraising_expenses', function (Blueprint $table): void {
            $table->softDeletes()->after('updated_at')->index();
        });
    }

    public function down(): void
    {
        Schema::table('fundraising_expenses', function (Blueprint $table): void {
            $table->dropIndex(['deleted_at']);
            $table->dropSoftDeletes();
        });
    }
};
