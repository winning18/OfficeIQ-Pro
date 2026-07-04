@extends('layouts.app')

@section('content')
<div class="mb-4">
    <a href="{{ route('assets.index') }}" class="text-decoration-none small text-muted">
        &larr; Back to assets
    </a>
    <h2 class="h5 mt-2 mb-1">Edit asset</h2>
    <p class="text-muted mb-0">Update asset details and recalibrate letterheads when needed.</p>
</div>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="page-card">
    <form action="{{ route('assets.update', $asset) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Asset name</label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    class="form-control"
                    value="{{ old('name', $asset->name) }}"
                    required
                >
            </div>

            <div class="col-md-6">
                <label for="type" class="form-label">Asset type</label>
                <select name="type" id="type" class="form-select" required>
                    <option value="letterhead" {{ old('type', $asset->type) === 'letterhead' ? 'selected' : '' }}>Letterhead</option>
                    <option value="logo" {{ old('type', $asset->type) === 'logo' ? 'selected' : '' }}>Logo</option>
                    <option value="signature" {{ old('type', $asset->type) === 'signature' ? 'selected' : '' }}>Signature</option>
                </select>
            </div>

            <div class="col-12">
                <label for="file" class="form-label">Replace file</label>
                <input
                    type="file"
                    name="file"
                    id="file"
                    class="form-control"
                    accept=".png,.jpg,.jpeg,.pdf"
                >
                <small class="text-muted">Leave empty to keep the current file.</small>
            </div>

            <div class="col-12">
                <div class="border rounded p-3 bg-light">
                    <div class="fw-semibold mb-2">Current file</div>

                    @if(str_starts_with($asset->mime_type, 'image/'))
                        <img
                            src="{{ asset('storage/' . $asset->file_path) }}"
                            alt="{{ $asset->name }}"
                            class="img-fluid rounded border"
                            style="max-height: 240px;"
                        >
                    @else
                        <p class="mb-2 text-muted">Current file type: {{ $asset->mime_type }}</p>
                        <a
                            href="{{ asset('storage/' . $asset->file_path) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-sm btn-outline-secondary"
                        >
                            View current file
                        </a>
                    @endif
                </div>
            </div>
        </div>

        @if(old('type', $asset->type) === 'letterhead' && str_starts_with($asset->mime_type, 'image/'))
            <input type="hidden" name="canvas_width" id="canvas_width" value="{{ old('canvas_width', $asset->canvas_width) }}">
            <input type="hidden" name="canvas_height" id="canvas_height" value="{{ old('canvas_height', $asset->canvas_height) }}">
            <input type="hidden" name="original_width" id="original_width" value="{{ old('original_width', $asset->original_width) }}">
            <input type="hidden" name="original_height" id="original_height" value="{{ old('original_height', $asset->original_height) }}">
            <input type="hidden" name="content_x" id="content_x" value="{{ old('content_x', $asset->content_x) }}">
            <input type="hidden" name="content_y" id="content_y" value="{{ old('content_y', $asset->content_y) }}">
            <input type="hidden" name="content_width" id="content_width" value="{{ old('content_width', $asset->content_width) }}">
            <input type="hidden" name="content_height" id="content_height" value="{{ old('content_height', $asset->content_height) }}">

            <div class="mt-4 pt-4 border-top">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h3 class="h6 mb-1">Letterhead calibration</h3>
                        <p class="text-muted mb-0">Drag and resize the box to define the writable content area.</p>
                    </div>

                    <button type="button" id="resetSelection" class="btn btn-sm btn-outline-secondary">
                        Reset area
                    </button>
                </div>

                <div
                    id="previewStage"
                    class="position-relative border rounded overflow-hidden bg-light"
                    style="display: inline-block; max-width: 100%; user-select: none;"
                >
                    <img
                        id="previewImage"
                        src="{{ asset('storage/' . $asset->file_path) }}"
                        alt="{{ $asset->name }}"
                        style="display: block; max-width: 100%; height: auto;"
                    >

                    <div id="overlayTop" class="calibration-overlay"></div>
                    <div id="overlayLeft" class="calibration-overlay"></div>
                    <div id="overlayRight" class="calibration-overlay"></div>
                    <div id="overlayBottom" class="calibration-overlay"></div>

                    <div id="selectionBox" class="selection-box" style="display: none;">
                        <div class="handle handle-nw" data-handle="nw"></div>
                        <div class="handle handle-n" data-handle="n"></div>
                        <div class="handle handle-ne" data-handle="ne"></div>
                        <div class="handle handle-e" data-handle="e"></div>
                        <div class="handle handle-se" data-handle="se"></div>
                        <div class="handle handle-s" data-handle="s"></div>
                        <div class="handle handle-sw" data-handle="sw"></div>
                        <div class="handle handle-w" data-handle="w"></div>
                    </div>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label">X</label>
                        <input type="text" id="display_x" class="form-control" readonly>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label">Y</label>
                        <input type="text" id="display_y" class="form-control" readonly>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label">Width</label>
                        <input type="text" id="display_width" class="form-control" readonly>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <label class="form-label">Height</label>
                        <input type="text" id="display_height" class="form-control" readonly>
                    </div>
                </div>
            </div>
        @endif

        <div class="d-flex gap-2 mt-4">
            <button type="submit" class="btn btn-primary">Save changes</button>
            <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>
