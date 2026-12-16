<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('report_entries', function (Blueprint $table): void {
            $table->string('visibility', 20)->default('PRIVATE')->after('responsible_name')->index();
            $table->string('share_token', 64)->nullable()->unique()->after('visibility');
        });
    }

    public function down(): void
    {
        Schema::table('report_entries', function (Blueprint $table): void {
            $table->dropUnique(['share_token']);
            $table->dropIndex(['visibility']);
            $table->dropColumn(['visibility', 'share_token']);
        });
    }
};
