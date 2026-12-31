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

    private function assigned(string $name, array $area, bool $volunteer = true, string $status = 'active'): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => $name, 'email' => $name.'@example.test', 'password' => 'secret',
            'user_type' => $volunteer ? 'volunteer' : 'general',
        ]);
        if ($volunteer) {
            VolunteerProfile::create(['user_id' => $id, 'status' => $status, 'skills' => 'Teaching']);
        }
        VolunteerReferralProfile::create(['user_id' => $id] + $area);

        return User::findOrFail($id);
    }

    public function test_tree_follows_allocations_and_limits_public_results_to_active_volunteers(): void
    {
        $state = ['state_id' => State::create(['name' => 'Maharashtra'])->id];
        $district = $state + ['district_id' => District::create($state + ['name' => 'Latur'])->id];
        $taluka = $district + ['taluka_id' => Taluka::create($district + ['name' => 'Ahmedpur'])->id];
        $village = $taluka + ['locality_id' => Locality::create($taluka + ['name' => 'Example Village', 'type' => 'village'])->id];
        $root = $this->assigned('StateLead', $state);
        $this->assigned('Peer', $state);
        $head = $this->assigned('DistrictLead', $district);
        $sub = $this->assigned('TalukaLead', $taluka);
        $leaf = $this->assigned('LocalLead', $village);
        $this->assigned('SecondLocal', $village);
        $this->assigned('Outside', ['state_id' => State::create(['name' => 'Other'])->id]);
        $member = $this->assigned('RegularMember', $village, false);
        $this->assigned('Inactive', $village, true, 'inactive');
        $unassigned = $this->assigned('Unassigned', []);

        $this->getJson("/api/volunteers/$root->id/tree")->assertOk()->assertJsonPath('total', 4)
            ->assertJsonPath('data.children.0.area.name', 'Latur')
            ->assertJsonPath('data.children.0.members.0.id', $head->id)
            ->assertJsonPath('data.children.0.children.0.children.0.area.type', 'village')
            ->assertJsonCount(2, 'data.children.0.children.0.children.0.members')
            ->assertDontSee('Peer')->assertDontSee('RegularMember')->assertDontSee('Inactive')->assertDontSee('email');
        foreach ([[$head, 3], [$sub, 2], [$leaf, 0], [$unassigned, 0]] as [$person, $total]) {
            $this->getJson("/api/volunteers/$person->id/tree")->assertOk()->assertJsonPath('total', $total);
        }
        $this->getJson("/api/volunteers/$member->id/tree")->assertNotFound();
        $this->getJson('/api/volunteers/9999/tree')->assertNotFound();
        $this->actingAs($member)->getJson("/admin/users/$root->id/tree")->assertForbidden();
        $admin = (new User())->forceFill(['id' => 200, 'user_type' => 'admin', 'name' => 'Admin']);
        $this->actingAs($admin)->get("/admin/users/$root->id/tree")->assertOk()
            ->assertSee('RegularMember')->assertSee('DistrictLead')->assertDontSee('Outside');

        $this->view('admin._tree_action', ['treeUser' => $root])
            ->assertSee(route('admin.users.tree', $root->id));
        $this->actingAs($member);
        $this->view('admin._tree_action', ['treeUser' => $root])->assertDontSee('fa-sitemap');

        $head->volunteer->update(['status' => 'inactive']);
        $this->getJson("/api/volunteers/$root->id/tree")->assertOk()->assertJsonPath('total', 3)
            ->assertJsonCount(0, 'data.children.0.members')
            ->assertJsonPath('data.children.0.children.0.members.0.name', 'TalukaLead');

        Schema::create('notifications', function ($table) {
            $table->id();
            $table->integer('user_id');
            $table->boolean('is_read');
            $table->timestamps();
        });
        Schema::create('donation_causes', function ($table) {
            $table->id();
            $table->string('status');
            $table->string('urgency');
            $table->timestamps();
        });
        $member->setRelation('matrimonyProfile', null);
        $this->actingAs($member)->get('/dashboard/volunteers/directory?'.http_build_query($village))
            ->assertOk()->assertSee('LocalLead')->assertDontSee('TalukaLead')->assertSee('SecondLocal');
        $this->get("/dashboard/volunteers/directory/$leaf->id")->assertOk()->assertSee('Teaching');
        $this->get("/dashboard/volunteers/directory/$root->id/tree")->assertOk()
            ->assertSee('LocalLead')->assertSee('Example Village')->assertDontSee('Inactive');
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
