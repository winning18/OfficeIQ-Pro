@php
    $interactive = $interactive ?? true;
    $previewScale = $scale ?? 0.42;

    // $metrics is the SAME array LetterPageMetrics::compute() hands to the PDF
    // templates (letters/pdf.blade.php, guest-letter/pdf.blade.php) — using it
    // here directly (instead of re-deriving canonical positions from the raw
    // calibration numbers a second time) is what keeps the preview and the PDF
    // paginating against literally identical geometry.
    $metrics = $metrics ?? \App\Services\LetterPageMetrics::compute(null);

    // Everything is laid out once at a fixed canonical A4 size (matching the actual
    // PDF output's own point dimensions), then the whole page is shrunk uniformly via
    // a CSS transform. This is what makes the thumbnail and the expanded view (and any
    // other scale in between) render pixel-identical proportions and paginate exactly
    // the same way — text, margins and the calibrated content box never move relative
    // to each other just because the preview is drawn smaller.
    $a4Width = $metrics['pageWidth'];
    $a4Height = $metrics['pageHeight'];

    $scaledPageWidth = $a4Width * $previewScale;
    $scaledPageHeight = $a4Height * $previewScale;

    $contentXCanonical = $metrics['marginLeft'];
    $contentYCanonical = $metrics['marginTop'];
    $contentWidthCanonical = $a4Width - $metrics['marginLeft'] - $metrics['marginRight'];
    $contentHeightCanonical = $a4Height - $metrics['marginTop'] - $metrics['marginBottom'];

    $letterheadUrl = $letterhead ? asset('storage/' . $letterhead->file_path) : null;
    $signatureUrl = $signature ? asset('storage/' . $signature->file_path) : null;
    $displayDate = !empty($draft['letter_date'])
        ? \Illuminate\Support\Carbon::parse($draft['letter_date'])->format('d M Y')
        : now()->format('d M Y');

    // Layout change: page 2+ shares the exact same left edge and width as page 1's
    // calibrated rectangle (see LetterPageMetrics — continuationLeft/Right are set
    // equal to marginLeft/Right there), so wrapping is identical throughout.
    $continuationContentLeft = $metrics['continuationLeft'];
    $continuationRight = $metrics['continuationRight'];
    $continuationContentTop = $metrics['continuationTop'];
    $continuationContentWidth = $a4Width - $metrics['continuationLeft'] - $metrics['continuationRight'];
    $continuationContentHeight = $a4Height - $metrics['continuationTop'] - $metrics['continuationBottom'];

    $uid = 'lp' . substr(md5((string) microtime(true) . random_int(0, 999999)), 0, 8);
@endphp

