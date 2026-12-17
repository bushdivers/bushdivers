<?php

namespace Tests\Feature\Admin;

use App\Models\Fleet;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FleetUploadTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Fleet $fleet;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $this->user = User::factory()->create();
        $this->user->roles()->attach(Role::where('role', 'fleet_admin')->first());
        $this->fleet = Fleet::factory()->create();
    }

    public function test_uploads_the_fleet_image_with_its_credit(): void
    {
        $this->actingAs($this->user)->post('/admin/fleet/upload', [
            'upload_type' => 'fleet', 'entity_type' => 'fleet', 'entity_id' => $this->fleet->id,
            'uploaded_file' => UploadedFile::fake()->image('c208.jpg'), 'image_credit' => 'J. Pilot',
        ])->assertSessionHas('success', 'File uploaded successfully');

        $this->fleet->refresh();
        $this->assertSame('J. Pilot', $this->fleet->fleet_image_credit);
        $this->assertStringContainsString('fleet/bushdivers/', $this->fleet->image_url);
        $this->assertCount(1, Storage::disk('s3')->files('fleet/bushdivers'));
    }

    public function test_uploads_the_marketplace_image(): void
    {
        $this->actingAs($this->user)->post('/admin/fleet/upload', [
            'upload_type' => 'marketplace', 'entity_type' => 'fleet', 'entity_id' => $this->fleet->id,
            'uploaded_file' => UploadedFile::fake()->image('c208.png'),
        ])->assertSessionHas('success');

        $this->assertStringContainsString('fleet/marketplace/', $this->fleet->fresh()->rental_image);
    }

    public function test_refuses_files_that_are_not_images_and_unknown_upload_types(): void
    {
        $this->actingAs($this->user)->post('/admin/fleet/upload', [
            'upload_type' => 'fleet', 'entity_type' => 'fleet', 'entity_id' => $this->fleet->id,
            'uploaded_file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('uploaded_file');

        $this->actingAs($this->user)->post('/admin/fleet/upload', [
            'upload_type' => 'other', 'entity_type' => 'fleet', 'entity_id' => $this->fleet->id,
        ])->assertSessionHas('error', 'File upload failed');

        $this->assertSame([], Storage::disk('s3')->allFiles());
    }
}
