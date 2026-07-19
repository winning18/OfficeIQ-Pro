<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $letter->subject }} - Continuation</title>
    <style>
        @page {
            margin: 92pt 60pt 72pt 60pt;
        }

        html, body {
            margin: 0;
            padding: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111;
            line-height: 1.55;
        }

        body {
            margin: 70pt 40pt 0 40pt;
            padding: 0;
        }

        .body {
            margin: 0;
            padding: 0;
        }

        .body p {
            margin: 0 0 8pt 0;
        }

        .signature-block {
            margin-top: 28pt;
            page-break-inside: avoid;
        }

        .sign-off-text {
            margin: 0 0 10pt 0;
        }

        .signature-image {
            display: block;
            width: 110pt;
            height: auto;
            margin: 0 0 6pt 0;
        }

        .signature-space {
            display: block;
            width: 110pt;
            height: 48pt;
        }

        .writer-name {
            font-weight: bold;
        }

        .writer-position {
            color: #444;
        }
    </style>
</head>
<body>
@php
    $displayDate = $letter->letter_date ? $letter->letter_date->format('d M Y') : now()->format('d M Y');

    $signatureDataUri = null;
    if ($letter->signatureAsset && !empty($letter->signatureAsset->file_path)) {
        $signaturePath = public_path('storage/' . $letter->signatureAsset->file_path);
        if (file_exists($signaturePath)) {
            $mime = mime_content_type($signaturePath) ?: 'image/png';
            $signatureDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($signaturePath));
        }
    }
@endphp

<div class="body">
    {!! $continuationBodyHtml !!}
</div>

<div class="signature-block">
    @if($letter->sign_off)
        <p class="sign-off-text">{{ $letter->sign_off }}</p>
    @endif

    @if($signatureDataUri)
        <img class="signature-image" src="{{ $signatureDataUri }}" alt="Signature">
    @else
        <div class="signature-space"></div>
    @endif

    @if($letter->writer_name)
        <div class="writer-name">{{ $letter->writer_name }}</div>
    @endif

    @if($letter->writer_position)
        <div class="writer-position">{{ $letter->writer_position }}</div>
    @endif
</div>

<script type="text/php">
if (isset($pdf)) {
    $font = $fontMetrics->getFont("Helvetica", "normal");
    $size = 10;

    $pageTextLeft = {!! json_encode((string) $letter->recipient_name) !!};
    $pageTextRight = {!! json_encode((string) $displayDate) !!};

    $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($font, $size, $pageTextLeft, $pageTextRight) {
        $w = $canvas->get_width();

        $textY = 24;
        $lineY = 44;

        $canvas->line(60, $lineY, $w - 60, $lineY, [0.6, 0.6, 0.6], 1);
        $canvas->text(60, $textY, $pageTextLeft, $font, $size);
        $canvas->text(($w / 2) - 22, $textY, 'Page ' . ($pageNumber + 1), $font, $size);
        $canvas->text($w - 140, $textY, $pageTextRight, $font, $size);
    });
}
</script>
</body>
</html>