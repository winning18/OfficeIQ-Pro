<?php

namespace Tests\Feature;

use App\Models\Asset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LetterControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_letter_can_be_created_with_selected_assets(): void
    {
        $letterhead = Asset::create([
            'name' => 'Corporate Letterhead',
            'type' => 'letterhead',
            'file_path' => 'assets/letterhead.png',
            'original_name' => 'letterhead.png',
            'mime_type' => 'image/png',
            'size_bytes' => 12345,
            'canvas_width' => 600,
            'canvas_height' => 800,
            'original_width' => 1200,
            'original_height' => 1600,
            'content_x' => 80,
            'content_y' => 120,
            'content_width' => 440,
            'content_height' => 520,
        ]);

        $logo = Asset::create([
            'name' => 'Main Logo',
            'type' => 'logo',
            'file_path' => 'assets/logo.png',
            'original_name' => 'logo.png',
            'mime_type' => 'image/png',
            'size_bytes' => 4567,
            'canvas_width' => null,
            'canvas_height' => null,
            'original_width' => 400,
            'original_height' => 400,
            'content_x' => null,
            'content_y' => null,
            'content_width' => null,
            'content_height' => null,
        ]);

        $signature = Asset::create([
            'name' => 'CEO Signature',
            'type' => 'signature',
            'file_path' => 'assets/signature.png',
            'original_name' => 'signature.png',
            'mime_type' => 'image/png',
            'size_bytes' => 2345,
            'canvas_width' => null,
            'canvas_height' => null,
            'original_width' => 320,
            'original_height' => 120,
            'content_x' => null,
            'content_y' => null,
            'content_width' => null,
            'content_height' => null,
        ]);

        $response = $this->post(route('letters.store'), [
            'subject' => 'Welcome to OfficeIQ',
            'recipient_name' => 'Jane Client',
            'recipient_email' => 'jane@example.com',
            'recipient_company' => 'Client Co',
            'recipient_address' => '123 Main Street',
            'body_html' => '<p>Hello Jane, welcome aboard.</p>',
            'sign_off' => 'Yours faithfully',
            'writer_name' => 'Alan Jackson',
            'writer_position' => 'Head of Operations',
            'letterhead_asset_id' => $letterhead->id,
            'logo_asset_id' => $logo->id,
            'signature_asset_id' => $signature->id,
        ]);

        $response->assertRedirect(route('letters.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('letters', [
            'subject' => 'Welcome to OfficeIQ',
            'recipient_name' => 'Jane Client',
            'recipient_email' => 'jane@example.com',
            'recipient_company' => 'Client Co',
            'recipient_address' => '123 Main Street',
            'status' => 'draft',
            'sign_off' => 'Yours faithfully',
            'writer_name' => 'Alan Jackson',
            'writer_position' => 'Head of Operations',
            'letterhead_asset_id' => $letterhead->id,
            'logo_asset_id' => $logo->id,
            'signature_asset_id' => $signature->id,
        ]);
    }
}