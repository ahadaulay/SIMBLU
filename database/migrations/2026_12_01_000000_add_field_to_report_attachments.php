<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A file column of an indicator row points to its upload by row key and field code.
        Schema::table('report_attachments', function (Blueprint $table): void {
            $table->string('row_key', 100)->nullable()->after('entry_id');
            $table->string('field_code', 30)->nullable()->after('row_key');
            $table->index(['entry_id', 'row_key', 'field_code']);
        });
    }

    public function down(): void
    {
        Schema::table('report_attachments', function (Blueprint $table): void {
            $table->dropIndex(['entry_id', 'row_key', 'field_code']);
            $table->dropColumn(['row_key', 'field_code']);
        });
    }
};
