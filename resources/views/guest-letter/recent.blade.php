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
                        <th>Expires</th>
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
                            <td>
                                @if($letter->expires_at)
                                    <div class="small">
                                        {{ $letter->expires_at->format('Y-m-d H:i') }}
                                    </div>
                                    @php
                                        $minutes = now()->diffInMinutes($letter->expires_at, false);
                                    @endphp
                                    <div class="text-muted small">
                                        @if($minutes > 0)
                                            Expires in ~{{ $minutes }} min
                                        @else
                                            Expired
                                        @endif
                                    </div>
                                @else
                                    <div class="text-muted small">No expiry</div>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm" role="group">
                                    {{-- Edit guest letter (optional if you add editRecent) --}}
                                    <a href="{{ route('guest-letter.recent.edit', $letter) }}" class="btn btn-outline-secondary">
                                        Edit
                                    </a>

                                    {{-- Download guest letter (wire to your PDF logic) --}}
                                    <a href="{{ route('guest-letter.recent.download', $letter) }}" class="btn btn-outline-primary">
                                        Download
                                    </a>

                                    {{-- Send guest letter (wire to your send logic) --}}
                                    <form action="{{ route('guest-letter.recent.send', $letter) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-dark">
                                            Send
                                        </button>
                                    </form>

                                    {{-- Delete guest letter --}}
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
@endsection