<style>
    /* Embeds the EXACT font file DomPDF uses for the PDF (symlinked from
       vendor/dompdf/dompdf/lib/fonts into public/fonts — see LetterPageMetrics'
       class doc) rather than naming "DejaVu Sans" and hoping the OS has a font
       by that name installed. A substituted fallback has different glyph
       widths, so line-wrap points — and therefore page counts — would drift
       between the browser preview and the PDF even with identical geometry. */
    @font-face {
        font-family: 'DejaVu Sans Letter';
        src: url('{{ asset('fonts/DejaVuSans.ttf') }}') format('truetype');
        font-weight: normal;
        font-style: normal;
        font-display: block;
    }
    @font-face {
        font-family: 'DejaVu Sans Letter';
        src: url('{{ asset('fonts/DejaVuSans-Bold.ttf') }}') format('truetype');
        font-weight: bold;
        font-style: normal;
        font-display: block;
    }
    @font-face {
        font-family: 'DejaVu Sans Letter';
        src: url('{{ asset('fonts/DejaVuSans-Oblique.ttf') }}') format('truetype');
        font-weight: normal;
        font-style: italic;
        font-display: block;
    }
    @font-face {
        font-family: 'DejaVu Sans Letter';
        src: url('{{ asset('fonts/DejaVuSans-BoldOblique.ttf') }}') format('truetype');
        font-weight: bold;
        font-style: italic;
        font-display: block;
    }

    .lp-shell-{{ $uid }} {
        background: {{ $interactive ? '#eef2f7' : 'transparent' }};
        border: {{ $interactive ? '1px solid #dee2e6' : '0' }};
        border-radius: 1rem;
        padding: {{ $interactive ? '1.5rem' : '0' }};
    }

    .lp-pages-{{ $uid }} {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        align-items: center;
    }

    .lp-page-wrap-{{ $uid }} {
        display: none;
        flex-direction: column;
        align-items: center;
        gap: 0.5rem;
        width: 100%;
    }

    .lp-page-wrap-{{ $uid }}.lp-active-{{ $uid }} {
        display: flex;
    }

    .lp-page-label-{{ $uid }} {
        font-size: 0.875rem;
        color: #6c757d;
    }

    /* Outer box: this is the page's footprint in the page flow, sized at the
       requested preview scale. Border/shadow live here so they never get scaled. */
    .lp-page-{{ $uid }} {
        position: relative;
        width: {{ $scaledPageWidth }}px;
        height: {{ $scaledPageHeight }}px;
        background: #fff;
        border: 1px solid #d9dee7;
        box-shadow: {{ $interactive ? '0 10px 30px rgba(15, 23, 42, 0.08)' : 'none' }};
        overflow: hidden;
    }

    /* Inner box: always laid out at the fixed canonical A4 size, then visually
       shrunk to fit the outer box exactly (a4Width * scale === outer width). */
    .lp-page-inner-{{ $uid }} {
        position: relative;
        width: {{ $a4Width }}px;
        height: {{ $a4Height }}px;
        transform: scale({{ $previewScale }});
        transform-origin: top left;
    }

    .lp-letterhead-{{ $uid }} {
        position: absolute;
        inset: 0;
        background-repeat: no-repeat;
        background-position: top left;
        background-size: 100% 100%;
        pointer-events: none;
        z-index: 1;
    }

    .lp-content-{{ $uid }} {
        position: absolute;
        left: {{ $contentXCanonical }}px;
        top: {{ $contentYCanonical }}px;
        width: {{ $contentWidthCanonical }}px;
        min-height: {{ $contentHeightCanonical }}px;
        color: #111;
        overflow: hidden;
        z-index: 3;
    }

    .lp-page-wrap-{{ $uid }}.lp-continuation-{{ $uid }} .lp-content-{{ $uid }} {
        left: {{ $continuationContentLeft }}px;
        top: {{ $continuationContentTop }}px;
        width: {{ $continuationContentWidth }}px;
        min-height: {{ $continuationContentHeight }}px;
    }

    .lp-guide-{{ $uid }} {
        position: absolute;
        left: {{ $contentXCanonical }}px;
        top: {{ $contentYCanonical }}px;
        width: {{ $contentWidthCanonical }}px;
        height: {{ $contentHeightCanonical }}px;
        border: 1px dashed rgba(13, 110, 253, 0.16);
        pointer-events: none;
        z-index: 2;
    }

    .lp-page-wrap-{{ $uid }}.lp-continuation-{{ $uid }} .lp-guide-{{ $uid }} {
        left: {{ $continuationContentLeft }}px;
        top: {{ $continuationContentTop }}px;
        width: {{ $continuationContentWidth }}px;
        height: {{ $continuationContentHeight }}px;
    }

    {{--
        Explicit lengths, not unitless multipliers ("line-height: 1.15") —
        DomPDF and the browser each turn a unitless line-height into a
        different actual pitch (DomPDF multiplies the font's own
        ascent/descent metrics, browsers multiply the font-size per spec) —
        a shared explicit value removes the disagreement instead of
        splitting the difference. See LetterPageMetrics::compute().
    --}}
    .lp-inner-{{ $uid }} {
        font-family: 'DejaVu Sans Letter', 'DejaVu Sans', sans-serif;
        font-size: 12px;
        color: #111;
        line-height: {{ $metrics['lineHeights']['body'] }}px;
        word-break: break-word;
    }

    .lp-inner-{{ $uid }} p { margin: 0 0 8px 0; }
    .lp-inner-{{ $uid }} ul,
    .lp-inner-{{ $uid }} ol { margin: 0 0 8px 1.25rem; padding: 0; }
    .lp-inner-{{ $uid }} h1,
    .lp-inner-{{ $uid }} h2,
    .lp-inner-{{ $uid }} h3 { margin: 0 0 8px 0; font-weight: bold; }
    .lp-inner-{{ $uid }} h1 { font-size: 18px; line-height: {{ $metrics['lineHeights']['h1'] }}px; }
    .lp-inner-{{ $uid }} h2 { font-size: 15px; line-height: {{ $metrics['lineHeights']['h2'] }}px; }
    .lp-inner-{{ $uid }} h3 { font-size: 13px; line-height: {{ $metrics['lineHeights']['h3'] }}px; }
    .lp-inner-{{ $uid }} img { max-width: 100%; height: auto; }
    .lp-inner-{{ $uid }} hr { margin: 8px 0; border: none; border-top: 1px solid #ced4da; }
    .lp-inner-{{ $uid }} a { color: #0d6efd; }

    .lp-date-{{ $uid }} { text-align: right; margin: 0 0 18px 0; }

    .lp-subject-{{ $uid }} {
        margin: 10px 0 12px 0;
        font-size: 14px;
        font-weight: 700;
        line-height: {{ $metrics['lineHeights']['subject'] }}px;
    }

    .lp-continuation-header-{{ $uid }} { display: none; }

    .lp-page-wrap-{{ $uid }}.lp-continuation-{{ $uid }} .lp-continuation-header-{{ $uid }} {
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        display: block;
        z-index: 4;
    }

    .lp-continuation-inner-{{ $uid }} {
        position: absolute;
        top: 24px;
        left: {{ $continuationContentLeft }}px;
        right: {{ $continuationRight }}px;
        display: grid;
        grid-template-columns: 1fr auto 1fr;
        align-items: center;
        font-family: 'DejaVu Sans Letter', 'DejaVu Sans', sans-serif;
        font-size: 10px;
        line-height: {{ $metrics['lineHeights']['continuationHeader'] }}px;
        color: #111;
    }

    .lp-continuation-left-{{ $uid }} { text-align: left; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; padding-right: 8px; }
    .lp-continuation-center-{{ $uid }} { text-align: center; white-space: nowrap; }
    .lp-continuation-right-{{ $uid }} { text-align: right; white-space: nowrap; padding-left: 8px; }

    .lp-continuation-rule-{{ $uid }} {
        position: absolute;
        left: {{ $continuationContentLeft }}px;
        right: {{ $continuationRight }}px;
        top: 44px;
        border-top: 1px solid #999;
    }

    .lp-signature-block-{{ $uid }} { margin-top: 14px; }
    .lp-sign-off-{{ $uid }} { margin: 0 0 6px 0; }
    .lp-signature-image-{{ $uid }} { display: block; width: 110px; height: auto; margin: 0 0 4px 0; }
    .lp-signature-space-{{ $uid }} {
        display: flex;
        align-items: center;
        width: 110px;
        height: 48px;
        color: #999;
        font-size: 9px;
        font-style: italic;
    }
    .lp-signature-name-{{ $uid }} { font-weight: bold; }
    .lp-writer-position-{{ $uid }} { color: #444; }

    .lp-pager-{{ $uid }} {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        margin-top: 1rem;
    }

    .lp-note-{{ $uid }} {
        margin-top: 1rem;
        font-size: 0.875rem;
        color: #6c757d;
        text-align: center;
    }

    @media (max-width: 900px) {
        .lp-page-{{ $uid }} {
            width: min(100%, {{ $scaledPageWidth }}px);
        }
    }
</style>

<div class="lp-shell-{{ $uid }}">
    <div class="lp-pages-{{ $uid }}" id="{{ $uid }}-pages">
        <div class="lp-page-wrap-{{ $uid }} lp-active-{{ $uid }}">
            @if($interactive)
                <div class="lp-page-label-{{ $uid }}">Page 1</div>
            @endif

            <div class="lp-page-{{ $uid }}">
                <div class="lp-page-inner-{{ $uid }}">
                    @if($letterheadUrl)
                        <div class="lp-letterhead-{{ $uid }}" style="background-image: url('{{ $letterheadUrl }}');"></div>
                    @endif

                    <div class="lp-guide-{{ $uid }}"></div>

                    <div class="lp-content-{{ $uid }}">
                        <div class="lp-inner-{{ $uid }}" id="{{ $uid }}-source">
                            <p class="lp-date-{{ $uid }}">{{ $displayDate }}</p>

                            {{-- Grouped in one wrapper so the receiver information always moves
                                 to a new page as a single unbreakable unit, never split between
                                 e.g. name and company. --}}
                            <div id="{{ $uid }}-recipient">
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
                            </div>

                            @if(!empty($draft['salutation']))
                                <p>{{ $draft['salutation'] }}</p>
                            @endif

                            @if(!empty($draft['subject']))
                                <p class="lp-subject-{{ $uid }}">{{ $draft['subject'] }}</p>
                            @endif

                            {{-- Only content inside this wrapper is split line-by-line across
                                 pages (see paginateBlocks/placeTokenStream) — everything outside
                                 it (date, recipient, salutation, subject, signature) is treated
                                 as a single unbreakable block. --}}
                            <div id="{{ $uid }}-body">{!! $draft['body_html'] ?? '' !!}</div>

                            <div class="lp-signature-block-{{ $uid }}">
                                @if(!empty($draft['sign_off']))
                                    <p class="lp-sign-off-{{ $uid }}">{{ $draft['sign_off'] }}</p>
                                @endif

                                @if($signatureUrl)
                                    <img class="lp-signature-image-{{ $uid }}" src="{{ $signatureUrl }}" alt="Signature">
                                @else
                                    <div class="lp-signature-space-{{ $uid }}"></div>
                                @endif

                                @if(!empty($draft['writer_name']))
                                    <div class="lp-signature-name-{{ $uid }}">{{ $draft['writer_name'] }}</div>
                                @endif

                                @if(!empty($draft['writer_position']))
                                    <div class="lp-writer-position-{{ $uid }}">{{ $draft['writer_position'] }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($interactive)
        <div class="lp-pager-{{ $uid }}">
            <button type="button" class="btn btn-sm btn-outline-secondary" id="{{ $uid }}-prev">&larr; Prev</button>
            <span id="{{ $uid }}-indicator" class="small text-muted">Page 1 of 1</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="{{ $uid }}-next">Next &rarr;</button>
        </div>

        <p class="lp-note-{{ $uid }} mb-0">
            The first page uses the letterhead. Continuation pages follow the same continuation header format as the PDF output.
        </p>
    @endif
</div>

<script>
(function () {
    // Pagination always runs, even for the non-interactive thumbnail — otherwise the
    // thumbnail shows the entire, un-split letter crammed onto one page while the
    // interactive view correctly splits it (e.g. pushing the signature block to a
    // later page), so the two would never actually match. prev/next/indicator are
    // only present in interactive mode, hence the null-checks below.
    //
    // All measurement happens at the canonical (unscaled) A4 pixel size — the CSS
    // transform that shrinks .lp-page-inner-{uid} for smaller preview scales doesn't
    // affect offsetHeight, so pagination math is identical regardless of scale.
    const uid = '{{ $uid }}';
    const pagesContainer = document.getElementById(uid + '-pages');
    const firstPageWrap = pagesContainer.querySelector('.lp-page-wrap-' + uid);
    const firstPage = firstPageWrap.querySelector('.lp-page-' + uid);
    const firstContent = document.getElementById(uid + '-source');
    const prevBtn = document.getElementById(uid + '-prev');
    const nextBtn = document.getElementById(uid + '-next');
    const indicator = document.getElementById(uid + '-indicator');

    const firstPageHeight = {{ (int) round($contentHeightCanonical) }};
    const continuationHeight = {{ (int) round($continuationContentHeight) }};
    const firstPageWidth = {{ (int) round($contentWidthCanonical) }};
    const continuationWidth = {{ (int) round($continuationContentWidth) }};
    const recipientName = @json($draft['recipient_name'] ?? '');
    const displayDate = @json($displayDate);

    if (!pagesContainer || !firstPage || !firstContent) {
        return;
    }

    let pageWraps = [];
    let currentIndex = 0;

    function showPage(index) {
        pageWraps.forEach(function (el, i) {
            el.classList.toggle('lp-active-' + uid, i === index);
        });
        currentIndex = index;
        if (indicator) indicator.textContent = 'Page ' + (index + 1) + ' of ' + pageWraps.length;
        if (prevBtn) prevBtn.disabled = index === 0;
        if (nextBtn) nextBtn.disabled = index === pageWraps.length - 1;
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            if (currentIndex > 0) showPage(currentIndex - 1);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            if (currentIndex < pageWraps.length - 1) showPage(currentIndex + 1);
        });
    }

    function buildContinuationPage(pageNumber, totalPages, html) {
        const wrapper = document.createElement('div');
        wrapper.className = 'lp-page-wrap-' + uid + ' lp-continuation-' + uid;

        const label = document.createElement('div');
        label.className = 'lp-page-label-' + uid;
        label.textContent = 'Page ' + pageNumber + ' of ' + totalPages;

        const page = document.createElement('div');
        page.className = 'lp-page-' + uid;

        const inner = document.createElement('div');
        inner.className = 'lp-page-inner-' + uid;

        const header = document.createElement('div');
        header.className = 'lp-continuation-header-' + uid;
        header.innerHTML =
            '<div class="lp-continuation-inner-' + uid + '">' +
                '<div class="lp-continuation-left-' + uid + '">' + (recipientName || '') + '</div>' +
                '<div class="lp-continuation-center-' + uid + '">Page ' + pageNumber + '</div>' +
                '<div class="lp-continuation-right-' + uid + '">' + displayDate + '</div>' +
            '</div>' +
            '<div class="lp-continuation-rule-' + uid + '"></div>';

        const guide = document.createElement('div');
        guide.className = 'lp-guide-' + uid;

        const content = document.createElement('div');
        content.className = 'lp-content-' + uid;

        const contentInner = document.createElement('div');
        contentInner.className = 'lp-inner-' + uid;
        contentInner.innerHTML = html;

        content.appendChild(contentInner);
        inner.appendChild(header);
        inner.appendChild(guide);
        inner.appendChild(content);
        page.appendChild(inner);
        wrapper.appendChild(label);
        wrapper.appendChild(page);

        return wrapper;
    }

    function makeMeasure(width) {
        const measure = document.createElement('div');
        measure.className = 'lp-inner-' + uid;
        measure.style.position = 'absolute';
        measure.style.visibility = 'hidden';
        measure.style.left = '-99999px';
        measure.style.top = '0';
        measure.style.width = width + 'px';
        measure.style.pointerEvents = 'none';
        document.body.appendChild(measure);
        return measure;
    }

    function escapeHtml(str) {
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function escapeAttr(str) {
        return escapeHtml(str).replace(/"/g, '&quot;');
    }

    // Flattens a node's inline content (text + <strong>/<em>/<u>/<a>/<br>) into
    // one or more word-token groups — the same technique LetterPdfPaginator
    // (PHP) uses for the PDF, measured against real browser layout here
    // instead of font-metric arithmetic. Normally returns exactly one group; a
    // run of 2+ consecutive <br> splits off a new group (a deliberate
    // blank-line paragraph break, becoming its own block with its own
    // spacing), while a single isolated <br> — the signature of a
    // hard-wrapped source line — is dropped entirely so the actual page width
    // decides where lines wrap, not wherever the source text happened to.
    function tokenizeInlineGroups(node, ctx) {
        const groups = [[]];
        const children = Array.from(node.childNodes);
        let i = 0;

        while (i < children.length) {
            const child = children[i];

            if (child.nodeType === Node.ELEMENT_NODE && child.tagName.toLowerCase() === 'br') {
                let j = i;
                let brCount = 0;
                while (j < children.length) {
                    const sibling = children[j];
                    if (sibling.nodeType === Node.ELEMENT_NODE && sibling.tagName.toLowerCase() === 'br') {
                        brCount++;
                        j++;
                        continue;
                    }
                    if (sibling.nodeType === Node.TEXT_NODE && sibling.textContent.trim() === '') {
                        j++;
                        continue;
                    }
                    break;
                }

                if (brCount >= 2) {
                    groups.push([]);
                }

                i = j;
                continue;
            }

            if (child.nodeType === Node.TEXT_NODE) {
                const words = child.textContent.split(/\s+/).filter(function (w) { return w.length > 0; });
                words.forEach(function (word) {
                    groups[groups.length - 1].push({ text: word, bold: ctx.bold, italic: ctx.italic, underline: ctx.underline, href: ctx.href, brk: false });
                });
                i++;
                continue;
            }

            if (child.nodeType === Node.ELEMENT_NODE) {
                const tag = child.tagName.toLowerCase();
                const childCtx = Object.assign({}, ctx);
                if (tag === 'strong' || tag === 'b') childCtx.bold = true;
                else if (tag === 'em' || tag === 'i') childCtx.italic = true;
                else if (tag === 'u') childCtx.underline = true;
                else if (tag === 'a') childCtx.href = child.getAttribute('href') || null;

                const subGroups = tokenizeInlineGroups(child, childCtx);
                groups[groups.length - 1] = groups[groups.length - 1].concat(subGroups[0]);
                for (let k = 1; k < subGroups.length; k++) {
                    groups.push(subGroups[k]);
                }
            }

            i++;
        }

        return groups;
    }

    function runKeyFor(token) {
        return (token.bold ? '1' : '0') + (token.italic ? '1' : '0') + (token.underline ? '1' : '0') + (token.href || '');
    }

    // Consecutive words sharing the same formatting are wrapped in ONE tag
    // (e.g. <strong>word1 word2 word3</strong>), not one tag per word —
    // wrapping each word individually breaks the text into separate inline
    // elements at every boundary, which measurably narrows how it actually
    // renders versus a contiguous run (confirmed empirically: ~4-5pt narrower
    // per dozen words in bold), while LetterPdfPaginator (PHP) sizes lines
    // assuming a contiguous run. Grouping keeps preview and PDF consistent.
    function wrapRun(tokens) {
        let html = tokens.map(function (t) { return escapeHtml(t.text); }).join(' ');
        const first = tokens[0];
        if (first.href) html = '<a href="' + escapeAttr(first.href) + '">' + html + '</a>';
        if (first.underline) html = '<u>' + html + '</u>';
        if (first.italic) html = '<em>' + html + '</em>';
        if (first.bold) html = '<strong>' + html + '</strong>';
        return html;
    }

    function tokensToHtml(tokens) {
        let html = '';
        let needsSpace = false;
        let runTokens = [];
        let runKey = null;

        function flushRun() {
            if (runTokens.length === 0) return;
            if (needsSpace) html += ' ';
            html += wrapRun(runTokens);
            needsSpace = true;
            runTokens = [];
        }

        tokens.forEach(function (token) {
            if (token.brk) {
                flushRun();
                html += '<br>';
                needsSpace = false;
                runKey = null;
                return;
            }
            const key = runKeyFor(token);
            if (runKey !== null && key !== runKey) {
                flushRun();
            }
            runKey = key;
            runTokens.push(token);
        });
        flushRun();
        return html;
    }

    function wrapTag(tag, align, innerHtml, dropMarginBottom) {
        const styles = [];
        if (align) styles.push('text-align: ' + align);
        // Dropped only on the page-N portion of a paragraph that continues onto
        // page N+1 — it's not the end of the paragraph yet, so its own spacing
        // shouldn't count against this page's fill, and nothing renders after it
        // on this page anyway.
        if (dropMarginBottom) styles.push('margin-bottom: 0');
        const styleAttr = styles.length ? ' style="' + styles.join('; ') + '"' : '';
        return '<' + tag + styleAttr + '>' + innerHtml + '</' + tag + '>';
    }

    function paginateBlocks(html) {
        const temp = document.createElement('div');
        temp.innerHTML = html;

        const topNodes = Array.from(temp.childNodes).filter(function (node) {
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

        function fitsWithin(candidateHtml) {
            measure.innerHTML = candidateHtml;
            return measure.offsetHeight <= currentLimit;
        }

        function newPage() {
            pages.push(currentHtml);
            currentHtml = '';
            currentLimit = continuationHeight;
            currentWidth = continuationWidth;
            document.body.removeChild(measure);
            measure = makeMeasure(currentWidth);
        }

        // Receiver info, salutation, letter title, signature, lists and rules are
        // never split — if the whole block doesn't fit in what's left on the
        // current page, it moves to the next page in full.
        function placeAtomicBlock(blockHtml) {
            if (currentHtml !== '' && !fitsWithin(currentHtml + blockHtml)) {
                newPage();
            }
            currentHtml += blockHtml;
        }

        // Letter-body paragraphs/headings flow line by line: as many whole words
        // as fit in the remaining space are placed, and the rest continues at the
        // top of the next page's content area as a plain continuation of the same
        // tag — no re-applied margin, no indent, no marker — repeated for as many
        // pages as it takes.
        function placeTokenStream(tag, align, tokens) {
            let remaining = tokens;

            while (remaining.length > 0) {
                let lo = 0;
                const hi = remaining.length;

                if (fitsWithin(currentHtml + wrapTag(tag, align, tokensToHtml(remaining), false))) {
                    lo = hi;
                } else {
                    let searchLo = 0;
                    let searchHi = hi;
                    while (searchLo < searchHi) {
                        const mid = Math.ceil((searchLo + searchHi) / 2);
                        const candidate = wrapTag(tag, align, tokensToHtml(remaining.slice(0, mid)), true);
                        if (fitsWithin(currentHtml + candidate)) {
                            searchLo = mid;
                        } else {
                            searchHi = mid - 1;
                        }
                    }
                    lo = searchLo;
                }

                if (lo === 0) {
                    if (currentHtml === '') {
                        // Not even one word fits on a full, empty page — force it
                        // through so we always make forward progress.
                        lo = 1;
                    } else {
                        newPage();
                        continue;
                    }
                }

                const placed = remaining.slice(0, lo);
                remaining = remaining.slice(lo);
                const isComplete = remaining.length === 0;
                currentHtml += wrapTag(tag, align, tokensToHtml(placed), !isComplete);

                if (!isComplete) {
                    newPage();
                }
            }
        }

        function placeSplittableNode(node) {
            if (node.nodeType === Node.TEXT_NODE) {
                if (node.textContent.trim().length === 0) return;
                const groups = tokenizeInlineGroups({ childNodes: [node] }, { bold: false, italic: false, underline: false, href: null });
                groups.forEach(function (tokens) { placeTokenStream('p', null, tokens); });
                return;
            }

            if (node.nodeType !== Node.ELEMENT_NODE) return;

            const tag = node.tagName.toLowerCase();

            // Lists and rules are kept as single unbreakable blocks — the four
            // required scenarios are all plain-paragraph content, so list-item-level
            // splitting is intentionally out of scope here.
            if (tag === 'ul' || tag === 'ol' || tag === 'hr') {
                placeAtomicBlock(node.outerHTML);
                return;
            }

            const align = node.style && node.style.textAlign ? node.style.textAlign : null;
            const groups = tokenizeInlineGroups(node, { bold: false, italic: false, underline: false, href: null });
            groups.forEach(function (tokens) { placeTokenStream(tag, align, tokens); });
        }

        topNodes.forEach(function (node) {
            // Only the letter body flows line by line; everything else (date,
            // receiver info, salutation, subject, signature) stays atomic.
            if (node.id === uid + '-body') {
                Array.from(node.childNodes).forEach(placeSplittableNode);
                return;
            }

            const blockHtml = node.outerHTML ?? node.textContent;
            placeAtomicBlock(blockHtml);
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
            pageWraps = [firstPageWrap];
            showPage(0);
            return;
        }

        const pages = paginateBlocks(html);
        const totalPages = Math.max(pages.length, 1);

        firstContent.innerHTML = pages[0] ?? '';

        for (let i = 1; i < pages.length; i++) {
            pagesContainer.appendChild(buildContinuationPage(i + 1, totalPages, pages[i]));
        }

        pageWraps = Array.from(pagesContainer.querySelectorAll('.lp-page-wrap-' + uid));
        showPage(0);
    }

    function runPagination() {
        if (firstPageWrap.offsetParent !== null) {
            paginatePreview();
        } else {
            const modalAncestor = pagesContainer.closest('.modal');
            if (modalAncestor) {
                modalAncestor.addEventListener('shown.bs.modal', function onShown() {
                    paginatePreview();
                    modalAncestor.removeEventListener('shown.bs.modal', onShown);
                });
            } else {
                paginatePreview();
            }
        }
    }

    // Measuring before the embedded DejaVu Sans Letter face has actually
    // loaded would silently measure against the browser's fallback font
    // instead — same width mismatch @font-face was added to prevent, just
    // moved to a race condition. @font-face loads are normally lazy (only
    // triggered once the browser paints text with that family), so force all
    // four weight/style combinations to load explicitly and wait on that
    // rather than the paint-triggered document.fonts.ready.
    if (document.fonts && document.fonts.load) {
        Promise.all([
            document.fonts.load("12px 'DejaVu Sans Letter'"),
            document.fonts.load("bold 12px 'DejaVu Sans Letter'"),
            document.fonts.load("italic 12px 'DejaVu Sans Letter'"),
            document.fonts.load("italic bold 12px 'DejaVu Sans Letter'"),
        ]).then(runPagination, runPagination);
    } else {
        runPagination();
    }
})();
</script>
