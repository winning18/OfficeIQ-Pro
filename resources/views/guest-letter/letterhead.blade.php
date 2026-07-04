@extends('layouts.app')

@section('content')
<div class="page-card">
    <h1 class="h4 mb-3">Upload letterhead</h1>
    <p class="text-muted mb-4">Upload your letterhead so we can calibrate content and margins.</p>

    <form action="{{ route('guest-letter.letterhead.store') }}" method="post" enctype="multipart/form-data" class="d-flex flex-column gap-3">
        @csrf

        <div class="mb-3">
            <label class="form-label">Letterhead name</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Letterhead file</label>
            <input type="file" name="file" class="form-control" required>
            <small class="text-muted d-block mt-1">PNG, JPG, JPEG or PDF. Max 5 MB.</small>
        </div>

        <button type="submit" class="btn btn-primary-custom">Continue to calibration</button>
    </form>
</div>
@endsection