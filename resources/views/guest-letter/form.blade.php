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
            <div class="col-md-6">
                <div class="mb-3">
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

                <div class="mb-3">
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

                <div class="mb-3">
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

                <div>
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
            </div>

            <div class="col-md-6">
                <label for="recipient_address" class="form-label">Recipient address</label>
                <textarea
                    name="recipient_address"
                    id="recipient_address"
                    rows="9"
                    class="form-control @error('recipient_address') is-invalid @enderror"
                >{{ old('recipient_address', $draft['recipient_address'] ?? '') }}</textarea>
                @error('recipient_address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                
            </div>
            
            <div class="col-12">
              <br>
              <br>
              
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
              <br>
                @include('partials.letter-body-editor', ['bodyHtmlValue' => old('body_html', $draft['body_html'] ?? '<p></p>')])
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
                                required
                                class="form-control @error('sign_off') is-invalid @enderror"
                                value="{{ old('sign_off', $draft['sign_off'] ?? 'Yours faithfully,') }}"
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
                                required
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
                                required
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
@endsection