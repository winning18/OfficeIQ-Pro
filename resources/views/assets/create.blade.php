@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h5 mb-1">Upload Asset</h2>
        <p class="text-muted mb-0">Letterheads require calibration before saving.</p>
    </div>

    <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary">
        Back to assets
    </a>
</div>

<div class="page-card">
    <form action="{{ route('assets.store') }}" method="POST" enctype="multipart/form-data" id="assetForm">
        @csrf

        <div class="row g-3">
            <div class="col-md-6">
                <label for="name" class="form-label">Asset name</label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name') }}"
                    required
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="type" class="form-label">Type</label>
                <select
                    name="type"
                    id="type"
                    class="form-select @error('type') is-invalid @enderror"
                    required
                >
                    <option value="">Select type</option>
                    <option value="letterhead" {{ old('type') === 'letterhead' ? 'selected' : '' }}>Letterhead</option>
                    <option value="logo" {{ old('type') === 'logo' ? 'selected' : '' }}>Logo</option>
                    <option value="signature" {{ old('type') === 'signature' ? 'selected' : '' }}>Signature</option>
                </select>
                @error('type')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="file" class="form-label">File</label>
                <input
                    type="file"
                    name="file"
                    id="file"
                    accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf"
                    class="form-control @error('file') is-invalid @enderror"
                    required
                >
                <small class="text-muted">Allowed: PNG, JPG, JPEG, PDF. Max 5 MB.</small>
                @error('file')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <input type="hidden" name="canvas_width" id="canvas_width" value="{{ old('canvas_width') }}">
        <input type="hidden" name="canvas_height" id="canvas_height" value="{{ old('canvas_height') }}">
        <input type="hidden" name="content_x" id="content_x" value="{{ old('content_x') }}">
        <input type="hidden" name="content_y" id="content_y" value="{{ old('content_y') }}">
        <input type="hidden" name="content_width" id="content_width" value="{{ old('content_width') }}">
        <input type="hidden" name="content_height" id="content_height" value="{{ old('content_height') }}">
        <input type="hidden" name="original_width" id="original_width" value="{{ old('original_width') }}">
        <input type="hidden" name="original_height" id="original_height" value="{{ old('original_height') }}">

        <div id="letterheadCalibrator" class="mt-4" style="display:none;">
            <hr>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <div>
                    <h3 class="h6 mb-1">Letter body area</h3>
                    <p class="text-muted mb-0">Drag the box or resize from the handles to define the writable area.</p>
                </div>
                <button type="button" id="resetSelection" class="btn btn-sm btn-outline-secondary">
                    Reset area
                </button>
            </div>

            <div
                id="previewStage"
                style="
                    position: relative;
                    display: inline-block;
                    max-width: 100%;
                    border: 1px solid #dee2e6;
                    border-radius: 12px;
                    overflow: hidden;
                    background: #f8f9fa;
                    user-select: none;
                "
            >
                <img
                    id="previewImage"
                    src=""
                    alt="Letterhead preview"
                    style="display:block; max-width:100%; height:auto;"
                >

                <div id="overlayTop" class="calibration-overlay"></div>
                <div id="overlayLeft" class="calibration-overlay"></div>
                <div id="overlayRight" class="calibration-overlay"></div>
                <div id="overlayBottom" class="calibration-overlay"></div>

                <div id="selectionBox" class="selection-box" style="display:none;">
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
                <div class="col-md-3">
                    <label class="form-label">X</label>
                    <input type="text" id="display_x" class="form-control" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Y</label>
                    <input type="text" id="display_y" class="form-control" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Width</label>
                    <input type="text" id="display_width" class="form-control" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Height</label>
                    <input type="text" id="display_height" class="form-control" readonly>
                </div>
            </div>

            @error('content_x')
                <div class="text-danger small mt-2">{{ $message }}</div>
            @enderror
            @error('content_y')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
            @error('content_width')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
            @error('content_height')
                <div class="text-danger small">{{ $message }}</div>
            @enderror
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Upload</button>
            <a href="{{ route('assets.index') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>

<style>
.calibration-overlay {
    position: absolute;
    background: rgba(0, 0, 0, 0.38);
    pointer-events: none;
    display: none;
}

.selection-box {
    position: absolute;
    border: 2px solid #0d6efd;
    background: rgba(13, 110, 253, 0.12);
    box-sizing: border-box;
    cursor: move;
}

