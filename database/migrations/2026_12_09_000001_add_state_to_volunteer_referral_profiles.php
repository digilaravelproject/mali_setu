<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('volunteer_referral_profiles', function (Blueprint $table) {
            $table->foreignId('state_id')->nullable()->after('role_commission_points')->constrained()->nullOnDelete();
        });

        DB::table('volunteer_referral_profiles')
            ->whereNotNull('district_id')
            ->update([
                'state_id' => DB::raw('(SELECT state_id FROM districts WHERE districts.id = volunteer_referral_profiles.district_id)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('volunteer_referral_profiles', fn (Blueprint $table) => $table->dropConstrainedForeignId('state_id'));
    }
};
