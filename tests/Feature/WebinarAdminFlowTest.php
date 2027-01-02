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
        foreach (glob(database_path('migrations/2026_*webinar*.php')) as $file) {
            (require $file)->up();
        }
        $this->actingAs((new User())->forceFill(['id' => 1, 'name' => 'Host admin', 'user_type' => 'admin']));
    }

    private function migrateHost(): void
    {
        (require database_path('migrations/2027_01_02_000001_add_webinar_host_and_schedule.php'))->up();
    }

    private function sessionData(): array
    {
        return [
            'title' => 'Training', 'description' => 'A session', 'categories' => ['business'],
            'duration_minutes' => 60, 'webinar_date' => now()->addDays(2)->format('Y-m-d'),
            'webinar_time' => '14:15', 'status' => 'scheduled', 'meeting_provider' => 'agora',
            'audience' => 'all', 'access_type' => 'free', 'host_name' => 'Asha Patil', 'host_details' => 'Trainer',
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
            ->assertJsonPath('data.data.0.host_name', 'Asha Patil')->assertJsonPath('data.data.0.webinar_status', 'upcoming');
        $this->getJson('/api/webinars/upcoming')->assertOk()->assertJsonPath('data.0.host_details', 'Trainer');
        $form['host_details'] = 'Guest trainer';
        $this->put('/admin/webinars/1', $form)->assertSessionHasNoErrors()->assertRedirect();
        $this->getJson('/api/webinars/1')->assertOk()->assertJsonPath('data.host_details', 'Guest trainer');
        $form['webinar_date'] = now()->subDay()->toDateString();
        $this->post('/admin/webinars', $form)->assertSessionHasErrors('webinar_date');
        $this->postJson('/admin/webinars/1/go-live/attendance', ['joined' => 3])->assertForbidden();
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
