@extends('layouts.app')

@section('content')
<div class="page-card">
    <h1 class="h4 mb-3">Upload letterhead</h1>
    <p class="text-muted mb-4">Upload your letterhead, then drag the box to define the writable content area.</p>

    <form action="{{ route('guest-letter.letterhead.store') }}" method="post" enctype="multipart/form-data" id="letterheadForm">
        @csrf

        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="mb-3">
                    <label for="name" class="form-label">Letterhead name</label>
                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="file" class="form-label">Letterhead file</label>
                    <input type="file" name="file" id="file" class="form-control @error('file') is-invalid @enderror" accept=".png,.jpg,.jpeg,.pdf,image/png,image/jpeg,application/pdf" required>
                    <small class="text-muted d-block mt-1">PNG, JPG, JPEG or PDF. Max 5 MB.</small>
                    @error('file')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div id="pdfNotice" class="alert alert-light border rounded-4 mb-0" style="display:none;">
                    PDF preview is not interactive. Upload an image letterhead (PNG/JPG) to use the visual calibrator.
                </div>
            </div>

            <div class="col-12 col-lg-8">
                <div id="letterheadCalibrator" style="display:none;">
                    <h3 class="h6 mb-2">Letter body area</h3>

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

        <div id="letterheadActions" class="d-grid d-sm-flex justify-content-sm-end gap-2 mt-4">
            <button type="button" id="resetSelection" class="btn btn-outline-secondary" style="display:none;">
                Reset area
            </button>
            <button type="submit" class="btn btn-primary-custom">Continue to signature</button>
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
    const fileField = document.getElementById('file');
    const calibrator = document.getElementById('letterheadCalibrator');
    const pdfNotice = document.getElementById('pdfNotice');
    const previewImage = document.getElementById('previewImage');
    const previewStage = document.getElementById('previewStage');
    const selectionBox = document.getElementById('selectionBox');
    const resetButton = document.getElementById('resetSelection');
    const actionsRow = document.getElementById('letterheadActions');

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

    const MIN_W = 80;
    const MIN_H = 80;
    const RESERVE_BUFFER = 24;
    const MIN_PREVIEW_HEIGHT = 240;

    let rect = { x: 0, y: 0, width: 0, height: 0 };
    let mode = null;
    let activeHandle = null;
    let startPointer = { x: 0, y: 0 };
    let startRect = { x: 0, y: 0, width: 0, height: 0 };

    function stageWidth() {
        return previewImage.clientWidth;
    }

    function stageHeight() {
        return previewImage.clientHeight;
    }

    function clamp(value, min, max) {
        return Math.max(min, Math.min(value, max));
    }

    function fitPreviewToViewport() {
        // Below the desktop breakpoint there isn't enough width for a side-by-side
        // layout anyway, and capping height there can shrink a tall letterhead down
        // to an unusably narrow preview. Let it size by width and scroll naturally.
        if (window.innerWidth < 768) {
            previewImage.style.maxHeight = '';
            return;
        }

        const stageTop = previewStage.getBoundingClientRect().top;
        const actionsStyle = window.getComputedStyle(actionsRow);
        const actionsReserve = actionsRow.offsetHeight + (parseFloat(actionsStyle.marginTop) || 0);
        const available = window.innerHeight - stageTop - actionsReserve - RESERVE_BUFFER;
        const maxHeight = Math.max(MIN_PREVIEW_HEIGHT, Math.floor(available));

        previewImage.style.maxHeight = maxHeight + 'px';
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

    fileField.addEventListener('change', function (event) {
        const file = event.target.files[0];
        if (!file) return;

        if (!file.type.startsWith('image/')) {
            previewImage.src = '';
            calibrator.style.display = 'none';
            resetButton.style.display = 'none';
            pdfNotice.style.display = 'block';
            selectionBox.style.display = 'none';
            overlayTop.style.display = 'none';
            overlayLeft.style.display = 'none';
            overlayRight.style.display = 'none';
            overlayBottom.style.display = 'none';
            return;
        }

        pdfNotice.style.display = 'none';

        const reader = new FileReader();
        reader.onload = function (e) {
            previewImage.src = e.target.result;

            previewImage.onload = function () {
                originalWidth.value = previewImage.naturalWidth;
                originalHeight.value = previewImage.naturalHeight;

                calibrator.style.display = 'block';
                resetButton.style.display = '';
                fitPreviewToViewport();
                setDefaultRect();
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

    let resizeTimer = null;
    window.addEventListener('resize', function () {
        if (!previewImage.src || calibrator.style.display === 'none') return;

        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            const oldW = stageWidth();
            const oldH = stageHeight();

            fitPreviewToViewport();

            const newW = stageWidth();
            const newH = stageHeight();

            if (oldW && oldH && (newW !== oldW || newH !== oldH)) {
                const scaleX = newW / oldW;
                const scaleY = newH / oldH;

                rect.x *= scaleX;
                rect.y *= scaleY;
                rect.width *= scaleX;
                rect.height *= scaleY;

                normalizeRect();
                renderRect();
            }
        }, 100);
    });
});
</script>
@endsection
