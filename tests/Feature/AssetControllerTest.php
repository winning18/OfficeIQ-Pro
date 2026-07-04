<?php

namespace Tests\Feature;

use App\Models\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AssetControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_can_be_uploaded(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('letterhead.png', 1200, 1600);

        $response = $this->post(route('assets.store'), [
            'name' => 'Main Letterhead',
            'type' => 'letterhead',
            'file' => $file,
            'canvas_width' => 600,
            'canvas_height' => 800,
            'original_width' => 1200,
            'original_height' => 1600,
            'content_x' => 80,
            'content_y' => 120,
            'content_width' => 440,
            'content_height' => 520,
        ]);

        $response->assertRedirect(route('assets.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'name' => 'Main Letterhead',
            'type' => 'letterhead',
            'original_name' => 'letterhead.png',
            'mime_type' => 'image/png',
            'canvas_width' => 600,
            'canvas_height' => 800,
            'original_width' => 1200,
            'original_height' => 1600,
            'content_x' => 80,
            'content_y' => 120,
            'content_width' => 440,
            'content_height' => 520,
        ]);

        $asset = Asset::first();
        Storage::disk('public')->assertExists($asset->file_path);
    }

    public function test_asset_can_be_updated_without_replacing_file(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('logo.png', 400, 400);
        $path = $file->store('assets', 'public');

        $asset = Asset::create([
            'name' => 'Company Logo',
            'type' => 'logo',
            'file_path' => $path,
            'original_name' => 'logo.png',
            'mime_type' => 'image/png',
            'size_bytes' => $file->getSize(),
            'canvas_width' => null,
            'canvas_height' => null,
            'original_width' => 400,
            'original_height' => 400,
            'content_x' => null,
            'content_y' => null,
            'content_width' => null,
            'content_height' => null,
        ]);

        $response = $this->put(route('assets.update', $asset), [
            'name' => 'Updated Company Logo',
            'type' => 'logo',
        ]);

        $response->assertRedirect(route('assets.index'));
        $response->assertSessionHas('success');

        $asset->refresh();

        $this->assertSame('Updated Company Logo', $asset->name);
        $this->assertSame($path, $asset->file_path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_asset_file_can_be_replaced_on_update(): void
    {
        Storage::fake('public');

        $oldFile = UploadedFile::fake()->image('old-logo.png', 300, 300);
        $oldPath = $oldFile->store('assets', 'public');

        $asset = Asset::create([
            'name' => 'Logo',
            'type' => 'logo',
            'file_path' => $oldPath,
            'original_name' => 'old-logo.png',
            'mime_type' => 'image/png',
            'size_bytes' => $oldFile->getSize(),
            'canvas_width' => null,
            'canvas_height' => null,
            'original_width' => 300,
            'original_height' => 300,
            'content_x' => null,
            'content_y' => null,
            'content_width' => null,
            'content_height' => null,
        ]);

        $newFile = UploadedFile::fake()->image('new-logo.png', 500, 500);

        $response = $this->put(route('assets.update', $asset), [
            'name' => 'Logo Updated',
            'type' => 'logo',
            'file' => $newFile,
        ]);

        $response->assertRedirect(route('assets.index'));
        $response->assertSessionHas('success');

        $asset->refresh();

        $this->assertSame('Logo Updated', $asset->name);
        $this->assertSame('new-logo.png', $asset->original_name);
        $this->assertSame('image/png', $asset->mime_type);
        $this->assertSame(500, $asset->original_width);
        $this->assertSame(500, $asset->original_height);

        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($asset->file_path);
    }

    public function test_letterhead_calibration_can_be_updated(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('letterhead.png', 1200, 1600);
        $path = $file->store('assets', 'public');

        $asset = Asset::create([
            'name' => 'Letterhead',
            'type' => 'letterhead',
            'file_path' => $path,
            'original_name' => 'letterhead.png',
            'mime_type' => 'image/png',
            'size_bytes' => $file->getSize(),
            'canvas_width' => 600,
            'canvas_height' => 800,
            'original_width' => 1200,
            'original_height' => 1600,
            'content_x' => 80,
            'content_y' => 100,
            'content_width' => 450,
            'content_height' => 550,
        ]);

        $response = $this->put(route('assets.update', $asset), [
            'name' => 'Letterhead Updated',
            'type' => 'letterhead',
            'canvas_width' => 700,
            'canvas_height' => 900,
            'original_width' => 1200,
            'original_height' => 1600,
            'content_x' => 100,
            'content_y' => 140,
            'content_width' => 500,
            'content_height' => 600,
        ]);

        $response->assertRedirect(route('assets.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Letterhead Updated',
            'type' => 'letterhead',
            'canvas_width' => 700,
            'canvas_height' => 900,
            'original_width' => 1200,
            'original_height' => 1600,
            'content_x' => 100,
            'content_y' => 140,
            'content_width' => 500,
            'content_height' => 600,
        ]);
    }

    public function test_asset_can_be_deleted_and_file_removed(): void
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->image('signature.png', 300, 120);
        $path = $file->store('assets', 'public');

        $asset = Asset::create([
            'name' => 'Signature',
            'type' => 'signature',
            'file_path' => $path,
            'original_name' => 'signature.png',
            'mime_type' => 'image/png',
            'size_bytes' => $file->getSize(),
            'canvas_width' => null,
            'canvas_height' => null,
            'original_width' => 300,
            'original_height' => 120,
            'content_x' => null,
            'content_y' => null,
            'content_width' => null,
            'content_height' => null,
        ]);

        Storage::disk('public')->assertExists($path);

        $response = $this->delete(route('assets.destroy', $asset));

        $response->assertRedirect(route('assets.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('assets', [
            'id' => $asset->id,
        ]);

        Storage::disk('public')->assertMissing($path);
    }
}