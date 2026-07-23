<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Preview - {{ $letter->subject ?: 'Letter' }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 1rem;
            background: #f8fafc;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }

        .preview-page-toolbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="preview-page-toolbar">
        <div>
            <h1 class="h6 mb-0">{{ $letter->subject ?: 'Untitled letter' }}</h1>
        </div>

        <div class="d-flex gap-2">
            <a href="{{ route('guest-letter.recent') }}" class="btn btn-sm btn-outline-secondary">Back to recent</a>
            <a href="{{ route('guest-letter.recent.download', $letter) }}" class="btn btn-sm btn-outline-primary">Download</a>
        </div>
    </div>

    @include('partials.letter-preview', [
        'draft' => $draft,
        'letterhead' => $letterhead,
        'signature' => $signature,
        'metrics' => $metrics,
        'interactive' => true,
    ])

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
