@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <div class="small text-muted text-uppercase">Step 3 of 4</div>
        <h1 class="h4 mb-1">Upload signature</h1>
        <p class="text-muted mb-0">
            Upload a signature image, or skip this step and continue.
        </p>
    </div>

    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body p-4">
            <form
                action="{{ route('guest-letter.signature.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="d-grid gap-3"
            >
                @csrf

                <div>
                    <label for="name" class="form-label">Signature name</label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        class="form-control"
                        value="{{ old('name', 'My Signature') }}"
                    >
                </div>

                <div>
                    <label for="file" class="form-label">Signature file</label>
                    <input
                        type="file"
                        id="file"
                        name="file"
                        class="form-control"
                        accept=".png,.jpg,.jpeg,.pdf"
                    >
                </div>

                <div class="d-flex flex-wrap gap-2 justify-content-between pt-3">
                    <a href="{{ route('guest-letter.letterhead') }}" class="btn btn-outline-secondary">
                        Back
                    </a>

                    <button type="submit" name="action" value="skip" class="btn btn-outline-secondary">
    Skip
</button>

<button type="submit" name="action" value="upload" class="btn btn-primary-custom">
    Continue to letter form
</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection