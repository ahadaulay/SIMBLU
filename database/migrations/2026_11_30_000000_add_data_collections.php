<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_collections', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::table('reporting_cycles', function (Blueprint $table): void {
            $table->foreignId('collection_id')
                ->nullable()
                ->after('id')
                ->constrained('data_collections')
                ->restrictOnDelete();
        });

        // Existing yearly cycles become the first data collection so old reports keep their history.
        if (DB::table('reporting_cycles')->exists()) {
            $collectionId = DB::table('data_collections')->insertGetId([
                'name' => 'Data Kinerja Layanan Unit',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('reporting_cycles')->update(['collection_id' => $collectionId]);
        }

        // Each data collection may own the same year and quarter, so uniqueness moves to the owner.
        Schema::table('reporting_cycles', function (Blueprint $table): void {
            $table->dropUnique(['year']);
            $table->unique(['collection_id', 'year']);
        });

        Schema::table('reporting_periods', function (Blueprint $table): void {
            $table->dropUnique(['year', 'quarter']);
            $table->index(['year', 'quarter']);
            $table->unique(['cycle_id', 'quarter']);
        });
    }

    public function down(): void
    {
        // Rolling back fails on purpose when two data collections share a year, because the old schema cannot hold them.
        Schema::table('reporting_periods', function (Blueprint $table): void {
            $table->dropUnique(['cycle_id', 'quarter']);
            $table->dropIndex(['year', 'quarter']);
            $table->unique(['year', 'quarter']);
        });

        Schema::table('reporting_cycles', function (Blueprint $table): void {
            $table->dropUnique(['collection_id', 'year']);
            $table->unique('year');
        });

        Schema::table('reporting_cycles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('collection_id');
        });

        Schema::dropIfExists('data_collections');
    }
};
