<?php

namespace Tests\Feature;

use App\Models\Meeting;
use App\Models\Opd;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PublicDocumentationUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin');
        Role::findOrCreate('admin_opd');
        Role::findOrCreate('pimpinan');
        Role::findOrCreate('pegawai');
    }

    protected function createMeeting(array $overrides = []): Meeting
    {
        $creator = User::factory()->create();
        $opd = Opd::create(['name' => 'Diskominfo', 'unit_id' => '101', 'is_active' => true]);

        return Meeting::create(array_merge([
            'opd_id' => $opd->id,
            'created_by' => $creator->id,
            'title' => 'Rapat Koordinasi SPBE',
            'agenda' => 'Evaluasi layanan digital',
            'date' => now()->toDateString(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'location' => 'Aula Diskominfo',
            'status' => 'ongoing',
            'documentation_token' => 'valid-token-1234567890',
        ], $overrides));
    }

    public function test_invalid_or_missing_token_returns_forbidden(): void
    {
        $meeting = $this->createMeeting();

        $this->get(route('meetings.upload-dokumentasi', [
            'meeting' => $meeting->id,
            'token' => 'wrong-token',
        ]))->assertStatus(403);
    }

    public function test_public_upload_page_is_accessible_for_ongoing_and_completed_meetings(): void
    {
        $ongoing = $this->createMeeting(['status' => 'ongoing']);
        $completed = $this->createMeeting(['status' => 'completed', 'documentation_token' => 'completed-token-123']);

        $this->get(route('meetings.upload-dokumentasi', [
            'meeting' => $ongoing->id,
            'token' => $ongoing->documentation_token,
        ]))->assertStatus(200)->assertSee('Unggah Dokumentasi');

        $this->get(route('meetings.upload-dokumentasi', [
            'meeting' => $completed->id,
            'token' => $completed->documentation_token,
        ]))->assertStatus(200)->assertSee('Unggah Dokumentasi');
    }

    public function test_public_upload_is_locked_when_signed_or_cancelled(): void
    {
        $signed = $this->createMeeting([
            'status' => 'completed',
            'photos_signed_at' => now(),
            'documentation_token' => 'signed-token-123',
        ]);

        $cancelled = $this->createMeeting([
            'status' => 'cancelled',
            'documentation_token' => 'cancelled-token-123',
        ]);

        $this->get(route('meetings.upload-dokumentasi', [
            'meeting' => $signed->id,
            'token' => $signed->documentation_token,
        ]))->assertStatus(200)->assertSee('Dokumentasi telah ditandatangani secara elektronik');

        $this->get(route('meetings.upload-dokumentasi', [
            'meeting' => $cancelled->id,
            'token' => $cancelled->documentation_token,
        ]))->assertStatus(200)->assertSee('Upload dokumentasi tidak tersedia');
    }

    public function test_public_guest_can_upload_documentation_photos_directly(): void
    {
        Storage::fake('public');

        $meeting = $this->createMeeting(['status' => 'ongoing']);
        $file = UploadedFile::fake()->image('rapat.jpg', 800, 600);

        Volt::test('meetings.upload-dokumentasi', [
            'meeting' => $meeting,
            'token' => $meeting->documentation_token,
        ])
            ->set('photos', [$file])
            ->call('savePhotos')
            ->assertHasNoErrors()
            ->assertSet('status', 'success')
            ->assertSet('uploadedCount', 1);

        $this->assertEquals(1, $meeting->photos()->count());
        $photo = $meeting->photos()->first();
        $this->assertNull($photo->uploaded_by);
        Storage::disk('public')->assertExists($photo->file);
    }

    public function test_regenerating_token_invalidates_previous_upload_link(): void
    {
        $meeting = $this->createMeeting();
        $oldToken = $meeting->documentation_token;

        $newToken = $meeting->regenerateDocumentationToken();

        $this->assertNotEquals($oldToken, $newToken);

        $this->get(route('meetings.upload-dokumentasi', [
            'meeting' => $meeting->id,
            'token' => $oldToken,
        ]))->assertStatus(403);

        $this->get(route('meetings.upload-dokumentasi', [
            'meeting' => $meeting->id,
            'token' => $newToken,
        ]))->assertStatus(200);
    }
}
