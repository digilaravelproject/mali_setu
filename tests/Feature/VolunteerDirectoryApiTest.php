<?php

namespace Tests\Feature;

use App\Models\District;
use App\Models\Locality;
use App\Models\Referral;
use App\Models\State;
use App\Models\Taluka;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Models\VolunteerReferralProfile;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class VolunteerDirectoryApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'volunteer_directory_testing');
        config()->set('database.connections.volunteer_directory_testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
        DB::purge('volunteer_directory_testing');
        DB::setDefaultConnection('volunteer_directory_testing');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('password');
            $table->string('user_type')->default('general');
            $table->string('status')->default('active');
            $table->string('reffral_code')->nullable();
            $table->string('photo')->nullable();
            $table->string('occupation')->nullable();
            $table->string('designation')->nullable();
            $table->timestamps();
        });
        Schema::create('volunteer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('skills')->nullable();
            $table->text('experience')->nullable();
            $table->string('availability')->nullable();
            $table->string('location')->nullable();
            $table->text('bio')->nullable();
            $table->text('interests')->nullable();
            $table->string('status');
            $table->timestamps();
        });
        Schema::create('states', function (Blueprint $table) {
            $table->id(); $table->string('external_code')->nullable(); $table->string('name'); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('districts', function (Blueprint $table) {
            $table->id(); $table->foreignId('state_id'); $table->string('name'); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('talukas', function (Blueprint $table) {
            $table->id(); $table->foreignId('district_id'); $table->string('name'); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('localities', function (Blueprint $table) {
            $table->id(); $table->foreignId('taluka_id'); $table->string('name'); $table->string('type')->default('city'); $table->boolean('is_active')->default(true); $table->timestamps();
        });
        Schema::create('volunteer_referral_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique();
            $table->integer('commission_points')->default(0);
            $table->string('commission_mode')->default('default');
            $table->text('role_commission_points')->nullable();
            $table->foreignId('state_id')->nullable();
            $table->foreignId('district_id')->nullable();
            $table->foreignId('taluka_id')->nullable();
            $table->foreignId('locality_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_user_id');
            $table->foreignId('referred_user_id');
            $table->string('referral_code_used');
            $table->integer('commission_points')->default(0);
            $table->string('status')->default('active');
            $table->timestamps();
        });
    }

    public function test_list_search_and_show_include_details_location_and_referral_count(): void
    {
        $state = State::create(['external_code' => 'MH', 'name' => 'Maharashtra']);
        $district = District::create(['state_id' => $state->id, 'name' => 'Pune']);
        $taluka = Taluka::create(['district_id' => $district->id, 'name' => 'Haveli']);
        $city = Locality::create(['taluka_id' => $taluka->id, 'name' => 'Wagholi', 'type' => 'city']);

        $volunteerId = DB::table('users')->insertGetId([
            'name' => 'Asha Patil', 'email' => 'asha@example.test', 'phone' => '9000000001',
            'password' => 'secret', 'user_type' => 'volunteer', 'status' => 'active', 'reffral_code' => 'MSU1',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $volunteer = User::findOrFail($volunteerId);
        VolunteerProfile::create(['user_id' => $volunteer->id, 'skills' => 'teaching', 'status' => 'active']);
        VolunteerReferralProfile::create([
            'user_id' => $volunteer->id, 'state_id' => $state->id, 'district_id' => $district->id,
            'taluka_id' => $taluka->id, 'locality_id' => $city->id,
        ]);
        $referredId = DB::table('users')->insertGetId([
            'name' => 'Referred User', 'email' => 'member@example.test', 'password' => 'secret',
            'user_type' => 'general', 'status' => 'active', 'reffral_code' => 'MSU2',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $referred = User::findOrFail($referredId);
        Referral::create([
            'referrer_user_id' => $volunteer->id, 'referred_user_id' => $referred->id,
            'referral_code_used' => 'MSU1', 'status' => 'active',
        ]);

        $this->getJson('/api/volunteers')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.name', 'Asha Patil')
            ->assertJsonPath('data.data.0.referral_count', 1);

        $this->getJson('/api/volunteers/search?state=Maharashtra&district=Pune&taluke=Haveli&city=Wagholi')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.location.state.name', 'Maharashtra');

        $this->getJson('/api/volunteers/'.$volunteer->id)
            ->assertOk()
            ->assertJsonPath('data.id', $volunteer->id)
            ->assertJsonPath('data.volunteer_profile.skills', 'teaching')
            ->assertJsonPath('data.referral_count', 1);

        $this->getJson('/api/volunteers/999')->assertNotFound();
    }
}
