<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HomepageRedesignTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'homepage_testing');
        config()->set('database.connections.homepage_testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);
        DB::purge('homepage_testing');
        DB::setDefaultConnection('homepage_testing');

        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('photo')->nullable(); $table->timestamps();
        });
        Schema::create('matrimony_profiles', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id')->nullable(); $table->string('approval_status')->nullable(); $table->timestamp('approved_at')->nullable();
            $table->integer('age')->nullable(); $table->text('personal_details')->nullable(); $table->text('education_details')->nullable(); $table->text('professional_details')->nullable(); $table->text('location_details')->nullable(); $table->timestamps();
        });
        Schema::create('businesses', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('category_id')->nullable(); $table->string('verification_status')->nullable(); $table->timestamp('verified_at')->nullable();
            $table->string('business_name')->nullable(); $table->text('description')->nullable(); $table->text('photo')->nullable(); $table->string('city')->nullable(); $table->string('district')->nullable(); $table->timestamps();
        });
        Schema::create('business_categories', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id')->nullable(); $table->boolean('is_active')->default(true); $table->string('status')->nullable(); $table->timestamp('application_deadline')->nullable();
            $table->string('title')->nullable(); $table->string('employment_type')->nullable(); $table->string('job_type')->nullable(); $table->string('location')->nullable(); $table->string('experience_level')->nullable(); $table->timestamps();
        });
        Schema::create('volunteer_profiles', function (Blueprint $table) {
            $table->id(); $table->string('status')->nullable(); $table->timestamps();
        });
        Schema::create('volunteer_opportunities', function (Blueprint $table) {
            $table->id(); $table->string('status')->nullable(); $table->date('start_date')->nullable(); $table->date('end_date')->nullable(); $table->string('title')->nullable(); $table->string('location')->nullable(); $table->text('description')->nullable(); $table->timestamps();
        });
        Schema::create('blog_categories', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->timestamps();
        });
        Schema::create('blogs', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('user_id')->nullable(); $table->unsignedBigInteger('blog_type')->nullable(); $table->boolean('is_active')->default(true);
            $table->string('title')->nullable(); $table->text('description')->nullable(); $table->text('media_path')->nullable(); $table->timestamps();
        });
        Schema::create('webinars', function (Blueprint $table) {
            $table->id(); $table->string('status')->nullable(); $table->timestamp('starts_at')->nullable(); $table->integer('duration_minutes')->default(60);
            $table->string('title')->nullable(); $table->string('category')->nullable(); $table->text('description')->nullable(); $table->string('banner_path')->nullable(); $table->timestamps();
        });
        Schema::create('webinar_registrations', function (Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('webinar_id'); $table->timestamps();
        });
    }

    public function test_public_homepage_renders_with_real_data_empty_states(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('One Community.')
            ->assertSee('Endless Opportunities.')
            ->assertSee('Profiles are being reviewed')
            ->assertSee('No active jobs right now')
            ->assertSee('No upcoming webinars')
            ->assertSee('css/mali-setu-theme.css');
    }

    public function test_public_homepage_renders_available_live_content(): void
    {
        $now = now();
        $userId = DB::table('users')->insertGetId(['name' => 'Profile Member', 'created_at' => $now, 'updated_at' => $now]);
        $categoryId = DB::table('business_categories')->insertGetId(['name' => 'Agriculture', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
        $businessId = DB::table('businesses')->insertGetId([
            'category_id' => $categoryId, 'verification_status' => 'approved', 'verified_at' => $now,
            'business_name' => 'Green Fields', 'description' => 'Trusted agricultural services.', 'city' => 'Pune',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('matrimony_profiles')->insert([
            'user_id' => $userId, 'approval_status' => 'approved', 'approved_at' => $now, 'age' => 28,
            'personal_details' => json_encode(['first_name' => 'Profile', 'last_name' => 'Member']),
            'location_details' => json_encode(['city' => 'Pune']), 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('job_postings')->insert([
            'business_id' => $businessId, 'is_active' => true, 'status' => 'approved', 'title' => 'Field Coordinator',
            'location' => 'Pune', 'employment_type' => 'Full time', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('volunteer_opportunities')->insert([
            'status' => 'active', 'title' => 'Community Drive', 'description' => 'Support a local community activity.',
            'start_date' => today()->addDay(), 'end_date' => today()->addWeek(), 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('blogs')->insert([
            'user_id' => $userId, 'is_active' => true, 'title' => 'Growing Together', 'description' => 'A community story.',
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('webinars')->insert([
            'status' => 'published', 'starts_at' => now()->addDay(), 'duration_minutes' => 60,
            'title' => 'Community Leadership', 'category' => 'other', 'description' => 'A live community session.',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Profile Member')
            ->assertSee('Green Fields')
            ->assertSee('Field Coordinator')
            ->assertSee('Community Drive')
            ->assertSee('Growing Together')
            ->assertSee('Community Leadership');
    }
}
