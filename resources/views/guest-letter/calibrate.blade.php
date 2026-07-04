@extends('layouts.app')

@section('content')
<div class="calibrate-shell">
    <div class="calibrate-topbar">
        <div>
            <div class="small text-muted text-uppercase">Step 2 of 4</div>
            <h1 class="h4 mb-1">Calibrate letterhead</h1>
            <p class="text-muted mb-0">
                Adjust the text area so your letter content sits in the correct printable space.
            </p>
        </div>

        <a href="{{ route('guest-letter.letterhead') }}" class="btn btn-outline-secondary">
            Back
        </a>
    </div>

    @if($letterhead && str_starts_with($letterhead->mime_type, 'image/'))
        <div class="calibrate-workspace">
            <div class="calibrate-panel">
                <div class="calibrate-panel-header">
                    <span>Letterhead preview</span>
                    <span>Drag the box. Resize from any side or corner.</span>
                </div>

                <div class="calibrate-canvas-wrap">
                    <div class="calibrate-canvas">
                        <div class="paper">
                            <img
                                id="letterhead-image"
                                class="paper-image"
                                src="{{ asset('storage/' . $letterhead->file_path) }}"
                                alt="Uploaded letterhead"
                            >

                            <div id="selection-box" class="selection-box" aria-label="Text area">
                                <div class="selection-label">Text area</div>

                                <button type="button" class="handle handle-n" data-handle="n" aria-label="Resize north"></button>
                                <button type="button" class="handle handle-e" data-handle="e" aria-label="Resize east"></button>
                                <button type="button" class="handle handle-s" data-handle="s" aria-label="Resize south"></button>
                                <button type="button" class="handle handle-w" data-handle="w" aria-label="Resize west"></button>
                                <button type="button" class="handle handle-ne" data-handle="ne" aria-label="Resize north east"></button>
                                <button type="button" class="handle handle-se" data-handle="se" aria-label="Resize south east"></button>
                                <button type="button" class="handle handle-sw" data-handle="sw" aria-label="Resize south west"></button>
                                <button type="button" class="handle handle-nw" data-handle="nw" aria-label="Resize north west"></button>
                            </div>
                        </div>
                    </div>
                </div>

                <form action="{{ route('guest-letter.calibrate.store') }}" method="post" class="calibrate-footer">
                    @csrf

                    <input
                        type="hidden"
                        id="content_x"
                        name="content_x"
                        value="{{ old('content_x', $letterhead->content_x ?? '') }}"
                        required
                    >

                    <input
                        type="hidden"
                        id="content_y"
                        name="content_y"
                        value="{{ old('content_y', $letterhead->content_y ?? '') }}"
                        required
                    >

                    <input
                        type="hidden"
                        id="content_width"
                        name="content_width"
                        value="{{ old('content_width', $letterhead->content_width ?? '') }}"
                        required
                    >

                    <input
                        type="hidden"
                        id="content_height"
                        name="content_height"
                        value="{{ old('content_height', $letterhead->content_height ?? '') }}"
                        required
                    >

                    <input
                        type="hidden"
                        id="canvas_width"
                        name="canvas_width"
                        value="{{ old('canvas_width', $letterhead->canvas_width ?? $letterhead->original_width) }}"
                    >

                    <input
                        type="hidden"
                        id="canvas_height"
                        name="canvas_height"
                        value="{{ old('canvas_height', $letterhead->canvas_height ?? $letterhead->original_height) }}"
                    >

                    <div class="calibrate-actions-bar">
                        <div class="calibrate-actions-note">
                            Drag to reposition. Use the handles to resize the printable text area.
                        </div>

                        <div class="calibrate-actions">
                            <button type="button" id="reset-box" class="btn btn-outline-secondary calibrate-btn-secondary">
                                Reset
                            </button>

                            <button type="submit" class="btn btn-primary-custom calibrate-btn-primary">
                                Continue to signature
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @elseif($letterhead)
        <div class="alert alert-light border rounded-4 mb-0">
            PDF preview is not interactive yet. Upload an image letterhead to use the visual calibrator.
        </div>
    @else
        <div class="alert alert-light border rounded-4 mb-0">
            No letterhead found for this session. Please upload a letterhead first.
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.documentElement.classList.add('calibrate-page');
    document.body.classList.add('calibrate-page');

    const image = document.getElementById('letterhead-image');
    const box = document.getElementById('selection-box');
    const paper = image ? image.closest('.paper') : null;
    const resetButton = document.getElementById('reset-box');

    if (!image || !box || !paper) {
        return;
    }

    const fields = {
        canvasWidth: document.getElementById('canvas_width'),
        canvasHeight: document.getElementById('canvas_height'),
        x: document.getElementById('content_x'),
        y: document.getElementById('content_y'),
        width: document.getElementById('content_width'),
        height: document.getElementById('content_height'),
    };

    const handles = Array.from(box.querySelectorAll('[data-handle]'));

    const state = {
        mode: null,
        handle: null,
        startX: 0,
        startY: 0,
        startLeft: 0,
        startTop: 0,
        startWidth: 0,
        startHeight: 0,
    };

    function clamp(value, min, max) {
        return Math.min(Math.max(value, min), max);
    }

    function getScale() {
        const naturalWidth = image.naturalWidth || 1;
        const naturalHeight = image.naturalHeight || 1;
        const renderedWidth = image.clientWidth || 1;
        const renderedHeight = image.clientHeight || 1;

        return {
            naturalWidth,
            naturalHeight,
            renderedWidth,
            renderedHeight,
            scaleX: naturalWidth / renderedWidth,
            scaleY: naturalHeight / renderedHeight,
        };
    }

    function getImageFrame() {
        const imageRect = image.getBoundingClientRect();
        const paperRect = paper.getBoundingClientRect();

        return {
            left: imageRect.left - paperRect.left,
            top: imageRect.top - paperRect.top,
            width: imageRect.width,
            height: imageRect.height,
        };
    }

    function getRect() {
        return {
            left: parseFloat(box.style.left || 0),
            top: parseFloat(box.style.top || 0),
            width: parseFloat(box.style.width || 0),
            height: parseFloat(box.style.height || 0),
        };
    }

    function setRect(left, top, width, height) {
        box.style.left = `${left}px`;
        box.style.top = `${top}px`;
        box.style.width = `${width}px`;
        box.style.height = `${height}px`;
    }

    function syncFieldsFromBox() {
        const scale = getScale();
        const frame = getImageFrame();
        const rect = getRect();

        const relativeLeft = rect.left - frame.left;
        const relativeTop = rect.top - frame.top;

        fields.canvasWidth.value = Math.round(scale.naturalWidth);
        fields.canvasHeight.value = Math.round(scale.naturalHeight);
        fields.x.value = Math.round(relativeLeft * scale.scaleX);
        fields.y.value = Math.round(relativeTop * scale.scaleY);
        fields.width.value = Math.round(rect.width * scale.scaleX);
        fields.height.value = Math.round(rect.height * scale.scaleY);
    }

    function hasSavedBox() {
        const scale = getScale();

        const x = parseInt(fields.x.value || 0, 10);
        const y = parseInt(fields.y.value || 0, 10);
        const width = parseInt(fields.width.value || 0, 10);
        const height = parseInt(fields.height.value || 0, 10);

        const originalWidth = Math.round(scale.naturalWidth);
        const originalHeight = Math.round(scale.naturalHeight);

        if (width <= 0 || height <= 0) {
            return false;
        }

        const isUncalibratedFullImage =
            x === 0 &&
            y === 0 &&
            width === originalWidth &&
            height === originalHeight;

        return !isUncalibratedFullImage;
    }

    function applyDefaultBox() {
        const frame = getImageFrame();

        const width = Math.round(frame.width * 0.72);
        const height = Math.round(frame.height * 0.62);
        const left = Math.round(frame.left + ((frame.width - width) / 2));
        const top = Math.round(frame.top + ((frame.height - height) / 2));

        setRect(left, top, width, height);
        syncFieldsFromBox();
    }

    function syncBoxFromFields() {
        const scale = getScale();
        const frame = getImageFrame();

        let left = frame.left + (parseFloat(fields.x.value || 0) / scale.scaleX);
        let top = frame.top + (parseFloat(fields.y.value || 0) / scale.scaleY);
        let width = parseFloat(fields.width.value || 0) / scale.scaleX;
        let height = parseFloat(fields.height.value || 0) / scale.scaleY;

        if (!width || !height || width < 60 || height < 60) {
            applyDefaultBox();
            return;
        }

        width = clamp(width, 60, frame.width);
        height = clamp(height, 60, frame.height);
        left = clamp(left, frame.left, frame.left + frame.width - width);
        top = clamp(top, frame.top, frame.top + frame.height - height);

        setRect(left, top, width, height);
        syncFieldsFromBox();
    }

    function startDrag(event) {
        if (event.target.closest('[data-handle]')) {
            return;
        }

        event.preventDefault();

        const rect = getRect();
        state.mode = 'drag';
        state.handle = null;
        state.startX = event.clientX;
        state.startY = event.clientY;
        state.startLeft = rect.left;
        state.startTop = rect.top;
        state.startWidth = rect.width;
        state.startHeight = rect.height;
    }

    function startResize(event) {
        event.preventDefault();
        event.stopPropagation();

        const rect = getRect();
        state.mode = 'resize';
        state.handle = event.target.dataset.handle;
        state.startX = event.clientX;
        state.startY = event.clientY;
        state.startLeft = rect.left;
        state.startTop = rect.top;
        state.startWidth = rect.width;
        state.startHeight = rect.height;
    }

    function resizeRect(dx, dy) {
        const frame = getImageFrame();
        const minSize = 60;

        let left = state.startLeft;
        let top = state.startTop;
        let width = state.startWidth;
        let height = state.startHeight;

        if (state.handle.includes('e')) {
            width = state.startWidth + dx;
        }

        if (state.handle.includes('s')) {
            height = state.startHeight + dy;
        }

        if (state.handle.includes('w')) {
            left = clamp(state.startLeft + dx, frame.left, state.startLeft + state.startWidth - minSize);
            width = state.startWidth + (state.startLeft - left);
        }

        if (state.handle.includes('n')) {
            top = clamp(state.startTop + dy, frame.top, state.startTop + state.startHeight - minSize);
            height = state.startHeight + (state.startTop - top);
        }

        width = clamp(width, minSize, frame.left + frame.width - left);
        height = clamp(height, minSize, frame.top + frame.height - top);

        setRect(left, top, width, height);
        syncFieldsFromBox();
    }

    function onPointerMove(event) {
        if (!state.mode) {
            return;
        }

        const frame = getImageFrame();
        const dx = event.clientX - state.startX;
        const dy = event.clientY - state.startY;

        if (state.mode === 'drag') {
            const left = clamp(state.startLeft + dx, frame.left, frame.left + frame.width - state.startWidth);
            const top = clamp(state.startTop + dy, frame.top, frame.top + frame.height - state.startHeight);

            setRect(left, top, state.startWidth, state.startHeight);
            syncFieldsFromBox();
            return;
        }

        resizeRect(dx, dy);
    }

    function stopInteraction() {
        state.mode = null;
        state.handle = null;
    }

    box.addEventListener('mousedown', startDrag);
    handles.forEach((handle) => {
        handle.addEventListener('mousedown', startResize);
    });

    window.addEventListener('mousemove', onPointerMove);
    window.addEventListener('mouseup', stopInteraction);

    [fields.x, fields.y, fields.width, fields.height].forEach((field) => {
        field.addEventListener('input', syncBoxFromFields);
    });

    if (resetButton) {
        resetButton.addEventListener('click', applyDefaultBox);
    }

    function initializeOrRestore() {
        requestAnimationFrame(function () {
            if (hasSavedBox()) {
                syncBoxFromFields();
            } else {
                applyDefaultBox();
            }
        });
    }

    image.addEventListener('load', initializeOrRestore);

    if (image.complete) {
        initializeOrRestore();
    }
});