@endsection

@push('scripts')
@if(old('type', $asset->type) === 'letterhead' && str_starts_with($asset->mime_type, 'image/'))
<style>
.calibration-overlay {
    position: absolute;
    background: rgba(0, 0, 0, 0.38);
    pointer-events: none;
}

.selection-box {
    position: absolute;
    border: 2px solid #0d6efd;
    background: rgba(13, 110, 253, 0.12);
    box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.75);
    cursor: move;
    min-width: 40px;
    min-height: 40px;
}

.selection-box .handle {
    position: absolute;
    width: 12px;
    height: 12px;
    background: #0d6efd;
    border: 2px solid #fff;
    border-radius: 50%;
}

.handle-nw { top: -6px; left: -6px; cursor: nwse-resize; }
.handle-n  { top: -6px; left: 50%; transform: translateX(-50%); cursor: ns-resize; }
.handle-ne { top: -6px; right: -6px; cursor: nesw-resize; }
.handle-e  { top: 50%; right: -6px; transform: translateY(-50%); cursor: ew-resize; }
.handle-se { right: -6px; bottom: -6px; cursor: nwse-resize; }
.handle-s  { bottom: -6px; left: 50%; transform: translateX(-50%); cursor: ns-resize; }
.handle-sw { bottom: -6px; left: -6px; cursor: nesw-resize; }
.handle-w  { top: 50%; left: -6px; transform: translateY(-50%); cursor: ew-resize; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const stage = document.getElementById('previewStage');
    const image = document.getElementById('previewImage');
    const box = document.getElementById('selectionBox');
    const resetBtn = document.getElementById('resetSelection');

    if (!stage || !image || !box) {
        return;
    }

    const overlayTop = document.getElementById('overlayTop');
    const overlayLeft = document.getElementById('overlayLeft');
    const overlayRight = document.getElementById('overlayRight');
    const overlayBottom = document.getElementById('overlayBottom');

    const canvasWidth = document.getElementById('canvas_width');
    const canvasHeight = document.getElementById('canvas_height');
    const originalWidth = document.getElementById('original_width');
    const originalHeight = document.getElementById('original_height');
    const contentX = document.getElementById('content_x');
    const contentY = document.getElementById('content_y');
    const contentWidth = document.getElementById('content_width');
    const contentHeight = document.getElementById('content_height');

    const displayX = document.getElementById('display_x');
    const displayY = document.getElementById('display_y');
    const displayWidth = document.getElementById('display_width');
    const displayHeight = document.getElementById('display_height');

    const minSize = 40;

    let rect = null;
    let dragState = null;

    function clamp(value, min, max) {
        return Math.min(Math.max(value, min), max);
    }

    function stageWidth() {
        return image.clientWidth;
    }

    function stageHeight() {
        return image.clientHeight;
    }

    function syncOverlays() {
        const sw = stageWidth();
        const sh = stageHeight();

        overlayTop.style.left = '0px';
        overlayTop.style.top = '0px';
        overlayTop.style.width = sw + 'px';
        overlayTop.style.height = rect.y + 'px';

        overlayLeft.style.left = '0px';
        overlayLeft.style.top = rect.y + 'px';
        overlayLeft.style.width = rect.x + 'px';
        overlayLeft.style.height = rect.height + 'px';

        overlayRight.style.left = (rect.x + rect.width) + 'px';
        overlayRight.style.top = rect.y + 'px';
        overlayRight.style.width = (sw - rect.x - rect.width) + 'px';
        overlayRight.style.height = rect.height + 'px';

        overlayBottom.style.left = '0px';
        overlayBottom.style.top = (rect.y + rect.height) + 'px';
        overlayBottom.style.width = sw + 'px';
        overlayBottom.style.height = (sh - rect.y - rect.height) + 'px';
    }

    function render() {
        box.style.display = 'block';
        box.style.left = rect.x + 'px';
        box.style.top = rect.y + 'px';
        box.style.width = rect.width + 'px';
        box.style.height = rect.height + 'px';

        syncOverlays();

        const naturalW = parseInt(originalWidth.value || image.naturalWidth, 10);
        const naturalH = parseInt(originalHeight.value || image.naturalHeight, 10);

        const scaleX = naturalW / stageWidth();
        const scaleY = naturalH / stageHeight();

        const actualX = Math.round(rect.x * scaleX);
        const actualY = Math.round(rect.y * scaleY);
        const actualWidth = Math.round(rect.width * scaleX);
        const actualHeight = Math.round(rect.height * scaleY);

        canvasWidth.value = stageWidth();
        canvasHeight.value = stageHeight();
        originalWidth.value = naturalW;
        originalHeight.value = naturalH;
        contentX.value = actualX;
        contentY.value = actualY;
        contentWidth.value = actualWidth;
        contentHeight.value = actualHeight;

        displayX.value = actualX;
        displayY.value = actualY;
        displayWidth.value = actualWidth;
        displayHeight.value = actualHeight;
    }

    function defaultRect() {
        const sw = stageWidth();
        const sh = stageHeight();

        return {
            x: Math.round(sw * 0.12),
            y: Math.round(sh * 0.20),
            width: Math.round(sw * 0.76),
            height: Math.round(sh * 0.62),
        };
    }

    function loadSavedRect() {
        const sw = stageWidth();
        const sh = stageHeight();

        const naturalW = parseInt(originalWidth.value || image.naturalWidth, 10);
        const naturalH = parseInt(originalHeight.value || image.naturalHeight, 10);
        const savedX = parseInt(contentX.value || 0, 10);
        const savedY = parseInt(contentY.value || 0, 10);
        const savedWidth = parseInt(contentWidth.value || 0, 10);
        const savedHeight = parseInt(contentHeight.value || 0, 10);

        if (!savedWidth || !savedHeight || !naturalW || !naturalH) {
            rect = defaultRect();
            return;
        }

        const scaleX = sw / naturalW;
        const scaleY = sh / naturalH;

        rect = {
            x: Math.round(savedX * scaleX),
            y: Math.round(savedY * scaleY),
            width: Math.round(savedWidth * scaleX),
            height: Math.round(savedHeight * scaleY),
        };

        rect.x = clamp(rect.x, 0, sw - minSize);
        rect.y = clamp(rect.y, 0, sh - minSize);
        rect.width = clamp(rect.width, minSize, sw - rect.x);
        rect.height = clamp(rect.height, minSize, sh - rect.y);
    }

    function pointerPosition(event) {
        const bounds = stage.getBoundingClientRect();

        return {
            x: event.clientX - bounds.left,
            y: event.clientY - bounds.top,
        };
    }

    function startDrag(event, mode, handle = null) {
        event.preventDefault();

        const point = pointerPosition(event);

        dragState = {
            mode,
            handle,
            startX: point.x,
            startY: point.y,
            origin: { ...rect },
        };

        window.addEventListener('pointermove', onPointerMove);
        window.addEventListener('pointerup', stopDrag);
    }

    function onPointerMove(event) {
        if (!dragState) {
            return;
        }

        const point = pointerPosition(event);
        const dx = point.x - dragState.startX;
        const dy = point.y - dragState.startY;

        let next = { ...dragState.origin };
        const sw = stageWidth();
        const sh = stageHeight();

        if (dragState.mode === 'move') {
            next.x = clamp(dragState.origin.x + dx, 0, sw - dragState.origin.width);
            next.y = clamp(dragState.origin.y + dy, 0, sh - dragState.origin.height);
        }

        if (dragState.mode === 'resize') {
            const handle = dragState.handle;

            if (handle.includes('e')) {
                next.width = clamp(dragState.origin.width + dx, minSize, sw - dragState.origin.x);
            }

            if (handle.includes('s')) {
                next.height = clamp(dragState.origin.height + dy, minSize, sh - dragState.origin.y);
            }

            if (handle.includes('w')) {
                const newX = clamp(dragState.origin.x + dx, 0, dragState.origin.x + dragState.origin.width - minSize);
                next.width = dragState.origin.width + (dragState.origin.x - newX);
                next.x = newX;
            }

            if (handle.includes('n')) {
                const newY = clamp(dragState.origin.y + dy, 0, dragState.origin.y + dragState.origin.height - minSize);
                next.height = dragState.origin.height + (dragState.origin.y - newY);
                next.y = newY;
            }
        }

        rect = next;
        render();
    }

    function stopDrag() {
        dragState = null;
        window.removeEventListener('pointermove', onPointerMove);
        window.removeEventListener('pointerup', stopDrag);
    }

    box.addEventListener('pointerdown', function (event) {
        if (event.target.classList.contains('handle')) {
            startDrag(event, 'resize', event.target.dataset.handle);
            return;
        }

        startDrag(event, 'move');
    });

    resetBtn.addEventListener('click', function () {
        rect = defaultRect();
        render();
    });

    function init() {
        loadSavedRect();
        render();
    }

    if (image.complete) {
        init();
    } else {
        image.addEventListener('load', init, { once: true });
    }
});
</script>
@endif
@endpush