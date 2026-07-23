@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="h5 mb-1">Guest recent letters</h2>
        <p class="text-muted mb-0">
            Letters saved in this browser session are stored temporarily for 2 hours.
        </p>
    </div>

    <a href="{{ route('guest-letter.start') }}" class="btn btn-primary">
    Create New Letter
</a>
</div>

@if(session('success'))
    <div class="alert alert-success mb-3">
        {{ session('success') }}
    </div>
@endif

<div class="page-card">
    @if($letters->isEmpty())
        <div class="py-4 text-center text-muted">
            <p class="mb-1">No guest letters saved yet.</p>
            <p class="small mb-0">
                Letters you save from the preview step will appear here for 2 hours.
            </p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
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
                                <div class="fw-semibold">{{ $letter->subject }}</div>
                                @if($letter->title)
                                    <div class="text-muted small">{{ $letter->title }}</div>
                                @endif
                            </td>
                            <td>
                                <div>{{ $letter->recipient_name }}</div>
                                @if($letter->recipient_email)
                                    <div class="text-muted small">{{ $letter->recipient_email }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge text-bg-secondary text-capitalize">
                                    {{ $letter->status }}
                                </span>
                            </td>
                            <td>
                                <div class="small">
                                    {{ $letter->created_at->format('Y-m-d H:i') }}
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm" role="group">
                                    <button
                                        type="button"
                                        class="btn btn-outline-dark letter-preview-trigger"
                                        data-preview-url="{{ route('guest-letter.recent.preview', $letter) }}"
                                    >
                                        Preview
                                    </button>

                                    <a href="{{ route('guest-letter.recent.edit', $letter) }}" class="btn btn-outline-secondary">
                                        Edit
                                    </a>

                                    <a href="{{ route('guest-letter.recent.download', $letter) }}" class="btn btn-outline-primary">
                                        Download
                                    </a>

                                    <form action="{{ route('guest-letter.recent.send', $letter) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-dark">
                                            Send
                                        </button>
                                    </form>

                                    <form
                                        action="{{ route('guest-letter.recent.destroy', $letter) }}"
                                        method="POST"
                                        onsubmit="return confirm('Delete this guest letter?')"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger">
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

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('letterPreviewModal');
    const modalFrame = document.getElementById('letterPreviewModalFrame');
    if (!modalEl || !modalFrame) return;

    const modal = new bootstrap.Modal(modalEl);
    let pendingUrl = null;

    document.querySelectorAll('.letter-preview-trigger').forEach(function (trigger) {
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