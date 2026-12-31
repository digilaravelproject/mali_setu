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
            $table->unsignedBigInteger('milestone_points')->default(0);
        });

        // Start at current earnings so deployment doesn't send historical rewards.
        DB::table('volunteer_referral_profiles')->update([
            'milestone_points' => DB::raw("(SELECT COALESCE(SUM(commission_points), 0)
                FROM referrals WHERE referrer_user_id = volunteer_referral_profiles.user_id
                AND status = 'active')"),
        ]);
    }

    public function down(): void
    {
        Schema::table('volunteer_referral_profiles', fn (Blueprint $table) => $table->dropColumn('milestone_points'));
    }
};
