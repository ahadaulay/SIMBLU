<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            DB::table('users')
                ->where('role', 'ADMIN')
                ->update(['role' => 'SUPERADMIN']);
        }

        if (! Schema::hasTable('indicator_group_user')) {
            Schema::create('indicator_group_user', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('indicator_group_id')
                    ->constrained('indicator_groups')
                    ->cascadeOnDelete();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->foreignId('granted_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();
                $table->unique(['indicator_group_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('data_collection_user')) {
            Schema::create('data_collection_user', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('data_collection_id')
                    ->constrained('data_collections')
                    ->cascadeOnDelete();
                $table->foreignId('user_id')
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->foreignId('granted_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
                $table->timestamps();
                $table->unique(['data_collection_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('data_collection_user');
        Schema::dropIfExists('indicator_group_user');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'role')) {
            DB::table('users')
                ->where('role', 'SUPERADMIN')
                ->update(['role' => 'ADMIN']);
        }
    }
};
