<?php

namespace Tests\Feature;

use App\Models\HelpVideo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpVideoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'video_test', 'database.connections.video_test' => [
            'driver' => 'sqlite', 'database' => ':memory:',
        ]]);
        (require database_path('migrations/2026_12_31_000002_create_help_videos_table.php'))->up();
    }

    public function test_video_lifecycle_and_public_visibility(): void
    {
        $fields = [
            'title' => 'Start here', 'description' => 'Learn the basics', 'category' => 'Getting Started',
            'video_url' => 'https://youtu.be/abcdefghijk', 'duration' => '00:15', 'is_active' => 1,
        ];
        $admin = (new User())->forceFill(['id' => 1, 'user_type' => 'admin', 'name' => 'Admin']);
        $this->actingAs($admin)->get('/admin/videos/create')->assertOk();
        $this->post('/admin/videos', $fields)->assertSessionHasNoErrors()->assertRedirect();
        $this->get('/admin/videos')->assertOk()->assertSee('Start here');
        $this->getJson('/api/videos')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.youtube_id', 'abcdefghijk');
        $this->getJson('/api/videos?category=Jobs')->assertJsonPath('total', 0);
        $this->getJson('/api/videos/1')->assertOk()->assertJsonPath('data.duration', '00:15');
        $this->patch('/admin/videos/1/toggle')->assertRedirect();
        $this->getJson('/api/videos/1')->assertNotFound();
        $this->getJson('/api/videos')->assertJsonPath('total', 0)->assertJsonCount(0, 'categories');

        Storage::fake('public');
        $fields['video_file'] = UploadedFile::fake()->create('demo.mp4', 50, 'video/mp4');
        $this->put('/admin/videos/1', $fields)->assertSessionHasNoErrors()->assertRedirect();
        $path = HelpVideo::firstOrFail()->source;
        Storage::disk('public')->assertExists($path);
        $this->delete('/admin/videos/1')->assertRedirect();
        Storage::disk('public')->assertMissing($path);
        $this->assertDatabaseCount('help_videos', 0);
    }

    private function memberWithLayout(): User
    {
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
            $table->string('title');
            $table->string('description');
            $table->integer('raised_amount')->default(0);
            $table->integer('target_amount')->default(100);
            $table->timestamps();
        });
        $member = (new User())->forceFill(['id' => 2, 'user_type' => 'general', 'name' => 'Member']);
        $member->setRelation('matrimonyProfile', null);
        return $member;
    }

    public function test_copied_link_opens_only_the_requested_active_cause(): void
    {
        $member = $this->memberWithLayout();
        $admin = (new User())->forceFill(['id' => 1, 'user_type' => 'admin', 'name' => 'Admin']);
        $cause = \App\Models\DonationCause::create([
            'title' => 'Education', 'description' => 'Support students', 'urgency' => 'high', 'status' => 'active',
        ]);
        $url = route('dashboard', ['donate' => 1, 'cause_id' => $cause->id]);
        $this->actingAs($admin)->get('/admin/donations/causes')->assertOk()->assertSee($url)->assertSee('Copy link');
        $this->mock(\App\Http\Controllers\DashboardController::class)
            ->shouldReceive('index')->andReturnUsing(fn () => view('layouts.app'));
        $this->actingAs($member)->get($url)->assertOk()->assertSee('openDonationPaymentForm(JSON.parse', false);
        $cause->update(['status' => 'inactive']);
        $this->get($url)->assertOk()->assertDontSee('openDonationPaymentForm(JSON.parse', false)
            ->assertSee("document.getElementById('donationUnavailable').hidden = false", false);
    }

    public function test_member_help_pages(): void
    {
        $member = $this->memberWithLayout();
        $video = HelpVideo::create(['title' => 'Get started', 'description' => 'Welcome', 'category' => 'Basics',
            'source' => 'https://example.com/guide.mp4', 'duration' => '00:15']);
        $this->actingAs($member)->get('/help')->assertOk()->assertSee('Get started');
        $this->get('/help/1')->assertOk()->assertSee('guide.mp4');
        $video->update(['is_active' => false]);
        $this->get('/help/1')->assertNotFound();
        $this->postJson('/admin/videos', [])->assertForbidden();
    }
}
