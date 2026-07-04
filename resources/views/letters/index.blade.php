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


@if($letter->recipient_email)
    <form action="{{ route('letters.send', $letter) }}" method="POST" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-success">
            Send
        </button>
    </form>
@else
    <button type="button" class="btn btn-sm btn-outline-success" disabled>
        Send
    </button>
@endif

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
@endsection