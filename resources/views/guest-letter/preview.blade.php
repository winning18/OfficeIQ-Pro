@extends('layouts.app')

@section('content')
@php
    $pageWidth = $page['width'] ?? 1240;
    $pageHeight = $page['height'] ?? 1754;
    $contentX = $page['content_x'] ?? 120;
    $contentY = $page['content_y'] ?? 160;
    $contentWidth = $page['content_width'] ?? 1000;
    $contentHeight = $page['content_height'] ?? 1350;

    $previewScale = 0.42;
    $scaledPageWidth = $pageWidth * $previewScale;
    $scaledPageHeight = $pageHeight * $previewScale;
    $scaledContentX = $contentX * $previewScale;
    $scaledContentY = $contentY * $previewScale;
    $scaledContentWidth = $contentWidth * $previewScale;
    $scaledContentHeight = $contentHeight * $previewScale;

    $letterheadUrl = $letterhead ? asset('storage/' . $letterhead->file_path) : null;
    $signatureUrl = $signature ? asset('storage/' . $signature->file_path) : null;
    $displayDate = !empty($draft['letter_date'])
        ? \Illuminate\Support\Carbon::parse($draft['letter_date'])->format('d M Y')
        : now()->format('d M Y');

    // Continuation pages: normal margins, not calibrated frame
    $continuationTop = 70;
    $continuationLeft = 60;
    $continuationRight = 60;
    $continuationBottom = 40;

    $continuationContentTop = 70;
    $continuationContentLeft = 60;
    $continuationContentWidth = $scaledPageWidth - ($continuationLeft + $continuationRight);
    $continuationContentHeight = $scaledPageHeight - ($continuationContentTop + $continuationBottom);
@endphp

