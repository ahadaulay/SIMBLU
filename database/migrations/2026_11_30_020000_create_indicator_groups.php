<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL does not roll back DDL, so every step checks what a failed earlier run already did.
        if (! Schema::hasTable('indicator_groups')) {
            Schema::create('indicator_groups', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique();
                $table->foreignId('created_by')->nullable()->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('indicator_categories', 'group_id')) {
            Schema::table('indicator_categories', function (Blueprint $table): void {
                $table->foreignId('group_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('indicator_groups')
                    ->restrictOnDelete();
            });
        }

        if (! Schema::hasColumn('indicator_categories', 'collection_id')) {
            return;
        }

        // Indicator data is now separate from data collections; keep each old grouping under its own name.
        $collections = DB::table('data_collections')->pluck('name', 'id');
        $collectionIds = DB::table('indicator_categories')
            ->whereNull('group_id')
            ->select('collection_id')
            ->distinct()
            ->pluck('collection_id');

        foreach ($collectionIds as $collectionId) {
            $name = 'Indikator '.($collections[$collectionId] ?? 'Data Kinerja Layanan Unit');
            $groupId = DB::table('indicator_groups')->where('name', $name)->value('id')
                ?? DB::table('indicator_groups')->insertGetId([
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('indicator_categories')
                ->whereNull('group_id')
                ->when(
                    $collectionId === null,
                    fn ($query) => $query->whereNull('collection_id'),
                    fn ($query) => $query->where('collection_id', $collectionId),
                )
                ->update(['group_id' => $groupId]);
        }

        // The foreign key uses the compound unique index, so it must be dropped first.
        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropForeign(['collection_id']);
        });

        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropUnique(['collection_id', 'code']);
            $table->unique(['group_id', 'code']);
        });

        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropColumn('collection_id');
        });
    }

    public function down(): void
    {
        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->foreignId('collection_id')
                ->nullable()
                ->after('id')
                ->constrained('data_collections')
                ->restrictOnDelete();
        });

        // Map back by name; groups created after the split have no data collection and stay empty.
        foreach (DB::table('indicator_groups')->get(['id', 'name']) as $group) {
            $collectionId = DB::table('data_collections')
                ->where('name', preg_replace('/^Indikator /u', '', $group->name))
                ->value('id');

            DB::table('indicator_categories')
                ->where('group_id', $group->id)
                ->update(['collection_id' => $collectionId]);
        }

        // The foreign key uses the compound unique index, so it must be dropped first.
        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropForeign(['group_id']);
        });

        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropUnique(['group_id', 'code']);
            $table->unique(['collection_id', 'code']);
        });

        Schema::table('indicator_categories', function (Blueprint $table): void {
            $table->dropColumn('group_id');
        });

        Schema::dropIfExists('indicator_groups');
    }
};
