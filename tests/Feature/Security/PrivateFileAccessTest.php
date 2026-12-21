<?php

namespace Tests\Feature\Security;

use App\Models\InformationSheet;
use App\Models\Roadblock;
use App\Models\Startup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * IAS2 control C-01: authorized delivery of founder uploads.
 * Covers TC-09 (guest refused), TC-10 (owner and admin allowed),
 * TC-11 (another founder refused with 404).
 */
class PrivateFileAccessTest extends TestCase
{
    use RefreshDatabase;

    private function sheetFileFor(User $founder): string
    {
        $startup = Startup::factory()->create(['user_id' => $founder->id]);
        $sheet = InformationSheet::factory()->create(['startup_id' => $startup->startup_id]);
        $path = "information-sheets/{$sheet->info_sheet_id}/doc.pdf";
        Storage::disk('public')->put($path, 'SYNTHETIC-FILE-BYTES');

        return $path;
    }

    private function founder(): User
    {
        return User::factory()->create(['role' => 'Startup', 'account_status' => 'Active']);
    }

    public function test_tc09_guest_is_refused_and_gets_no_file_bytes(): void
    {
        Storage::fake('public');
        $path = $this->sheetFileFor($this->founder());

        $response = $this->get('/storage/'.$path);

        $response->assertRedirect(route('login'));
        $this->assertStringNotContainsString('SYNTHETIC-FILE-BYTES', (string) $response->getContent());
    }

    public function test_tc10_owner_can_open_their_own_file(): void
    {
        Storage::fake('public');
        $owner = $this->founder();
        $path = $this->sheetFileFor($owner);

        $response = $this->actingAs($owner)->get('/storage/'.$path);

        $response->assertOk();
        $this->assertStringContainsString('SYNTHETIC-FILE-BYTES', $response->streamedContent());
    }

    public function test_tc10_active_admin_can_open_a_founders_file(): void
    {
        Storage::fake('public');
        $path = $this->sheetFileFor($this->founder());
        $admin = User::factory()->create(['role' => 'Admin', 'account_status' => 'Active']);

        $this->actingAs($admin)->get('/storage/'.$path)->assertOk();
    }

    public function test_tc11_another_founder_gets_404_and_no_bytes(): void
    {
        Storage::fake('public');
        $path = $this->sheetFileFor($this->founder());
        $other = $this->founder();

        $response = $this->actingAs($other)->get('/storage/'.$path);

        $response->assertNotFound();
        $this->assertStringNotContainsString('SYNTHETIC-FILE-BYTES', (string) $response->getContent());
    }

    public function test_disabled_admin_cannot_open_a_founders_file(): void
    {
        Storage::fake('public');
        $path = $this->sheetFileFor($this->founder());
        $admin = User::factory()->create(['role' => 'Admin', 'account_status' => 'Inactive']);

        $this->actingAs($admin)->get('/storage/'.$path)->assertNotFound();
    }

    public function test_roadblock_files_follow_the_same_rule(): void
    {
        Storage::fake('public');
        $owner = $this->founder();
        $startup = Startup::factory()->create(['user_id' => $owner->id]);
        $roadblock = Roadblock::factory()->create(['startup_id' => $startup->startup_id]);
        $path = "roadblocks/{$roadblock->roadblock_id}/evidence.pdf";
        Storage::disk('public')->put($path, 'SYNTHETIC-ROADBLOCK');

        $this->get('/storage/'.$path)->assertRedirect(route('login'));
        $this->actingAs($this->founder())->get('/storage/'.$path)->assertNotFound();
        $this->actingAs($owner)->get('/storage/'.$path)->assertOk();
    }

    public function test_public_images_such_as_mentor_photos_stay_public(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('mentors/photo.jpg', 'public-image');

        $this->get('/storage/mentors/photo.jpg')->assertOk();
    }
}
