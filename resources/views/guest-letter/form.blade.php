@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h5 mb-1">Create Guest Letter</h2>
        <p class="text-muted mb-0">Fill in the core details for this guest business letter.</p>
    </div>

    <a href="{{ route('guest-letter.signature') }}" class="btn btn-outline-secondary">
        Back
    </a>
</div>

<div class="page-card">
    <form action="{{ route('guest-letter.form.store') }}" method="POST" id="letterForm">
        @csrf

        <div class="row g-3">
            <div class="col-md-4">
                <label for="letter_date" class="form-label">Date</label>
                <input
                    type="date"
                    name="letter_date"
                    id="letter_date"
                    class="form-control @error('letter_date') is-invalid @enderror"
                    value="{{ old('letter_date', $draft['letter_date'] ?? now()->format('Y-m-d')) }}"
                >
                @error('letter_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="recipient_name" class="form-label">Recipient name</label>
                <input
                    type="text"
                    name="recipient_name"
                    id="recipient_name"
                    class="form-control @error('recipient_name') is-invalid @enderror"
                    value="{{ old('recipient_name', $draft['recipient_name'] ?? '') }}"
                    required
                >
                @error('recipient_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="recipient_email" class="form-label">Recipient email</label>
                <input
                    type="email"
                    name="recipient_email"
                    id="recipient_email"
                    class="form-control @error('recipient_email') is-invalid @enderror"
                    value="{{ old('recipient_email', $draft['recipient_email'] ?? '') }}"
                >
                @error('recipient_email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="recipient_company" class="form-label">Recipient company</label>
                <input
                    type="text"
                    name="recipient_company"
                    id="recipient_company"
                    class="form-control @error('recipient_company') is-invalid @enderror"
                    value="{{ old('recipient_company', $draft['recipient_company'] ?? '') }}"
                >
                @error('recipient_company')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-md-6">
                <label for="recipient_address" class="form-label">Recipient address</label>
                <textarea
                    name="recipient_address"
                    id="recipient_address"
                    rows="3"
                    class="form-control @error('recipient_address') is-invalid @enderror"
                >{{ old('recipient_address', $draft['recipient_address'] ?? '') }}</textarea>
                @error('recipient_address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="salutation" class="form-label">Salutation</label>
                <input
                    type="text"
                    name="salutation"
                    id="salutation"
                    class="form-control @error('salutation') is-invalid @enderror"
                    value="{{ old('salutation', $draft['salutation'] ?? '') }}"
                    placeholder="e.g. Dear Sir, Dear Ms. Johnson,"
                >
                @error('salutation')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <label for="subject" class="form-label">Subject</label>
                <input
                    type="text"
                    name="subject"
                    id="subject"
                    class="form-control @error('subject') is-invalid @enderror"
                    value="{{ old('subject', $draft['subject'] ?? '') }}"
                    required
                >
                @error('subject')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="border rounded p-3 bg-light">
                    <h3 class="h6 mb-1">Uploaded assets</h3>
                    <p class="text-muted small mb-3">These assets are attached from the current guest session.</p>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Letterhead</label>
                            <div class="form-control bg-white d-flex justify-content-between align-items-center">
                                <span>{{ $letterhead?->name ?? 'No letterhead uploaded' }}</span>
                                @if($letterhead)
                                    <span class="badge text-bg-success">Attached</span>
                                @endif
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Signature</label>
                            <div class="form-control bg-white d-flex justify-content-between align-items-center">
                                <span>{{ $signature?->name ?? 'No signature uploaded' }}</span>
                                @if($signature)
                                    <span class="badge text-bg-success">Attached</span>
                                @else
                                    <span class="badge text-bg-secondary">Skipped</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <label class="form-label">Letter body</label>

                <div class="border rounded overflow-hidden @error('body_html') border-danger @enderror">
                    <div class="btn-toolbar gap-2 p-2 border-bottom bg-light" role="toolbar" aria-label="Letter formatting toolbar">
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary editor-btn" data-command="bold"><strong>B</strong></button>
                            <button type="button" class="btn btn-outline-secondary editor-btn" data-command="italic"><em>I</em></button>
                            <button type="button" class="btn btn-outline-secondary editor-btn" data-command="underline"><u>U</u></button>
                        </div>

                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary editor-btn" data-command="insertUnorderedList">• List</button>
                            <button type="button" class="btn btn-outline-secondary editor-btn" data-command="insertOrderedList">1. List</button>
                        </div>

                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary editor-btn" data-command="justifyLeft">Left</button>
                            <button type="button" class="btn btn-outline-secondary editor-btn" data-command="justifyCenter">Center</button>
                            <button type="button" class="btn btn-outline-secondary editor-btn" data-command="justifyRight">Right</button>
                        </div>

                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary" id="addParagraph">Paragraph</button>
                            <button type="button" class="btn btn-outline-secondary" id="clearFormatting">Clear</button>
                        </div>
                    </div>

                    <div
                        id="body_editor"
                        contenteditable="true"
                        class="p-3"
                        style="min-height: 260px; background: #fff; outline: none;"
                    >{!! old('body_html', $draft['body_html'] ?? '<p></p>') !!}</div>
                </div>

                <textarea
                    name="body_html"
                    id="body_html"
                    class="d-none"
                    required
                >{{ old('body_html', $draft['body_html'] ?? '') }}</textarea>

                @error('body_html')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="border rounded p-3 bg-light">
                    <h3 class="h6 mb-1">Sign-off</h3>
                    <p class="text-muted small mb-3">
                        How the letter closes. The signature (if uploaded) and writer details render beneath this.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="sign_off" class="form-label">Closing</label>
                            <input
                                type="text"
                                name="sign_off"
                                id="sign_off"
                                class="form-control @error('sign_off') is-invalid @enderror"
                                value="{{ old('sign_off', $draft['sign_off'] ?? 'Yours faithfully') }}"
                            >
                            @error('sign_off')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="writer_name" class="form-label">Writer name</label>
                            <input
                                type="text"
                                name="writer_name"
                                id="writer_name"
                                class="form-control @error('writer_name') is-invalid @enderror"
                                value="{{ old('writer_name', $draft['writer_name'] ?? '') }}"
                                placeholder="e.g. Alan Jackson"
                            >
                            @error('writer_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="writer_position" class="form-label">Writer position</label>
                            <input
                                type="text"
                                name="writer_position"
                                id="writer_position"
                                class="form-control @error('writer_position') is-invalid @enderror"
                                value="{{ old('writer_position', $draft['writer_position'] ?? '') }}"
                                placeholder="e.g. Head of Operations"
                            >
                            @error('writer_position')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary">Preview letter</button>
            <a href="{{ route('guest-letter.signature') }}" class="btn btn-outline-secondary">Cancel</a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('letterForm');
    const editor = document.getElementById('body_editor');
    const hidden = document.getElementById('body_html');
    const buttons = document.querySelectorAll('.editor-btn');
    const paragraphButton = document.getElementById('addParagraph');
    const clearButton = document.getElementById('clearFormatting');

    function syncEditor() {
        hidden.value = editor.innerHTML.trim();
    }

    buttons.forEach(button => {
        button.addEventListener('click', function () {
            const command = this.dataset.command;
            document.execCommand(command, false, null);
            syncEditor();
            editor.focus();
        });
    });

    paragraphButton.addEventListener('click', function () {
        document.execCommand('formatBlock', false, 'p');
        syncEditor();
        editor.focus();
    });

    clearButton.addEventListener('click', function () {
        document.execCommand('removeFormat', false, null);
        syncEditor();
        editor.focus();
    });

    editor.addEventListener('input', syncEditor);

    form.addEventListener('submit', function () {
        syncEditor();
    });

    syncEditor();
});
</script>
@endsection