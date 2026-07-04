<header class="topbar px-4 py-3 d-flex justify-content-between align-items-center">
    <div>
        <h1 class="h4 mb-0">{{ $pageTitle ?? 'Dashboard' }}</h1>
        <small class="text-muted">OfficeIQ Pro workspace</small>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('letters.index') }}" class="btn btn-outline-secondary">
            Recent files
        </a>
        <a href="{{ route('letters.create') }}" class="btn btn-primary">
        Create new letter
        </a>


    </div>
</header>