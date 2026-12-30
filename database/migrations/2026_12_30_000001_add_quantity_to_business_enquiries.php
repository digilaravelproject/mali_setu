<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('business_enquiries', fn (Blueprint $table) => $table->unsignedInteger('quantity')->nullable());
    }

    public function down(): void
    {
        Schema::table('business_enquiries', fn (Blueprint $table) => $table->dropColumn('quantity'));
    }
};
