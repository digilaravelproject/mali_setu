<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Distinct LGD codes can share a spelling within the same taluka.
        Schema::table('localities', function (Blueprint $table) {
            $table->index(['taluka_id', 'name', 'type']);
            $table->index('name');
        });
        Schema::table('localities', fn (Blueprint $table) => $table->dropUnique(['taluka_id', 'name', 'type']));
    }

    public function down(): void
    {
        Schema::table('localities', fn (Blueprint $table) => $table->unique(['taluka_id', 'name', 'type']));
        Schema::table('localities', function (Blueprint $table) {
            $table->dropIndex(['taluka_id', 'name', 'type']);
            $table->dropIndex(['name']);
        });
    }
};
