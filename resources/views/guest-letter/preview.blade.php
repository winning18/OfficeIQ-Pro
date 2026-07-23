@extends('layouts.app')

@section('content')
<style>
    .preview-toolbar {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .preview-toolbar__actions {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .preview-thumb-trigger {
        cursor: zoom-in;
        position: relative;
        display: inline-block;
    }

    .preview-thumb-overlay {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        background: rgba(17, 24, 39, 0);
        color: #fff;
        font-weight: 600;
        font-size: 0.85rem;
        opacity: 0;
        border-radius: 0.5rem;
        transition: opacity 0.15s ease, background 0.15s ease;
    }

    .preview-thumb-trigger:hover .preview-thumb-overlay {
        opacity: 1;
        background: rgba(17, 24, 39, 0.45);
    }
</style>

<div class="preview-toolbar">
    <div>
        <h2 class="h5 mb-1">Preview letter</h2>
        <p class="text-muted mb-0">
            Review the final layout before download or send.
        </p>
    </div>

    <div class="preview-toolbar__actions">
        <a href="{{ route('guest-letter.form') }}" class="btn btn-outline-secondary">
            Back to edit
        </a>

        @if (Route::has('guest-letter.preview.download'))
            <form action="{{ route('guest-letter.preview.download') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Download</button>
            </form>
        @endif

        @if (Route::has('guest-letter.preview.save'))
            <form action="{{ route('guest-letter.preview.save') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-primary">Save</button>
            </form>
        @endif

        @if (Route::has('guest-letter.preview.send'))
            <form action="{{ route('guest-letter.preview.send') }}" method="POST" class="d-inline-flex gap-2 align-items-center">
                @csrf
                <button type="submit" class="btn btn-outline-dark">Send</button>
            </form>
        @endif
    </div>
</div>

<div class="page-card d-flex flex-column align-items-center gap-2 py-4">
    <button
        type="button"
        class="preview-thumb-trigger btn p-0 border-0 bg-transparent"
        data-bs-toggle="modal"
        data-bs-target="#letterPreviewModal"
        aria-label="View full-size preview"
    >
        @include('partials.letter-preview', [
            'draft' => $draft,
            'letterhead' => $letterhead,
            'signature' => $signature,
            'metrics' => $metrics,
            'interactive' => false,
            'scale' => 0.16,
        ])
        <div class="preview-thumb-overlay">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="7" cy="7" r="5.5" stroke="currentColor" stroke-width="1.4"/>
                <path d="M11 11L14.5 14.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
            </svg>
            Click to view
        </div>
    </button>
    <small class="text-muted">Click to view full size and page through the letter</small>
</div>

<div class="modal fade" id="letterPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Letter preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                @include('partials.letter-preview', [
                    'draft' => $draft,
                    'letterhead' => $letterhead,
                    'signature' => $signature,
                    'metrics' => $metrics,
                    'interactive' => true,
                ])
            </div>
        </div>
    </div>
</div>
@endsection