.selection-box .handle {
    position: absolute;
    width: 12px;
    height: 12px;
    background: #fff;
    border: 2px solid #0d6efd;
    border-radius: 50%;
    box-sizing: border-box;
}

.handle-nw { top: -7px; left: -7px; cursor: nwse-resize; }
.handle-n  { top: -7px; left: calc(50% - 6px); cursor: ns-resize; }
.handle-ne { top: -7px; right: -7px; cursor: nesw-resize; }
.handle-e  { top: calc(50% - 6px); right: -7px; cursor: ew-resize; }
.handle-se { bottom: -7px; right: -7px; cursor: nwse-resize; }
.handle-s  { bottom: -7px; left: calc(50% - 6px); cursor: ns-resize; }
.handle-sw { bottom: -7px; left: -7px; cursor: nesw-resize; }
.handle-w  { top: calc(50% - 6px); left: -7px; cursor: ew-resize; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const typeField = document.getElementById('type');
    const fileField = document.getElementById('file');
    const calibrator = document.getElementById('letterheadCalibrator');
    const previewImage = document.getElementById('previewImage');
    const previewStage = document.getElementById('previewStage');
    const selectionBox = document.getElementById('selectionBox');
    const resetButton = document.getElementById('resetSelection');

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

    const MIN_W = 80;
    const MIN_H = 80;

    let rect = { x: 0, y: 0, width: 0, height: 0 };
    let mode = null;
    let activeHandle = null;
    let startPointer = { x: 0, y: 0 };
    let startRect = { x: 0, y: 0, width: 0, height: 0 };

    function syncCalibratorVisibility() {
        const show = typeField.value === 'letterhead';
        calibrator.style.display = show ? 'block' : 'none';
    }

    function stageWidth() {
        return previewImage.clientWidth;
    }

    function stageHeight() {
        return previewImage.clientHeight;
    }

    function clamp(value, min, max) {
        return Math.max(min, Math.min(value, max));
    }

    function setDefaultRect() {
        const w = stageWidth();
        const h = stageHeight();

        rect = {
            x: Math.round(w * 0.12),
            y: Math.round(h * 0.18),
            width: Math.round(w * 0.76),
            height: Math.round(h * 0.62),
        };

        normalizeRect();
        renderRect();
    }

    function normalizeRect() {
        const maxW = stageWidth();
        const maxH = stageHeight();

        rect.width = clamp(rect.width, MIN_W, maxW);
        rect.height = clamp(rect.height, MIN_H, maxH);
        rect.x = clamp(rect.x, 0, maxW - rect.width);
        rect.y = clamp(rect.y, 0, maxH - rect.height);
    }

    function syncStoredCoordinates() {
        const displayW = stageWidth();
        const displayH = stageHeight();
        const naturalW = previewImage.naturalWidth || displayW;
        const naturalH = previewImage.naturalHeight || displayH;

        const scaleX = naturalW / displayW;
        const scaleY = naturalH / displayH;

        const realX = Math.round(rect.x * scaleX);
        const realY = Math.round(rect.y * scaleY);
        const realWidth = Math.round(rect.width * scaleX);
        const realHeight = Math.round(rect.height * scaleY);

        canvasWidth.value = Math.round(displayW);
        canvasHeight.value = Math.round(displayH);
        originalWidth.value = Math.round(naturalW);
        originalHeight.value = Math.round(naturalH);

        contentX.value = realX;
        contentY.value = realY;
        contentWidth.value = realWidth;
        contentHeight.value = realHeight;

        displayX.value = realX;
        displayY.value = realY;
        displayWidth.value = realWidth;
        displayHeight.value = realHeight;
    }

    function renderRect() {
        selectionBox.style.display = 'block';
        selectionBox.style.left = rect.x + 'px';
        selectionBox.style.top = rect.y + 'px';
        selectionBox.style.width = rect.width + 'px';
        selectionBox.style.height = rect.height + 'px';

        overlayTop.style.display = 'block';
        overlayLeft.style.display = 'block';
        overlayRight.style.display = 'block';
        overlayBottom.style.display = 'block';

        overlayTop.style.left = '0px';
        overlayTop.style.top = '0px';
        overlayTop.style.width = stageWidth() + 'px';
        overlayTop.style.height = rect.y + 'px';

        overlayLeft.style.left = '0px';
        overlayLeft.style.top = rect.y + 'px';
        overlayLeft.style.width = rect.x + 'px';
        overlayLeft.style.height = rect.height + 'px';

        overlayRight.style.left = (rect.x + rect.width) + 'px';
        overlayRight.style.top = rect.y + 'px';
        overlayRight.style.width = (stageWidth() - rect.x - rect.width) + 'px';
        overlayRight.style.height = rect.height + 'px';

        overlayBottom.style.left = '0px';
        overlayBottom.style.top = (rect.y + rect.height) + 'px';
        overlayBottom.style.width = stageWidth() + 'px';
        overlayBottom.style.height = (stageHeight() - rect.y - rect.height) + 'px';

        syncStoredCoordinates();
    }

    function getPointerPosition(event) {
        const stageRect = previewStage.getBoundingClientRect();
        return {
            x: clamp(event.clientX - stageRect.left, 0, stageWidth()),
            y: clamp(event.clientY - stageRect.top, 0, stageHeight()),
        };
    }

    function startInteraction(event, nextMode, handle = null) {
        event.preventDefault();
        event.stopPropagation();
        mode = nextMode;
        activeHandle = handle;
        startPointer = getPointerPosition(event);
        startRect = { ...rect };
    }

    function onMove(event) {
        if (!mode) return;

        const pointer = getPointerPosition(event);
        const dx = pointer.x - startPointer.x;
        const dy = pointer.y - startPointer.y;

        if (mode === 'move') {
            rect.x = clamp(startRect.x + dx, 0, stageWidth() - startRect.width);
            rect.y = clamp(startRect.y + dy, 0, stageHeight() - startRect.height);
        }

        if (mode === 'resize') {
            let x = startRect.x;
            let y = startRect.y;
            let w = startRect.width;
            let h = startRect.height;

            if (activeHandle.includes('e')) {
                w = clamp(startRect.width + dx, MIN_W, stageWidth() - startRect.x);
            }

            if (activeHandle.includes('s')) {
                h = clamp(startRect.height + dy, MIN_H, stageHeight() - startRect.y);
            }

            if (activeHandle.includes('w')) {
                const newX = clamp(startRect.x + dx, 0, startRect.x + startRect.width - MIN_W);
                w = startRect.width + (startRect.x - newX);
                x = newX;
            }

            if (activeHandle.includes('n')) {
                const newY = clamp(startRect.y + dy, 0, startRect.y + startRect.height - MIN_H);
                h = startRect.height + (startRect.y - newY);
                y = newY;
            }

            rect = { x, y, width: w, height: h };
            normalizeRect();
        }

        renderRect();
    }

    function endInteraction() {
        mode = null;
        activeHandle = null;
    }

    typeField.addEventListener('change', syncCalibratorVisibility);
    syncCalibratorVisibility();

    fileField.addEventListener('change', function (event) {
        const file = event.target.files[0];
        if (!file) return;

        if (!file.type.startsWith('image/')) {
            previewImage.src = '';
            selectionBox.style.display = 'none';
            overlayTop.style.display = 'none';
            overlayLeft.style.display = 'none';
            overlayRight.style.display = 'none';
            overlayBottom.style.display = 'none';
            return;
        }

        const reader = new FileReader();
        reader.onload = function (e) {
            previewImage.src = e.target.result;

            previewImage.onload = function () {
                originalWidth.value = previewImage.naturalWidth;
                originalHeight.value = previewImage.naturalHeight;

                syncCalibratorVisibility();

                if (typeField.value === 'letterhead') {
                    setDefaultRect();
                }
            };
        };

        reader.readAsDataURL(file);
    });

    resetButton.addEventListener('click', function () {
        if (!previewImage.src) return;
        setDefaultRect();
    });

    selectionBox.addEventListener('mousedown', function (event) {
        if (event.target.classList.contains('handle')) return;
        startInteraction(event, 'move');
    });

    selectionBox.querySelectorAll('.handle').forEach(function (handle) {
        handle.addEventListener('mousedown', function (event) {
            startInteraction(event, 'resize', handle.dataset.handle);
        });
    });

    window.addEventListener('mousemove', onMove);
    window.addEventListener('mouseup', endInteraction);
});
</script>
@endsection