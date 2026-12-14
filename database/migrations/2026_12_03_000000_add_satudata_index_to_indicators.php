<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indicators', function (Blueprint $table): void {
            $table->string('satudata_topic', 60)->nullable()->after('description')->index();
            $table->text('satudata_keywords')->nullable()->after('satudata_topic');
            $table->boolean('satudata_public')->default(false)->after('active')->index();
        });
    }

    public function down(): void
    {
        Schema::table('indicators', function (Blueprint $table): void {
            $table->dropIndex(['satudata_topic']);
            $table->dropIndex(['satudata_public']);
            $table->dropColumn(['satudata_topic', 'satudata_keywords', 'satudata_public']);
        });
    }
};
