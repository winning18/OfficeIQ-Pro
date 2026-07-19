<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $letter->subject }}</title>
    <style>
        @page {
            margin: 0;
        }


        html, body {
            margin: 0;
            padding: 0;
            width: 595pt;
            height: 842pt;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #111;
            line-height: 1.55;
        }


        body {
            position: relative;
        }


        .letterhead-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 595pt;
            height: 842pt;
            z-index: -1;
        }


        .letterhead-bg img {
            display: block;
            width: 595pt;
            height: 842pt;
        }


        .content-box {
            position: relative;
            box-sizing: border-box;
        }


        .date-row {
            text-align: right;
            margin-bottom: 18pt;
        }


        .recipient {
            margin-bottom: 18pt;
        }


        .recipient p,
        .body p {
            margin: 0 0 8pt 0;
        }


        .salutation {
            margin-bottom: 12pt;
        }


        .subject {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 14pt;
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


    $pageWidth = 595;
    $pageHeight = 842;


    $letterheadDataUri = null;
    if ($letter->letterheadAsset && !empty($letter->letterheadAsset->file_path)) {
        $absolutePath = public_path('storage/' . $letter->letterheadAsset->file_path);
        if (file_exists($absolutePath)) {
            $mime = mime_content_type($absolutePath) ?: 'image/png';
            $letterheadDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($absolutePath));
        }
    }


    $signatureDataUri = null;
    if ($letter->signatureAsset && !empty($letter->signatureAsset->file_path)) {
        $signaturePath = public_path('storage/' . $letter->signatureAsset->file_path);
        if (file_exists($signaturePath)) {
            $mime = mime_content_type($signaturePath) ?: 'image/png';
            $signatureDataUri = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($signaturePath));
        }
    }


    $asset = $letter->letterheadAsset;


    $originalWidth = $asset?->original_width ?: $pageWidth;
    $originalHeight = $asset?->original_height ?: $pageHeight;


    $contentX = $asset?->content_x ?? 60;
    $contentY = $asset?->content_y ?? 100;
    $contentWidth = $asset?->content_width ?? ($originalWidth - 120);


    $scaleX = $pageWidth / $originalWidth;
    $scaleY = $pageHeight / $originalHeight;


    $boxLeft = round($contentX * $scaleX, 2);
    $boxTop = round($contentY * $scaleY, 2);
    $boxWidth = round($contentWidth * $scaleX, 2);
@endphp


@if($letterheadDataUri)
    <div class="letterhead-bg">
        <img src="{{ $letterheadDataUri }}" alt="Letterhead">
    </div>
@endif


@php
    $boxBottom = $pageHeight - ($boxTop + ($asset?->content_height ? round($asset->content_height * $scaleY, 2) : ($pageHeight - $boxTop - 90)));
    $safeBottomPadding = max($boxBottom, 70);
@endphp


<div
    class="content-box"
    style="
        margin-left: {{ $boxLeft }}pt;
        margin-top: {{ $boxTop }}pt;
        width: {{ $boxWidth }}pt;
        padding: 0 10pt {{ $safeBottomPadding }}pt 2pt;
    "
>
    <div class="date-row">{{ $displayDate }}</div>


    <div class="recipient">
        <p>{{ $letter->recipient_name }}</p>


        @if($letter->recipient_company)
            <p>{{ $letter->recipient_company }}</p>
        @endif


        @if($letter->recipient_address)
            <p>{!! nl2br(e($letter->recipient_address)) !!}</p>
        @endif
    </div>


    @if($letter->salutation)
        <div class="salutation">{{ $letter->salutation }}</div>
    @endif


    <div class="subject">{{ $letter->subject }}</div>


    <div class="body">
        {!! $letter->body_html !!}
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
</div>
</body>
</html>