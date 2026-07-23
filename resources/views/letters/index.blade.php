@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h5 mb-1">All Letters</h2>
        <p class="text-muted mb-0">Manage drafts and completed letters.</p>
    </div>

    <a href="{{ route('letters.create') }}" class="btn btn-primary">
        Create new letter
    </a>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="page-card">
    @if($letters->count())
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Subject</th>
                        <th>Recipient</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($letters as $letter)
                        <tr>
                            <td>
                                <button
                                    type="button"
                                    class="letter-thumb-trigger btn p-0 border-0 bg-transparent"
                                    data-preview-url="{{ route('letters.show', $letter) }}"
                                    aria-label="Preview {{ $letter->subject }}"
                                >
                                    <span class="letter-thumb">
                                        <iframe src="{{ route('letters.show', $letter) }}" tabindex="-1" aria-hidden="true"></iframe>
                                    </span>
                                </button>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $letter->subject }}</div>
                                @if($letter->title)
                                    <small class="text-muted">{{ $letter->title }}</small>
                                @endif
                            </td>

                            <td>
                                <div>{{ $letter->recipient_name }}</div>

                                @if($letter->recipient_company)
                                    <small class="text-muted d-block">{{ $letter->recipient_company }}</small>
                                @endif

                                @if($letter->logoAsset)
                                    <small class="text-muted d-block">Logo: {{ $letter->logoAsset->name }}</small>
                                @endif
                            </td>

                            <td>
                                <span class="badge {{ $letter->status === 'done' ? 'text-bg-success' : 'text-bg-warning' }}">
                                    {{ ucfirst($letter->status) }}
                                </span>
                            </td>

                            <td>{{ $letter->created_at->format('d M Y') }}</td>

                            <td class="text-end">
    <div class="d-flex justify-content-end gap-2 flex-wrap">
        <a href="{{ route('letters.edit', $letter) }}" class="btn btn-sm btn-outline-primary">
            Edit
        </a>

        <a href="{{ route('letters.pdf', $letter) }}" class="btn btn-sm btn-outline-secondary">
            Download PDF
        </a>

        <form action="{{ route('letters.send', $letter) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-success">
                Send
            </button>
        </form>

        <form action="{{ route('letters.destroy', $letter) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this letter?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger">
                Delete
            </button>
        </form>
    </div>
</td>

                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-3">
            {{ $letters->links() }}
        </div>
    @else
        <div class="text-center py-5">
            <h3 class="h6">No letters yet</h3>
            <p class="text-muted">Create your first letter to get started.</p>
        </div>
    @endif
</div>

<div class="modal fade" id="letterPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Letter preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <iframe id="letterPreviewModalFrame" src="" style="width: 100%; height: 80vh; border: 0;"></iframe>
            </div>
        </div>
    </div>
</div>

<style>
.letter-thumb {
    display: block;
    width: 84px;
    height: 112px;
    overflow: hidden;
    border: 1px solid #dee2e6;
    border-radius: 0.5rem;
    background: #f8f9fa;
    position: relative;
    cursor: zoom-in;
}

.letter-thumb iframe {
    position: absolute;
    top: 0;
    left: 0;
    width: 700px;
    height: 933px;
    border: 0;
    pointer-events: none;
    transform: scale(0.12);
    transform-origin: top left;
}

.letter-thumb-trigger:hover .letter-thumb {
    border-color: #adb5bd;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('letterPreviewModal');
    const modalFrame = document.getElementById('letterPreviewModalFrame');
    if (!modalEl || !modalFrame) return;

    const modal = new bootstrap.Modal(modalEl);
    let pendingUrl = null;

    document.querySelectorAll('.letter-thumb-trigger').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            pendingUrl = trigger.dataset.previewUrl;
            modal.show();
        });
    });

    // Load the iframe only once the modal is fully visible — the preview page's
    // pagination math measures element heights, which read as zero while an
    // ancestor is still display:none during the modal's fade-in.
    modalEl.addEventListener('shown.bs.modal', function () {
        if (pendingUrl) {
            modalFrame.src = pendingUrl;
            pendingUrl = null;
        }
    });

    modalEl.addEventListener('hidden.bs.modal', function () {
        modalFrame.src = '';
    });
});
</script>
@endsection