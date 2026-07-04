<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AssetController extends Controller
{
    public function index()
    {
        $assets = Asset::query()
            ->permanent()
            ->when(auth()->check(), fn ($query) => $query->ownedByUser(auth()->id()))
            ->latest()
            ->paginate(12);

        return view('assets.index', [
            'pageTitle' => 'Assets',
            'assets' => $assets,
        ]);
    }

    public function create()
    {
        return view('assets.create', [
            'pageTitle' => 'Upload Asset',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validateAssetRequest($request);

        $this->createAssetRecord(
            validated: $validated,
            file: $request->file('file'),
            userId: auth()->id(),
            sessionToken: null,
            isTemporary: false,
            expiresAt: null,
        );

        return redirect()
            ->route('assets.index')
            ->with('success', 'Asset uploaded successfully.');
    }

    public function edit(Asset $asset)
    {
        return view('assets.edit', [
            'pageTitle' => 'Edit Asset',
            'asset' => $asset,
        ]);
    }

    public function update(Request $request, Asset $asset)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:letterhead,logo,signature'],
            'file' => ['nullable', 'file', 'max:5120', 'mimes:png,jpg,jpeg,pdf'],
            'canvas_width' => ['nullable', 'integer', 'min:1'],
            'canvas_height' => ['nullable', 'integer', 'min:1'],
            'original_width' => ['nullable', 'integer', 'min:1'],
            'original_height' => ['nullable', 'integer', 'min:1'],
            'content_x' => ['required_if:type,letterhead', 'nullable', 'integer', 'min:0'],
            'content_y' => ['required_if:type,letterhead', 'nullable', 'integer', 'min:0'],
            'content_width' => ['required_if:type,letterhead', 'nullable', 'integer', 'min:1'],
            'content_height' => ['required_if:type,letterhead', 'nullable', 'integer', 'min:1'],
        ]);

        $data = [
            'name' => $validated['name'],
            'type' => $validated['type'],
        ];

        if ($validated['type'] === 'letterhead') {
            $currentWidth = $asset->original_width;
            $currentHeight = $asset->original_height;

            $data['canvas_width'] = $validated['canvas_width'] ?? $asset->canvas_width ?? $currentWidth;
            $data['canvas_height'] = $validated['canvas_height'] ?? $asset->canvas_height ?? $currentHeight;
            $data['original_width'] = $currentWidth;
            $data['original_height'] = $currentHeight;

            $contentX = max(0, (int) ($validated['content_x'] ?? $asset->content_x ?? 0));
            $contentY = max(0, (int) ($validated['content_y'] ?? $asset->content_y ?? 0));
            $contentWidth = max(1, (int) ($validated['content_width'] ?? $asset->content_width ?? $currentWidth ?? 1));
            $contentHeight = max(1, (int) ($validated['content_height'] ?? $asset->content_height ?? $currentHeight ?? 1));

            if ($currentWidth && $currentHeight) {
                if ($contentX >= $currentWidth) {
                    $contentX = 0;
                }

                if ($contentY >= $currentHeight) {
                    $contentY = 0;
                }

                $contentWidth = min($contentWidth, $currentWidth - $contentX);
                $contentHeight = min($contentHeight, $currentHeight - $contentY);
            }

            $data['content_x'] = $contentX;
            $data['content_y'] = $contentY;
            $data['content_width'] = $contentWidth;
            $data['content_height'] = $contentHeight;
        } else {
            $data['canvas_width'] = null;
            $data['canvas_height'] = null;
            $data['original_width'] = null;
            $data['original_height'] = null;
            $data['content_x'] = null;
            $data['content_y'] = null;
            $data['content_width'] = null;
            $data['content_height'] = null;
        }

        if ($request->hasFile('file')) {
            if ($asset->file_path && Storage::disk('public')->exists($asset->file_path)) {
                Storage::disk('public')->delete($asset->file_path);
            }

            $file = $request->file('file');
            $path = $file->store('assets', 'public');
            $mimeType = $file->getClientMimeType();

            $data['file_path'] = $path;
            $data['original_name'] = $file->getClientOriginalName();
            $data['mime_type'] = $mimeType;
            $data['size_bytes'] = $file->getSize();

            if (str_starts_with($mimeType, 'image/')) {
                $imageSize = @getimagesize($file->getRealPath());

                if ($imageSize) {
                    $data['original_width'] = (int) $imageSize[0];
                    $data['original_height'] = (int) $imageSize[1];
                }
            } else {
                $data['original_width'] = null;
                $data['original_height'] = null;
            }

            if (($validated['type'] ?? $asset->type) === 'letterhead' && !empty($data['original_width']) && !empty($data['original_height'])) {
                $currentWidth = (int) $data['original_width'];
                $currentHeight = (int) $data['original_height'];

                $contentX = max(0, (int) ($validated['content_x'] ?? 0));
                $contentY = max(0, (int) ($validated['content_y'] ?? 0));
                $contentWidth = max(1, (int) ($validated['content_width'] ?? $currentWidth));
                $contentHeight = max(1, (int) ($validated['content_height'] ?? $currentHeight));

                if ($contentX >= $currentWidth) {
                    $contentX = 0;
                }

                if ($contentY >= $currentHeight) {
                    $contentY = 0;
                }

                $contentWidth = min($contentWidth, $currentWidth - $contentX);
                $contentHeight = min($contentHeight, $currentHeight - $contentY);

                $data['canvas_width'] = $validated['canvas_width'] ?? $currentWidth;
                $data['canvas_height'] = $validated['canvas_height'] ?? $currentHeight;
                $data['content_x'] = $contentX;
                $data['content_y'] = $contentY;
                $data['content_width'] = $contentWidth;
                $data['content_height'] = $contentHeight;
            }
        }

        $asset->update($data);

        return redirect()
            ->route('assets.index')
            ->with('success', 'Asset updated successfully.');
    }

    public function destroy(Asset $asset)
    {
        if ($asset->file_path && Storage::disk('public')->exists($asset->file_path)) {
            Storage::disk('public')->delete($asset->file_path);
        }

        $asset->delete();

        return redirect()
            ->route('assets.index')
            ->with('success', 'Asset deleted successfully.');
    }

    protected function validateAssetRequest(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:letterhead,logo,signature'],
            'file' => ['required', 'file', 'max:5120', 'mimes:png,jpg,jpeg,pdf'],
            'canvas_width' => ['nullable', 'integer', 'min:1'],
            'canvas_height' => ['nullable', 'integer', 'min:1'],
            'original_width' => ['nullable', 'integer', 'min:1'],
            'original_height' => ['nullable', 'integer', 'min:1'],
            'content_x' => ['required_if:type,letterhead', 'nullable', 'integer', 'min:0'],
            'content_y' => ['required_if:type,letterhead', 'nullable', 'integer', 'min:0'],
            'content_width' => ['required_if:type,letterhead', 'nullable', 'integer', 'min:1'],
            'content_height' => ['required_if:type,letterhead', 'nullable', 'integer', 'min:1'],
        ]);
    }

    protected function createAssetRecord(
        array $validated,
        UploadedFile $file,
        ?int $userId,
        ?string $sessionToken,
        bool $isTemporary,
        $expiresAt
    ): Asset {
        $path = $file->store('assets', 'public');
        $mimeType = $file->getClientMimeType();

        $originalWidth = null;
        $originalHeight = null;

        if (str_starts_with($mimeType, 'image/')) {
            $imageSize = @getimagesize($file->getRealPath());

            if ($imageSize) {
                $originalWidth = (int) $imageSize[0];
                $originalHeight = (int) $imageSize[1];
            }
        }

        $data = [
            'user_id' => $userId,
            'session_token' => $sessionToken,
            'is_temporary' => $isTemporary,
            'expires_at' => $expiresAt,
            'name' => $validated['name'],
            'type' => $validated['type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $mimeType,
            'size_bytes' => $file->getSize(),
            'canvas_width' => null,
            'canvas_height' => null,
            'original_width' => $originalWidth,
            'original_height' => $originalHeight,
            'content_x' => null,
            'content_y' => null,
            'content_width' => null,
            'content_height' => null,
        ];

        if ($validated['type'] === 'letterhead' && $originalWidth && $originalHeight) {
            $canvasWidth = (int) ($validated['canvas_width'] ?? $originalWidth);
            $canvasHeight = (int) ($validated['canvas_height'] ?? $originalHeight);

            $contentX = max(0, (int) ($validated['content_x'] ?? 0));
            $contentY = max(0, (int) ($validated['content_y'] ?? 0));
            $contentWidth = max(1, (int) ($validated['content_width'] ?? $originalWidth));
            $contentHeight = max(1, (int) ($validated['content_height'] ?? $originalHeight));

            if ($contentX >= $originalWidth) {
                $contentX = 0;
            }

            if ($contentY >= $originalHeight) {
                $contentY = 0;
            }

            $contentWidth = min($contentWidth, $originalWidth - $contentX);
            $contentHeight = min($contentHeight, $originalHeight - $contentY);

            $data['canvas_width'] = $canvasWidth;
            $data['canvas_height'] = $canvasHeight;
            $data['content_x'] = $contentX;
            $data['content_y'] = $contentY;
            $data['content_width'] = $contentWidth;
            $data['content_height'] = $contentHeight;
        }

        return Asset::create($data);
    }
}