window.addEventListener('beforeunload', function () {
    document.documentElement.classList.remove('calibrate-page');
    document.body.classList.remove('calibrate-page');
});
</script>

<style>
html.calibrate-page,
body.calibrate-page {
    height: 100%;
    overflow: auto;
}

.calibrate-shell {
    min-height: calc(100vh - 16px);
    display: flex;
    flex-direction: column;
    gap: 0.4rem;
    padding-bottom: 2rem;
}

.calibrate-topbar {
    flex: 0 0 auto;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
}

.calibrate-workspace {
    flex: 1 1 auto;
    min-height: 0;
    display: flex;
}

.calibrate-panel {
    width: 100%;
    min-height: 0;
    display: flex;
    flex-direction: column;
    border: 1px solid #dee2e6;
    border-radius: 1rem;
    background: #f8f9fa;
    padding: 0.45rem;
    margin-bottom: 1.5rem;
}

.calibrate-panel-header {
    flex: 0 0 auto;
    margin-bottom: 0.15rem;
    display: flex;
    justify-content: space-between;
    gap: 1rem;
    color: #6c757d;
    font-size: 0.875rem;
}

.calibrate-canvas-wrap {
    flex: 1 1 auto;
    min-height: 76vh;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background: #ffffff;
    border-radius: 1rem;
    padding: 0.1rem;
}

