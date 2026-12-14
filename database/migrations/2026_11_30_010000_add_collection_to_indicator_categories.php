<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->foreignId('collection_id')
                ->nullable()
                ->after('id')
                ->constrained('data_collections')
                ->restrictOnDelete();
        });

        // Existing categories belong to the first indicator data, which holds the old reports.
        if (DB::table('indicator_categories')->exists()) {
            $collectionId = DB::table('data_collections')
                ->where('name', 'Data Kinerja Layanan Unit')
                ->value('id');

            $collectionId ??= DB::table('data_collections')->insertGetId([
                'name' => 'Data Kinerja Layanan Unit',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('indicator_categories')->update(['collection_id' => $collectionId]);
        }

        // Each indicator data may reuse a category code, so uniqueness moves to the owner.
        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropUnique(['code']);
            $table->unique(['collection_id', 'code']);
        });
    }

    public function down(): void
    {
        // Rolling back fails on purpose when two indicator data share a category code.
        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropUnique(['collection_id', 'code']);
            $table->unique('code');
        });

        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('collection_id');
        });
    }
};
