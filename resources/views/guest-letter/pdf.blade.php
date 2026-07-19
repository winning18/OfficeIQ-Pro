<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $draft['subject'] ?? 'Letter' }}</title>
    <style>
        @page {
            margin: 0;
        }

        html, body {
            margin: 0;
            padding: 0;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #111;
            font-size: 12pt;
            line-height: 1.55;
        }

        p {
            margin: 0 0 8pt 0;
        }

        ul, ol {
            margin: 0 0 8pt 18pt;
            padding: 0;
        }

        h1, h2, h3, h4 {
            margin: 0 0 8pt 0;
            line-height: 1.35;
        }

        img {
            max-width: 100%;
            height: auto;
        }

        .pdf-page {
            page-break-after: always;
        }

        .pdf-page:last-child {
            page-break-after: auto;
        }

        .pdf-first-page {
            position: relative;
            width: 210mm;
            height: 297mm;
        }

        .pdf-first-letterhead {
            position: absolute;
            top: 0;
            left: 0;
            width: 210mm;
            height: 297mm;
            z-index: 1;
        }

        .pdf-first-letterhead img {
            display: block;
            width: 210mm;
            height: 297mm;
        }

        .pdf-first-content {
            position: absolute;
            z-index: 2;
            left: {{ (($page['content_x'] ?? 120) / ($page['width'] ?? 1240)) * 210 }}mm;
            top: {{ (($page['content_y'] ?? 160) / ($page['height'] ?? 1754)) * 297 }}mm;
            width: {{ (($page['content_width'] ?? 1000) / ($page['width'] ?? 1240)) * 210 }}mm;
            height: {{ (($page['content_height'] ?? 1350) / ($page['height'] ?? 1754)) * 297 }}mm;
            overflow: hidden;
        }

        .pdf-continuation-page {
            position: relative;
            width: 210mm;
            height: 297mm;
        }

        .pdf-continuation-header {
            position: absolute;
            top: 12mm;
            left: 20mm;
            right: 20mm;
            font-size: 10pt;
        }

        .pdf-continuation-header table {
            width: 100%;
            border-collapse: collapse;
        }

        .pdf-continuation-header td {
            padding: 0;
            vertical-align: top;
        }

        .pdf-continuation-header .left {
            text-align: left;
        }

        .pdf-continuation-header .center {
            text-align: center;
        }

        .pdf-continuation-header .right {
            text-align: right;
        }

        .pdf-continuation-rule {
            margin-top: 4mm;
            border-top: 1px solid #999;
        }

        .pdf-continuation-content {
    position: absolute;
    top: 28mm;
    left: 12mm;
    width: 186mm;
    height: 258mm;
    overflow: hidden;
}

        .pdf-date {
            text-align: right;
            margin: 0 0 18pt 0;
        }

        .pdf-subject {
            margin: 10pt 0 12pt 0;
            font-size: 14pt;
            font-weight: bold;
            line-height: 1.35;
        }

        .pdf-signature-block {
            margin-top: 28pt;
            page-break-inside: avoid;
        }

        .pdf-sign-off-text {
            margin: 0 0 10pt 0;
        }

        .pdf-signature-image {
            display: block;
            width: 110pt;
            height: auto;
            margin: 0 0 6pt 0;
        }

        .pdf-signature-space {
            display: block;
            width: 110pt;
            height: 48pt;
        }

        .pdf-signature-name {
            font-weight: bold;
        }

        .pdf-writer-position {
            color: #444;
        }
    </style>
</head>
<body>
@php
    $displayDate = !empty($draft['letter_date'])
        ? \Illuminate\Support\Carbon::parse($draft['letter_date'])->format('d M Y')
        : now()->format('d M Y');

    $recipientName = $draft['recipient_name'] ?? '';
    $totalPages = count($pages ?? []);
@endphp

@foreach(($pages ?? [[]]) as $pageIndex => $pageBlocks)
    @php
        $pageNumber = $pageIndex + 1;
    @endphp

    @if($pageIndex === 0)
        <div class="pdf-page pdf-first-page">
            @if($letterhead)
                <div class="pdf-first-letterhead">
                    <img src="{{ public_path('storage/' . $letterhead->file_path) }}" alt="">
                </div>
            @endif

            <div class="pdf-first-content">
                @foreach($pageBlocks as $block)
                    {!! $block !!}
                @endforeach

                @if($pageNumber === $totalPages)
                    <div class="pdf-signature-block">
                        @if(!empty($draft['sign_off']))
                            <p class="pdf-sign-off-text">{{ $draft['sign_off'] }}</p>
                        @endif

                        @if($signature)
                            <img class="pdf-signature-image" src="{{ public_path('storage/' . $signature->file_path) }}" alt="Signature">
                        @else
                            <div class="pdf-signature-space"></div>
                        @endif

                        @if(!empty($draft['writer_name']))
                            <div class="pdf-signature-name">{{ $draft['writer_name'] }}</div>
                        @endif

                        @if(!empty($draft['writer_position']))
                            <div class="pdf-writer-position">{{ $draft['writer_position'] }}</div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @else
        <div class="pdf-page pdf-continuation-page">
            <div class="pdf-continuation-header">
                <table>
                    <tr>
                        <td class="left">{{ $recipientName }}</td>
                        <td class="center">Page {{ $pageNumber }}</td>
                        <td class="right">{{ $displayDate }}</td>
                    </tr>
                </table>
                <div class="pdf-continuation-rule"></div>
            </div>

            <div class="pdf-continuation-content">
                @foreach($pageBlocks as $block)
                    {!! $block !!}
                @endforeach

                @if($pageNumber === $totalPages)
                    <div class="pdf-signature-block">
                        @if(!empty($draft['sign_off']))
                            <p class="pdf-sign-off-text">{{ $draft['sign_off'] }}</p>
                        @endif

                        @if($signature)
                            <img class="pdf-signature-image" src="{{ public_path('storage/' . $signature->file_path) }}" alt="Signature">
                        @else
                            <div class="pdf-signature-space"></div>
                        @endif

                        @if(!empty($draft['writer_name']))
                            <div class="pdf-signature-name">{{ $draft['writer_name'] }}</div>
                        @endif

                        @if(!empty($draft['writer_position']))
                            <div class="pdf-writer-position">{{ $draft['writer_position'] }}</div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @endif
@endforeach
</body>
</html>