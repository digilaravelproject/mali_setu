<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('webinars', function (Blueprint $table) {
            $table->string('host_name')->nullable();
            $table->text('host_details')->nullable();
            $table->boolean('scheduled_for_later')->default(false);
        });

        // The previous admin form submitted "draft" exclusively for Schedule for Later.
        DB::table('webinars')->where('status', 'draft')->whereNotNull('created_by')
            ->where('starts_at', '>', now())->select('id', 'agora_channel')
            ->chunkById(200, function ($rows) {
                $ids = $rows->filter(fn ($row) => str_starts_with($row->agora_channel, 'webinar_')
                    && Str::isUuid(substr($row->agora_channel, 8)))->pluck('id');
                DB::table('webinars')->whereIn('id', $ids)->where('status', 'draft')
                    ->update(['status' => 'published', 'scheduled_for_later' => true]);
            });
    }

    public function down(): void
    {
        DB::table('webinars')->where('scheduled_for_later', true)->where('status', 'published')
            ->where('starts_at', '>', now())->update(['status' => 'draft']);
        Schema::table('webinars', function (Blueprint $table) {
            $table->dropColumn(['host_name', 'host_details', 'scheduled_for_later']);
        });
    }
};
