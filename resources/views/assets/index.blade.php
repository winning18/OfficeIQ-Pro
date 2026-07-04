@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h5 mb-1">Assets</h2>
        <p class="text-muted mb-0">Letterheads, logos, and signatures available for letters.</p>
    </div>

    <a href="{{ route('assets.create') }}" class="btn btn-primary">
        Upload asset
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="page-card">
    @if($assets->count())
        <div class="row g-3">
            @foreach($assets as $asset)
                <div class="col-md-4 col-lg-3">
                    <div class="border rounded p-3 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="badge bg-secondary text-uppercase">{{ $asset->type }}</span>
                            <small class="text-muted">
                                {{ $asset->created_at->format('d M Y') }}
                            </small>
                        </div>

                        <div class="fw-semibold mb-1">{{ $asset->name }}</div>

                        <small class="text-muted d-block mb-2">
                            {{ $asset->original_name }}
                        </small>

                        @if(str_starts_with($asset->mime_type, 'image/'))
                            <button
                                type="button"
                                class="border rounded overflow-hidden mb-3 p-0 bg-white asset-preview-trigger"
                                style="height: 120px; cursor: pointer;"
                                data-bs-toggle="modal"
                                data-bs-target="#assetPreviewModal"
                                data-image="{{ asset('storage/' . $asset->file_path) }}"
                                data-name="{{ $asset->name }}"
                                data-type="{{ strtoupper($asset->type) }}"
                            >
                                <img
                                    src="{{ asset('storage/' . $asset->file_path) }}"
                                    alt="{{ $asset->name }}"
                                    class="w-100 h-100 object-fit-contain"
                                >
                            </button>
                        @else
                            <div class="mb-3">
                                <p class="text-muted mb-2">File type: {{ $asset->mime_type }}</p>
                                <a
                                    href="{{ asset('storage/' . $asset->file_path) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-sm btn-outline-secondary"
                                >
                                    View file
                                </a>
                            </div>
                        @endif

                        <div class="mt-auto d-flex gap-2">
                            <a href="{{ route('assets.edit', $asset) }}" class="btn btn-sm btn-outline-primary">
                                Edit
                            </a>

                            <form
                                action="{{ route('assets.destroy', $asset) }}"
                                method="POST"
                                onsubmit="return confirm('Delete {{ $asset->name }}?');"
                            >
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-3">
            {{ $assets->links() }}
        </div>
    @else
        <div class="text-center py-5">
            <h3 class="h6">No assets yet</h3>
            <p class="text-muted mb-0">Upload your first letterhead, logo, or signature.</p>
        </div>
    @endif
</div>

<div class="modal fade" id="assetPreviewModal" tabindex="-1" aria-labelledby="assetPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="assetPreviewModalLabel">Asset preview</h5>
                    <small class="text-muted" id="assetPreviewMeta"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body text-center bg-light">
                <img
                    id="assetPreviewModalImage"
                    src=""
                    alt=""
                    class="img-fluid rounded border"
                    style="max-height: 75vh;"
                >
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalElement = document.getElementById('assetPreviewModal');
    const modalImage = document.getElementById('assetPreviewModalImage');
    const modalTitle = document.getElementById('assetPreviewModalLabel');
    const modalMeta = document.getElementById('assetPreviewMeta');

    if (!modalElement || typeof bootstrap === 'undefined') {
        return;
    }

    const previewModal = new bootstrap.Modal(modalElement);

    document.querySelectorAll('.asset-preview-trigger').forEach(function (item) {
        item.addEventListener('click', function () {
            modalImage.src = item.dataset.image;
            modalImage.alt = item.dataset.name;
            modalTitle.textContent = item.dataset.name;
            modalMeta.textContent = item.dataset.type;
            previewModal.show();
        });
    });

    modalElement.addEventListener('hidden.bs.modal', function () {
        modalImage.src = '';
        modalImage.alt = '';
        modalTitle.textContent = 'Asset preview';
        modalMeta.textContent = '';
    });
});
</script>
@endpush
@endsection