.calibrate-canvas {
    width: 100%;
    height: 100%;
    min-height: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: visible;
}

.paper {
    position: relative;
    display: block;
    width: fit-content;
    max-width: 100%;
    max-height: 100%;
    margin: 0 auto;
}

.paper-image {
    display: block;
    width: auto;
    height: auto;
    max-width: min(100%, 920px);
    max-height: 76vh;
    background: #fff;
    border-radius: 0.35rem;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.10);
    user-select: none;
    -webkit-user-drag: none;
}

.selection-box {
    position: absolute;
    border: 2px solid #111827;
    background: rgba(17, 24, 39, 0.08);
    min-width: 60px;
    min-height: 60px;
    cursor: move;
    box-shadow: 0 0 0 9999px rgba(17, 24, 39, 0.06);
    z-index: 5;
    box-sizing: border-box;
    user-select: none;
}

.selection-label {
    position: absolute;
    top: -2rem;
    left: 0;
    padding: 0.3rem 0.55rem;
    border-radius: 999px;
    background: #111827;
    color: #fff;
    font-size: 0.75rem;
    white-space: nowrap;
    z-index: 6;
    pointer-events: none;
}

.handle {
    position: absolute;
    width: 14px;
    height: 14px;
    border: 2px solid #fff;
    border-radius: 999px;
    background: #111827;
    box-shadow: 0 2px 6px rgba(0,0,0,0.18);
    padding: 0;
    z-index: 7;
    touch-action: none;
}

