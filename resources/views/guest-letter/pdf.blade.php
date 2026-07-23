<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $draft['subject'] ?? 'Letter' }}</title>
    <style>
    @page {
        margin: {{ $metrics['continuationTop'] }}pt {{ $metrics['continuationRight'] }}pt {{ $metrics['continuationBottom'] }}pt {{ $metrics['continuationLeft'] }}pt;
    }

    @page :first {
        margin: {{ $metrics['marginTop'] }}pt {{ $metrics['marginRight'] }}pt {{ $metrics['marginBottom'] }}pt {{ $metrics['marginLeft'] }}pt;
    }

    /* body only, not "html, body" — styling html and body with the same
       margin:0/padding:0 rule triggers a DomPDF layout bug where a block that
       lands as the sole content of a fresh page (e.g. the signature block
       pushed to its own page) renders at x=0 instead of the page's margin,
       overlapping the running header. Confirmed via isolated repro. */
    body {
        margin: 0;
        padding: 0;
        font-family: DejaVu Sans, sans-serif;
        font-size: 12pt;
        color: #111;
        /* Unitless, not an explicit length — DomPDF's real rendered line pitch
           for a unitless line-height is getFontHeight() * this number (its
           own ascent/descent metrics, not font-size — confirmed empirically),
           and giving it an explicit length instead makes it render at a
           DIFFERENT, larger pitch again (also confirmed empirically) — so
           this specific unitless value is what actually reproduces the pitch
           LetterPageMetrics::compute()'s lineHeights are calculated to match.
           The preview (a real browser, spec-compliant) needs the computed
           explicit length instead — see partials/letter-preview.blade.php. */
        line-height: 1.15;
    }

    .pdf-letterhead-bg {
        position: absolute;
        top: -{{ $metrics['marginTop'] }}pt;
        left: -{{ $metrics['marginLeft'] }}pt;
        width: {{ $metrics['pageWidth'] }}pt;
        height: {{ $metrics['pageHeight'] }}pt;
        z-index: -1;
    }

    .pdf-letterhead-bg img {
        display: block;
        width: {{ $metrics['pageWidth'] }}pt;
        height: {{ $metrics['pageHeight'] }}pt;
    }

    p { margin: 0 0 8pt 0; }
    ul, ol { margin: 0 0 8pt 18pt; padding: 0; }
    h1, h2, h3 { margin: 0 0 8pt 0; font-weight: bold; }
    h1 { font-size: 18pt; line-height: 1.3; }
    h2 { font-size: 15pt; line-height: 1.3; }
    h3 { font-size: 13pt; line-height: 1.3; }
    img { max-width: 100%; height: auto; }
    hr { margin: 8pt 0; border: none; border-top: 1px solid #ced4da; }

    .pdf-date {
        text-align: right;
        margin-bottom: 18pt;
    }

    .pdf-recipient {
        margin-bottom: 18pt;
    }

    .pdf-salutation {
        margin-bottom: 12pt;
    }

    .pdf-subject {
        font-size: 14pt;
        font-weight: bold;
        line-height: 1.15;
        margin-bottom: 14pt;
    }

    .pdf-signature-block {
        /* padding, not margin: margin-top collapses away when this block lands
           as the first thing on a fresh continuation page (forced page break),
           crowding it against the running header — padding survives that. */
        padding-top: 14pt;
        page-break-inside: avoid;
    }

    .pdf-sign-off-text {
        margin: 0 0 6pt 0;
    }

    .pdf-signature-image {
        display: block;
        width: 110pt;
        height: auto;
        margin: 0 0 4pt 0;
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
@if($letterheadDataUri)
    <div class="pdf-letterhead-bg">
        <img src="{{ $letterheadDataUri }}" alt="Letterhead">
    </div>
@endif

<div class="pdf-date">{{ $displayDate }}</div>

<div class="pdf-recipient">
    @if(!empty($draft['recipient_name']))
        <p>{{ $draft['recipient_name'] }}</p>
    @endif

    @if(!empty($draft['recipient_company']))
        <p>{{ $draft['recipient_company'] }}</p>
    @endif

    @if(!empty($draft['recipient_address']))
        <p>{!! nl2br(e($draft['recipient_address'])) !!}</p>
    @endif
</div>

@if(!empty($draft['salutation']))
    <div class="pdf-salutation">{{ $draft['salutation'] }}</div>
@endif

<div class="pdf-subject">{{ $draft['subject'] ?? '' }}</div>

{{-- $pages holds pre-paginated HTML fragments from LetterPdfPaginator, which
     measures real text width/height with DomPDF's own font metrics so each
     page fills the calibrated content box up to its exact boundary — DomPDF's
     own automatic page-break search prefers breaking between paragraphs even
     when that leaves most of a page blank, so it can't be relied on here. --}}
@foreach($pages as $i => $pageHtml)
    @if($i > 0)
        <div style="page-break-before: always;"></div>
    @endif
    {!! $pageHtml !!}
@endforeach

<script type="text/php">
if (isset($pdf)) {
    $font = $fontMetrics->getFont("Helvetica", "normal");
    $size = 10;

    $pageTextLeft = {!! json_encode((string) ($draft['recipient_name'] ?? '')) !!};
    $pageTextRight = {!! json_encode((string) $displayDate) !!};
    $continuationLeft = {!! json_encode($metrics['continuationLeft']) !!};
    $continuationRight = {!! json_encode($metrics['continuationRight']) !!};

    $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($font, $size, $pageTextLeft, $pageTextRight, $continuationLeft, $continuationRight) {
        if ($pageNumber == 1) {
            return;
        }

        $w = $canvas->get_width();
        $textY = 24;
        $lineY = 44;

        $canvas->line($continuationLeft, $lineY, $w - $continuationRight, $lineY, [0.6, 0.6, 0.6], 1);
        $canvas->text($continuationLeft, $textY, $pageTextLeft, $font, $size);
        $canvas->text(($w / 2) - 22, $textY, 'Page ' . $pageNumber, $font, $size);
        $canvas->text($w - $continuationRight - 104, $textY, $pageTextRight, $font, $size);
    });
}
</script>
</body>
</html>