<style>
    .preview-toolbar {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
    }

    .preview-toolbar__actions {
        display: flex;
        gap: 0.5rem;
        flex-wrap: wrap;
    }

    .preview-shell {
        background: #eef2f7;
        border: 1px solid #dee2e6;
        border-radius: 1rem;
        padding: 1.5rem;
    }

    .preview-pages {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        align-items: center;
    }

    .preview-page-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
        width: 100%;
    }

    .preview-page-label {
        font-size: 0.875rem;
        color: #6c757d;
    }

    .preview-page {
        position: relative;
        width: {{ $scaledPageWidth }}px;
        min-height: {{ $scaledPageHeight }}px;
        background: #fff;
        border: 1px solid #d9dee7;
        box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
        overflow: hidden;
    }

    .preview-page__letterhead {
        position: absolute;
        inset: 0;
        background-repeat: no-repeat;
        background-position: top left;
        background-size: 100% 100%;
        pointer-events: none;
        z-index: 1;
    }

    /* First-page calibrated content area */
    .preview-page__content {
        position: absolute;
        left: {{ $scaledContentX }}px;
        top: {{ $scaledContentY }}px;
        width: {{ $scaledContentWidth }}px;
        min-height: {{ $scaledContentHeight }}px;
        color: #111;
        overflow: hidden;
        z-index: 3;
    }

    /* Continuation pages: normal margins, not calibrated */
    .preview-page--continuation .preview-page__content {
        left: {{ $continuationContentLeft }}px;
        top: {{ $continuationContentTop }}px;
        width: {{ $continuationContentWidth }}px;
        min-height: {{ $continuationContentHeight }}px;
    }

    .preview-page__guide {
        position: absolute;
        left: {{ $scaledContentX }}px;
        top: {{ $scaledContentY }}px;
        width: {{ $scaledContentWidth }}px;
        height: {{ $scaledContentHeight }}px;
        border: 1px dashed rgba(13, 110, 253, 0.16);
        pointer-events: none;
        z-index: 2;
    }

    .preview-page--continuation .preview-page__guide {
        left: {{ $continuationContentLeft }}px;
        top: {{ $continuationContentTop }}px;
        width: {{ $continuationContentWidth }}px;
        height: {{ $continuationContentHeight }}px;
    }

    .preview-page__content-inner {
        font-family: DejaVu Sans, sans-serif;
        font-size: 12pt;
        color: #111;
        line-height: 1.55;
        word-break: break-word;
    }

    .preview-page__content-inner p {
        margin: 0 0 8pt 0;
    }

    .preview-page__content-inner ul,
    .preview-page__content-inner ol {
        margin: 0 0 8pt 1.25rem;
        padding: 0;
    }

    .preview-page__content-inner h1,
    .preview-page__content-inner h2,
    .preview-page__content-inner h3,
    .preview-page__content-inner h4 {
        margin: 0 0 8pt 0;
        line-height: 1.35;
    }

    .preview-page__content-inner img {
        max-width: 100%;
        height: auto;
    }

    .preview-page__date {
        text-align: right;
        margin: 0 0 18pt 0;
    }

    .preview-page__subject {
    margin: 10pt 0 12pt 0;
    font-size: 14pt;
    font-weight: 700;
    line-height: 1.35;
}

    .preview-page__continuation-header {
        display: none;
    }

    .preview-page--continuation .preview-page__continuation-header {
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        display: block;
        z-index: 4;
    }

    .preview-page__continuation-inner {
        position: absolute;
        top: 24px;
        left: {{ $continuationContentLeft }}px;
        right: {{ $continuationRight }}px;
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        font-family: DejaVu Sans, sans-serif;
        font-size: 10pt;
        color: #111;
    }

    .preview-page__continuation-left {
        text-align: left;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        padding-right: 8px;
    }

    .preview-page__continuation-center {
        text-align: center;
        white-space: nowrap;
    }

    .preview-page__continuation-right {
        text-align: right;
        white-space: nowrap;
        padding-left: 8px;
    }

    .preview-page__continuation-rule {
        position: absolute;
        left: {{ $continuationContentLeft }}px;
        right: {{ $continuationRight }}px;
        top: 44px;
        border-top: 1px solid #999;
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

    .signature-name {
        font-weight: bold;
    }

    .writer-position {
        color: #444;
    }

    .preview-note {
        margin-top: 1rem;
        font-size: 0.875rem;
        color: #6c757d;
        text-align: center;
    }

    @media (max-width: 900px) {
        .preview-shell {
            padding: 0.75rem;
        }

        .preview-page {
            width: min(100%, {{ $scaledPageWidth }}px);
        }
    }

    @media print {
        .preview-toolbar,
        .preview-note,
        .preview-page-label {
            display: none !important;
        }

        .preview-shell {
            background: transparent;
            border: 0;
            padding: 0;
        }

        .preview-page-wrap {
            break-after: page;
            page-break-after: always;
        }

        .preview-page {
            width: 210mm;
            min-height: 297mm;
            box-shadow: none;
            border: 0;
        }
    }
</style>

<div class="preview-toolbar">
    <div>
        <h2 class="h5 mb-1">Preview letter</h2>
        <p class="text-muted mb-0">
            Review the final layout before download or send.
        </p>
    </div>

    <div class="preview-toolbar__actions">
        <a href="{{ route('guest-letter.form') }}" class="btn btn-outline-secondary">
            Back to edit
        </a>

        @if (Route::has('guest-letter.preview.download'))
            <form action="{{ route('guest-letter.preview.download') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Download</button>
            </form>
        @endif

        @if (Route::has('guest-letter.preview.save'))
            <form action="{{ route('guest-letter.preview.save') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-primary">Save for 2 hours</button>
            </form>
        @endif

        @if (Route::has('guest-letter.preview.send'))
    <form action="{{ route('guest-letter.preview.send') }}" method="POST" class="d-inline-flex gap-2 align-items-center">
        @csrf

        
        
        <button type="submit" class="btn btn-outline-dark">Send</button>
    </form>
@endif
    </div>
</div>

<div class="preview-shell">
    <div class="preview-pages" id="previewPages">
        <div class="preview-page-wrap">
            <div class="preview-page-label">Page 1</div>

            <div class="preview-page preview-page--first">
                @if($letterheadUrl)
                    <div
                        class="preview-page__letterhead"
                        style="background-image: url('{{ $letterheadUrl }}');"
                    ></div>
                @endif

                <div class="preview-page__guide"></div>

                <div class="preview-page__content">
                    <div class="preview-page__content-inner" id="previewContentSource">
                        <p class="preview-page__date">{{ $displayDate }}</p>

                        @if(!empty($draft['recipient_name']))
                            <p>{{ $draft['recipient_name'] }}</p>
                        @endif

                        @if(!empty($draft['recipient_company']))
                            <p>{{ $draft['recipient_company'] }}</p>
                        @endif

                        @if(!empty($draft['recipient_email']))
                            <p>{{ $draft['recipient_email'] }}</p>
                        @endif

                        @if(!empty($draft['recipient_address']))
                            <p>{!! nl2br(e($draft['recipient_address'])) !!}</p>
                        @endif

                        @if(!empty($draft['salutation']))
                            <p>{{ $draft['salutation'] }}</p>
                        @endif
                        
                        @if(!empty($draft['subject']))
    <p class="preview-page__subject">{{ $draft['subject'] }}</p>
@endif

                        

                        {!! $draft['body_html'] !!}

                        <div class="signature-block">
                            @if(!empty($draft['sign_off']))
                                <p class="sign-off-text">{{ $draft['sign_off'] }}</p>
                            @endif

                            @if($signatureUrl)
                                <img class="signature-image" src="{{ $signatureUrl }}" alt="Signature">
                            @else
                                <div class="signature-space"></div>
                            @endif

                            @if(!empty($draft['writer_name']))
                                <div class="signature-name">{{ $draft['writer_name'] }}</div>
                            @endif

                            @if(!empty($draft['writer_position']))
                                <div class="writer-position">{{ $draft['writer_position'] }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <p class="preview-note mb-0">
        The first page uses the letterhead. Continuation pages follow the same continuation header format as the PDF output.
    </p>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const pagesContainer = document.getElementById('previewPages');
    const firstPageWrap = pagesContainer.querySelector('.preview-page-wrap');
    const firstPage = firstPageWrap.querySelector('.preview-page');
    const firstContent = document.getElementById('previewContentSource');
    const firstPageHeight = {{ (int) round($scaledContentHeight) }};
    const continuationHeight = {{ (int) round($continuationContentHeight) }};
    const firstPageWidth = {{ (int) round($scaledContentWidth) }};
    const continuationWidth = {{ (int) round($continuationContentWidth) }};
    const recipientName = @json($draft['recipient_name'] ?? '');

    if (!pagesContainer || !firstPage || !firstContent) {
        return;
    }

    function buildContinuationPage(pageNumber, totalPages, html) {
        const wrapper = document.createElement('div');
        wrapper.className = 'preview-page-wrap';

        const label = document.createElement('div');
        label.className = 'preview-page-label';
        label.textContent = `Page ${pageNumber} of ${totalPages}`;

        const page = document.createElement('div');
        page.className = 'preview-page preview-page--continuation';

        const header = document.createElement('div');
        header.className = 'preview-page__continuation-header';
        header.innerHTML = `
            <div class="preview-page__continuation-inner">
                <div class="preview-page__continuation-left">${recipientName || ''}</div>
                <div class="preview-page__continuation-center">Page ${pageNumber}</div>
                <div class="preview-page__continuation-right">{{ $displayDate }}</div>
            </div>
            <div class="preview-page__continuation-rule"></div>
        `;

        const guide = document.createElement('div');
        guide.className = 'preview-page__guide';

        const content = document.createElement('div');
        content.className = 'preview-page__content';

        const inner = document.createElement('div');
        inner.className = 'preview-page__content-inner';
        inner.innerHTML = html;

        content.appendChild(inner);
        page.appendChild(header);
        page.appendChild(guide);
        page.appendChild(content);
        wrapper.appendChild(label);
        wrapper.appendChild(page);

        return wrapper;
    }

    function makeMeasure(width) {
        const measure = document.createElement('div');
        measure.className = 'preview-page__content-inner';
        measure.style.position = 'absolute';
        measure.style.visibility = 'hidden';
        measure.style.left = '-99999px';
        measure.style.top = '0';
        measure.style.width = width + 'px';
        measure.style.pointerEvents = 'none';
        document.body.appendChild(measure);
        return measure;
    }

    function paginateBlocks(html) {
        const temp = document.createElement('div');
        temp.innerHTML = html;

        const blocks = Array.from(temp.childNodes).filter(node => {
            if (node.nodeType === Node.TEXT_NODE) {
                return node.textContent.trim().length > 0;
            }
            return true;
        });

        const pages = [];
        let currentHtml = '';
        let currentLimit = firstPageHeight;
        let currentWidth = firstPageWidth;
        let measure = makeMeasure(currentWidth);

        blocks.forEach((block) => {
            const blockHtml = block.outerHTML ?? block.textContent;
            measure.innerHTML = currentHtml + blockHtml;

            if (measure.offsetHeight > currentLimit && currentHtml !== '') {
                pages.push(currentHtml);
                currentHtml = blockHtml;
                currentLimit = continuationHeight;

                document.body.removeChild(measure);
                currentWidth = continuationWidth;
                measure = makeMeasure(currentWidth);
                measure.innerHTML = currentHtml;
            } else {
                currentHtml += blockHtml;
            }
        });

        if (currentHtml.trim() !== '') {
            pages.push(currentHtml);
        }

        document.body.removeChild(measure);
        return pages;
    }

    function paginatePreview() {
        const html = firstContent.innerHTML.trim();

        if (!html) {
            firstPageWrap.querySelector('.preview-page-label').textContent = 'Page 1 of 1';
            return;
        }

        const pages = paginateBlocks(html);
        const totalPages = Math.max(pages.length, 1);

        firstContent.innerHTML = pages[0] ?? '';
        firstPageWrap.querySelector('.preview-page-label').textContent = `Page 1 of ${totalPages}`;

        for (let i = 1; i < pages.length; i++) {
            pagesContainer.appendChild(
                buildContinuationPage(i + 1, totalPages, pages[i])
            );
        }
    }

    paginatePreview();
});
</script>
@endsection