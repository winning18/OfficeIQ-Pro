@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h5 mb-1">Edit Letter</h2>
        <p class="text-muted mb-0">Update the details for this saved business letter.</p>
    </div>

    <a href="{{ route('letters.index') }}" class="btn btn-outline-secondary">
        Back to letters
    </a>
</div>

<div class="page-card">
    <form action="{{ route('letters.update', $letter) }}" method="POST" id="letterForm">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <div class="col-md-4">
                <label for="letter_date" class="form-label">Date</label>
                <input
                    type="date"
                    name="letter_date"
                    id="letter_date"
                    class="form-control @error('letter_date') is-invalid @enderror"
                    value="{{ old('letter_date', optional($letter->letter_date)->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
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
                    value="{{ old('recipient_name', $letter->recipient_name) }}"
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
                    value="{{ old('recipient_email', $letter->recipient_email) }}"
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
                    value="{{ old('recipient_company', $letter->recipient_company) }}"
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
                >{{ old('recipient_address', $letter->recipient_address) }}</textarea>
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
                    value="{{ old('salutation', $letter->salutation) }}"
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
                    value="{{ old('subject', $letter->subject) }}"
                    required
                >
                @error('subject')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="border rounded p-3 bg-light">
                    <h3 class="h6 mb-1">Brand assets</h3>
                    <p class="text-muted small mb-3">Optionally attach saved assets to this letter.</p>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="letterhead_asset_id" class="form-label">Letterhead</label>
                            <select
                                name="letterhead_asset_id"
                                id="letterhead_asset_id"
                                class="form-select @error('letterhead_asset_id') is-invalid @enderror"
                            >
                                <option value="">None selected</option>
                                @forelse($letterheads as $asset)
                                    <option value="{{ $asset->id }}" {{ old('letterhead_asset_id', $letter->letterhead_asset_id) == $asset->id ? 'selected' : '' }}>
                                        {{ $asset->name }}
                                    </option>
                                @empty
                                    <option value="" disabled>No letterheads available</option>
                                @endforelse
                            </select>
                            @error('letterhead_asset_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="logo_asset_id" class="form-label">Logo</label>
                            <select
                                name="logo_asset_id"
                                id="logo_asset_id"
                                class="form-select @error('logo_asset_id') is-invalid @enderror"
                            >
                                <option value="">None selected</option>
                                @forelse($logos as $asset)
                                    <option value="{{ $asset->id }}" {{ old('logo_asset_id', $letter->logo_asset_id) == $asset->id ? 'selected' : '' }}>
                                        {{ $asset->name }}
                                    </option>
                                @empty
                                    <option value="" disabled>No logos available</option>
                                @endforelse
                            </select>
                            @error('logo_asset_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-4">
                            <label for="signature_asset_id" class="form-label">Signature</label>
                            <select
                                name="signature_asset_id"
                                id="signature_asset_id"
                                class="form-select @error('signature_asset_id') is-invalid @enderror"
                            >
                                <option value="">None selected</option>
                                @forelse($signatures as $asset)
                                    <option value="{{ $asset->id }}" {{ old('signature_asset_id', $letter->signature_asset_id) == $asset->id ? 'selected' : '' }}>
                                        {{ $asset->name }}
                                    </option>
                                @empty
                                    <option value="" disabled>No signatures available</option>
                                @endforelse
                            </select>
                            @error('signature_asset_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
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
                    >{!! old('body_html', $letter->body_html ?: '<p></p>') !!}</div>
                </div>

                <textarea
                    name="body_html"
                    id="body_html"
                    class="d-none"
                    required
                >{{ old('body_html', $letter->body_html) }}</textarea>

                @error('body_html')
                    <div class="text-danger small mt-1">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12">
                <div class="border rounded p-3 bg-light">
                    <h3 class="h6 mb-1">Sign-off</h3>
                    <p class="text-muted small mb-3">
                        How the letter closes. The signature (if attached above) and writer details render beneath this.
                    </p>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="sign_off" class="form-label">Closing</label>
                            <input
                                type="text"
                                name="sign_off"
                                id="sign_off"
                                class="form-control @error('sign_off') is-invalid @enderror"
                                value="{{ old('sign_off', $letter->sign_off) }}"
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
                                value="{{ old('writer_name', $letter->writer_name) }}"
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
                                value="{{ old('writer_position', $letter->writer_position) }}"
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
            <button type="submit" class="btn btn-primary">Update letter</button>
            <a href="{{ route('letters.index') }}" class="btn btn-outline-secondary">Cancel</a>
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