.handle-n  { top: -7px; left: 50%; transform: translateX(-50%); cursor: n-resize; }
.handle-e  { top: 50%; right: -7px; transform: translateY(-50%); cursor: e-resize; }
.handle-s  { bottom: -7px; left: 50%; transform: translateX(-50%); cursor: s-resize; }
.handle-w  { top: 50%; left: -7px; transform: translateY(-50%); cursor: w-resize; }
.handle-ne { top: -7px; right: -7px; cursor: ne-resize; }
.handle-se { right: -7px; bottom: -7px; cursor: se-resize; }
.handle-sw { left: -7px; bottom: -7px; cursor: sw-resize; }
.handle-nw { top: -7px; left: -7px; cursor: nw-resize; }

.calibrate-footer {
    flex: 0 0 auto;
    margin-top: 0.9rem;
    padding-top: 0.85rem;
    border-top: 1px solid #e5e7eb;
}

.calibrate-actions-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
}

.calibrate-actions-note {
    font-size: 0.92rem;
    color: #6b7280;
    line-height: 1.4;
}

.calibrate-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.75rem;
    margin-left: auto;
}

.calibrate-btn-secondary,
.calibrate-btn-primary {
    min-width: 190px;
    min-height: 48px;
    border-radius: 999px;
    padding: 0.8rem 1.35rem;
    font-weight: 600;
}

@media (max-width: 991.98px) {
    .calibrate-shell {
        min-height: auto;
        padding-bottom: 1rem;
        gap: 0.75rem;
    }

    .calibrate-topbar,
    .calibrate-panel-header {
        flex-direction: column;
        align-items: flex-start;
    }

    .calibrate-panel {
        margin-bottom: 1rem;
    }

    .calibrate-canvas-wrap {
        min-height: 55vh;
    }

    .paper-image {
        max-width: 100%;
        max-height: 70vh;
    }

    .calibrate-footer {
        margin-top: 0.75rem;
        padding-top: 0.75rem;
    }

    .calibrate-actions-bar {
        flex-direction: column;
        align-items: stretch;
    }

    .calibrate-actions-note {
        width: 100%;
    }

    .calibrate-actions {
        width: 100%;
        margin-left: 0;
        justify-content: stretch;
        flex-direction: column-reverse;
    }

    .calibrate-btn-secondary,
    .calibrate-btn-primary {
        width: 100%;
        min-width: 0;
    }
}
</style>
@endpush