<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Webinar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebinarAdminFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'meeting_test',
            'database.connections.meeting_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'services.agora.app_id' => 'test',
            'services.agora.app_certificate' => 'test',
        ]);
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, name TEXT, photo TEXT, email TEXT)');
        DB::table('users')->insert(['id' => 1, 'name' => 'Host admin', 'email' => 'private@example.test']);
        foreach (glob(database_path('migrations/2026_*webinar*.php')) as $file) {
            (require $file)->up();
        }
        $this->actingAs((new User())->forceFill(['id' => 1, 'name' => 'Host admin', 'user_type' => 'admin']));
    }

    private function migrateHost(): void
    {
        (require database_path('migrations/2027_01_02_000001_add_webinar_host_and_schedule.php'))->up();
        (require database_path('migrations/2027_01_02_000002_create_webinar_attendees_table.php'))->up();
    }

    private function sessionData(): array
    {
        return [
            'title' => 'Training', 'description' => 'A session', 'categories' => ['business'],
            'duration_minutes' => 60, 'webinar_date' => now()->addDays(2)->format('Y-m-d'),
            'webinar_time' => '14:15', 'status' => 'scheduled', 'meeting_provider' => 'agora',
            'audience' => 'all', 'access_type' => 'free', 'host_name' => 'Asha Patil', 'host_details' => 'Trainer',
            'speaker_name' => 'Guest speaker', 'agenda' => 'Questions and answers',
        ];
    }

    public function test_schedule_edit_and_api_fields(): void
    {
        $this->migrateHost();
        $form = $this->sessionData();
        $this->post('/admin/webinars', $form)->assertSessionHasNoErrors()->assertRedirect();
        $webinar = Webinar::firstOrFail();
        $this->view('admin.webinars.form', [
            'webinar' => $webinar, 'businessPlans' => collect(), 'matrimonyPlans' => collect(),
            'providerStatuses' => ['agora' => true, 'daily' => false],
        ])->assertSee('value="scheduled" checked', false)->assertSee('Asha Patil')->assertSee('Trainer');
        $this->assertFalse($webinar->attendeeCanJoin());
        $this->assertSame('14:15:00', $webinar->starts_at->timezone(config('app.webinar_timezone'))->format('H:i:s'));
        $this->getJson('/api/webinars?status=upcoming&search=Asha')->assertOk()
            ->assertJsonPath('data.data.0.speaker_name', 'Guest speaker')
            ->assertJsonPath('data.data.0.agenda', 'Questions and answers')
            ->assertJsonPath('data.data.0.host_details', 'Trainer')
            ->assertJsonPath('data.data.0.host_name', 'Asha Patil')->assertJsonPath('data.data.0.webinar_status', 'upcoming');
        $this->getJson('/api/webinars/upcoming')->assertOk()->assertJsonPath('data.0.host_details', 'Trainer');
        $form['host_details'] = 'Guest trainer';
        $this->put('/admin/webinars/1', $form)->assertSessionHasNoErrors()->assertRedirect();
        $this->getJson('/api/webinars/1')->assertOk()->assertJsonPath('data.host_details', 'Guest trainer');
        $form['webinar_date'] = now()->subDay()->toDateString();
        $this->post('/admin/webinars', $form)->assertSessionHasErrors('webinar_date');
        $this->postJson('/admin/webinars/1/go-live/attendance', ['joined' => 3])->assertForbidden();
    }

    public function test_old_webinars_have_explicit_display_defaults_without_exposing_creator_data(): void
    {
        $this->migrateHost();
        $this->post('/admin/webinars', $this->sessionData())->assertSessionHasNoErrors();
        Webinar::firstOrFail()->update(['host_name' => null, 'host_details' => null, 'speaker_name' => null, 'agenda' => null]);
        $this->getJson('/api/webinars?per_page=12&page=1')->assertOk()
            ->assertJsonPath('data.data.0.host_name', 'Host admin')
            ->assertJsonPath('data.data.0.host_details', '')
            ->assertJsonPath('data.data.0.speaker_name', 'Host admin')
            ->assertJsonPath('data.data.0.agenda', 'A session')
            ->assertJsonCount(4, 'data.data.0.presentation_defaults')
            ->assertDontSee('private@example.test');
    }

    public function test_participants_include_each_member_once_and_preserve_previous_attendance(): void
    {
        $this->migrateHost();
        $this->post('/admin/webinars', $this->sessionData())->assertSessionHasNoErrors();
        $webinar = Webinar::firstOrFail();
        $webinar->update(['starts_at' => now()->subMinute(), 'require_registration' => true]);
        foreach ([2 => 'A registered', 3 => 'B both', 4 => 'C live', 5 => 'Unrelated'] as $id => $name) {
            DB::table('users')->insert(compact('id', 'name'));
        }
        foreach ([2, 3] as $id) {
            $webinar->registrations()->create(['user_id' => $id]);
        }

        $url = '/api/webinars/1/participants';
        $report = '/admin/webinars/1/go-live/attendance';
        $this->postJson($report, ['joined' => 2, 'member_ids' => [3, 3, 4]])->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonPath('total', 4)
            ->assertJsonPath('data.host.name', 'Asha Patil')->assertJsonPath('data.host.details', 'Trainer')
            ->assertJsonPath('data.host.is_live', true)->assertJsonPath('data.joined_count', 2)
            ->assertJsonPath('data.registrations_count', 2)->assertJsonCount(3, 'data.members')
            ->assertJsonPath('data.members.0.is_live', false)->assertJsonPath('data.members.1.is_registered', true)
            ->assertJsonPath('data.members.2.is_registered', false)->assertJsonPath('data.members.2.is_live', true)
            ->assertDontSee('Unrelated')->assertDontSee('private@example.test');
        $this->postJson($report, ['joined' => 0, 'member_ids' => [], 'leaving' => true])->assertNoContent();
        $this->getJson($url)->assertJsonPath('data.joined_count', 0)->assertJsonCount(3, 'data.members');
        $member = (new User)->forceFill(['id' => 5, 'user_type' => 'general', 'caste_verification_status' => 'approved']);
        $member->setRelation('business', null)->setRelation('matrimonyProfile', null);
        $this->actingAs($member)->getJson($url)->assertForbidden();
        $webinar->registrations()->create(['user_id' => 5]);
        $this->getJson($url)->assertOk();
        $webinar->update(['status' => 'draft']);
        $this->getJson($url)->assertNotFound();
        auth()->forgetGuards();
        $this->getJson($url)->assertUnauthorized();
    }

    public function test_legacy_future_schedules_recovered_without_exposing_other_drafts(): void
    {
        $row = ['title' => 'Legacy', 'description' => 'Class', 'created_by' => 1, 'agora_link' => 'join',
            'starts_at' => now()->addDay(), 'status' => 'draft'];
        foreach (range(1, 4) as $i) {
            DB::table('webinars')->insert(['agora_channel' => 'webinar_'.Str::uuid()] + $row);
        }
        DB::table('webinars')->insert(['agora_channel' => 'unpublished'] + $row);
        DB::table('webinars')->insert(['agora_channel' => 'webinar_'.Str::uuid(), 'starts_at' => now()->subDay()] + $row);
        $this->migrateHost();
        $this->getJson('/api/webinars/upcoming')->assertOk()->assertJsonCount(4, 'data');
        $this->getJson('/api/webinars/5')->assertNotFound();
        $this->getJson('/api/webinars/6')->assertNotFound();
    }

    public function test_live_listing_and_registration_changes_are_independent(): void
    {
        $this->migrateHost();
        $this->post('/admin/webinars', $this->sessionData())->assertSessionHasNoErrors();
        $webinar = Webinar::firstOrFail();
        $webinar->update(['starts_at' => now()->subMinutes(2)]);
        $this->getJson('/api/webinars?status=live')->assertJsonPath('data.total', 1);
        $this->getJson('/api/webinars?status=completed')->assertJsonPath('data.total', 0);
        $this->get('/admin/webinars?tab=live')->assertOk()->assertSee('Joined now')->assertSee('data-count-id="1"', false);
        $this->get('/admin/webinars/1/go-live')->assertOk()->assertSee('function positionMenu()', false)
            ->assertSee('function trackAttendance', false);
        $counts = '/admin/webinars/counts?ids[]=1';
        $url = '/admin/webinars/1/go-live/attendance';
        $registration = $webinar->registrations()->create(['user_id' => 5]);
        $this->postJson($url, ['joined' => 3])->assertNoContent();
        $this->getJson($counts)->assertOk()->assertJsonPath('data.0.registrations_count', 1)
            ->assertJsonPath('data.0.joined_count', 3);
        $registration->delete();
        $this->postJson($url, ['joined' => 1])->assertNoContent();
        $this->getJson($counts)->assertJsonPath('data.0.registrations_count', 0)->assertJsonPath('data.0.joined_count', 1);
        $this->travel(46)->seconds();
        $this->getJson($counts)->assertJsonPath('data.0.joined_count', 0);
        $this->postJson($url, ['joined' => -1])->assertUnprocessable();
        $this->actingAs((new User())->forceFill(['id' => 2, 'user_type' => 'general']));
        $this->getJson($counts)->assertForbidden();
        $this->postJson($url, ['joined' => 4])->assertForbidden();
    }
}
