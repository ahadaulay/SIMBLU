<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('gedungs');
    }

    public function down(): void
    {
        // Unused legacy table is not recreated on rollback.
    }
};
