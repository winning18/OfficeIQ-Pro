<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use Dompdf\Dompdf;
use Dompdf\FontMetrics;

/**
 * Splits a letter's body HTML into page-sized HTML fragments by measuring real
 * text width/height with DomPDF's own font metrics, instead of letting DomPDF's
 * native page-break search decide (it prefers breaking between paragraphs even
 * when that wastes most of a page — see letters/pdf.blade.php history). Forcing
 * explicit <br> at each computed line break means the rendered line count can
 * never disagree with what was measured here.
 */
class LetterPdfPaginator
{
    protected FontMetrics $fontMetrics;
    protected string $fontFamily = 'DejaVu Sans';
    protected string $normalFont;
    protected float $fontSize = 12.0;
    protected float $lineHeight;
    protected float $blockMarginBottom = 8.0;
    protected float $listIndent = 18.0;
    protected float $hrHeight = 17.0;

    protected array $headingSizes = [
        1 => 18.0,
        2 => 15.0,
        3 => 13.0,
    ];

    public function __construct()
    {
        $dompdf = new Dompdf();
        $this->fontMetrics = $dompdf->getFontMetrics();
        $this->normalFont = $this->fontMetrics->getFont($this->fontFamily, 'normal');
        $this->lineHeight = $this->lineHeightFor($this->fontSize);
    }

    /**
     * DomPDF computes a line box's height from the font's own natural metrics
     * (ascent/descent), not from font-size directly — for DejaVu Sans that
     * natural height is well above 1x font-size, so `font-size * line-height`
     * understates the real rendered line pitch substantially. Always derive it
     * from getFontHeight() to match what DomPDF actually renders.
     */
    public function lineHeightFor(float $fontSize, float $cssLineHeight = 1.15): float
    {
        return round($this->fontMetrics->getFontHeight($this->normalFont, $fontSize) * $cssLineHeight, 3);
    }

    /**
     * Measures how many lines a plain (non-HTML) string wraps to at the given
     * width/size, using the same word-wrap logic as the body paginator. Used by
     * callers to account for header content (date, recipient, subject, etc.)
     * that shares the same calibrated box as the paginated body on page 1.
     */
    public function countLines(string $text, float $width, ?float $fontSize = null): int
    {
        $text = trim($text);
        if ($text === '') {
            return 1;
        }

        $fontSize ??= $this->fontSize;
        $font = $this->fontMetrics->getFont($this->fontFamily, 'normal');
        $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);

        $lines = 1;
        $currentWidth = 0.0;
        foreach ($words as $word) {
            $wordWidth = $this->fontMetrics->getTextWidth($word, $font, $fontSize);
            $spaceWidth = $currentWidth > 0 ? $this->fontMetrics->getTextWidth(' ', $font, $fontSize) : 0.0;
            if ($currentWidth > 0 && ($currentWidth + $spaceWidth + $wordWidth) > $width) {
                $lines++;
                $currentWidth = 0.0;
                $spaceWidth = 0.0;
            }
            $currentWidth += $spaceWidth + $wordWidth;
        }

        return $lines;
    }

    /**
     * @return string[] one HTML fragment per page (no @page/@page:first markup —
     *                   the caller's template still owns page sizing/margins)
     */
    public function paginate(
        string $bodyHtml,
        float $firstWidth,
        float $firstHeight,
        float $continuationWidth,
        float $continuationHeight,
        string $signatureHtml,
        float $signatureHeight
    ): array {
        // Available height for pages 2+ is entirely computed (not user-calibrated
        // like page 1's box), so fewer than 2 lines fitting there is always a
        // real layout bug — e.g. the running header band not being subtracted —
        // never a legitimate amount of remaining content. Fail loudly rather
        // than silently emitting a near-empty page.
        if ($continuationHeight < 2 * $this->lineHeight) {
            throw new \RuntimeException(sprintf(
                'Continuation page usable height (%.2fpt) is less than 2 body lines (%.2fpt) — '
                . 'check that the running header band height is being subtracted from the page height.',
                $continuationHeight,
                2 * $this->lineHeight
            ));
        }

        $blocks = $this->parseBlocks($bodyHtml);

        $pages = [];
        $currentHtml = '';
        $width = $firstWidth;
        $remaining = $firstHeight;
        $openListType = null;
        $openListStart = null;

        $closeList = function () use (&$currentHtml, &$openListType) {
            if ($openListType !== null) {
                $currentHtml .= "</{$openListType}>";
                $openListType = null;
            }
        };

        $startNewPage = function () use (&$pages, &$currentHtml, &$width, &$continuationWidth, &$continuationHeight, &$remaining, $closeList) {
            $closeList();
            $pages[] = $currentHtml;
            $currentHtml = '';
            $width = $continuationWidth;
            $remaining = $continuationHeight;
        };

        foreach ($blocks as $block) {
            while (true) {
                $itemWidth = $block['kind'] === 'li' ? $width - $this->listIndent : $width;
                [$placedHtml, $usedHeight, $remainder] = $this->fitBlock($block, $itemWidth, $remaining);

                if ($placedHtml !== '') {
                    if ($block['kind'] === 'li') {
                        if ($openListType !== $block['listType']) {
                            $closeList();
                            $openListType = $block['listType'];
                            $openListStart = $block['listIndex'];
                            $startAttr = $openListType === 'ol' ? ' start="' . $openListStart . '"' : '';
                            $currentHtml .= "<{$openListType}{$startAttr}>";
                        }
                    } else {
                        $closeList();
                    }

                    $currentHtml .= $placedHtml;
                    $remaining -= $usedHeight;
                }

                if ($remainder === null) {
                    break;
                }

                $startNewPage();
                $block = $remainder;
            }
        }

        $closeList();

        if ($signatureHtml !== '') {
            if ($signatureHeight > $remaining && $currentHtml !== '') {
                $startNewPage();
            }
            $currentHtml .= $signatureHtml;
        }

        $pages[] = $currentHtml;

        return $pages;
    }

    /**
     * @return array{0: string, 1: float, 2: ?array} [htmlPlacedOnThisPage, heightUsed, remainderBlockOrNull]
     */
    protected function fitBlock(array $block, float $width, float $remaining): array
    {
        if ($block['kind'] === 'hr') {
            if ($remaining >= $this->hrHeight) {
                return ['<hr>', $this->hrHeight, null];
            }

            return ['', 0.0, $remaining <= 0 ? $block : null];
        }

        $fontSize = $block['fontSize'];
        $lineHeight = $block['lineHeight'];

        if ($remaining < $lineHeight) {
            return ['', 0.0, $block];
        }

        $lines = $this->wrapTokens($block['tokens'], $width, $fontSize);
        $totalLines = count($lines);
        $linesFit = min($totalLines, (int) floor($remaining / $lineHeight));

        if ($linesFit <= 0) {
            return ['', 0.0, $block];
        }

        $placedLines = array_slice($lines, 0, $linesFit);
        $remainingLines = array_slice($lines, $linesFit);

        $lineHtmlParts = array_map(fn (array $line) => $this->renderLineHtml($line), $placedLines);
        $innerHtml = implode('<br>', $lineHtmlParts);

        $isComplete = empty($remainingLines);
        $height = $linesFit * $lineHeight + ($isComplete ? $this->blockMarginBottom : 0);

        $html = $this->wrapBlockHtml($block, $innerHtml, $isComplete);

        if ($isComplete) {
            return [$html, $height, null];
        }

        $remainderBlock = $block;
        $remainderBlock['tokens'] = $this->flattenLines($remainingLines);

        return [$html, $height, $remainderBlock];
    }

    protected function wrapBlockHtml(array $block, string $innerHtml, bool $isComplete): string
    {
        $styleParts = [];
        if (!empty($block['align'])) {
            $styleParts[] = 'text-align: ' . $block['align'];
        }
        if (!$isComplete) {
            $styleParts[] = 'margin-bottom: 0';
        }
        $style = $styleParts ? ' style="' . implode('; ', $styleParts) . '"' : '';

        $tag = match ($block['kind']) {
            'li' => 'li',
            'h1', 'h2', 'h3' => $block['kind'],
            default => 'p',
        };

        return "<{$tag}{$style}>{$innerHtml}</{$tag}>";
    }

    /**
     * @param array<int, array{text:string,bold:bool,italic:bool,underline:bool,href:?string,break:bool}> $tokens
     * @return array<int, array<int, array>> lines, each an array of tokens
     */
    protected function wrapTokens(array $tokens, float $width, float $fontSize): array
    {
        if (empty($tokens)) {
            return [[]];
        }

        $lines = [];
        $current = [];
        $currentWidth = 0.0;

        foreach ($tokens as $token) {
            if (!empty($token['break'])) {
                $lines[] = $current;
                $current = [];
                $currentWidth = 0.0;
                continue;
            }

            $font = $this->fontForToken($token);
            $wordWidth = $this->fontMetrics->getTextWidth($token['text'], $font, $fontSize);
            // Only the space BEFORE a word counts, and only once it's not the
            // first word on the line — measuring "$word . ' '" for every word
            // (including a line's last) counted a trailing space no rendered
            // line actually has, over-widening every line by one space's worth
            // and forcing an extra, unnecessary wrap once enough lines
            // accumulate the difference (a few points each) into a full line.
            $spaceWidth = empty($current) ? 0.0 : $this->fontMetrics->getTextWidth(' ', $font, $fontSize);

            if (!empty($current) && ($currentWidth + $spaceWidth + $wordWidth) > $width) {
                $lines[] = $current;
                $current = [];
                $currentWidth = 0.0;
                $spaceWidth = 0.0;
            }

            $current[] = $token;
            $currentWidth += $spaceWidth + $wordWidth;
        }

        $lines[] = $current;

        return $lines;
    }

    protected function flattenLines(array $lines): array
    {
        $tokens = [];
        foreach ($lines as $i => $line) {
            if ($i > 0) {
                $tokens[] = ['break' => true];
            }
            foreach ($line as $token) {
                $tokens[] = $token;
            }
        }

        return $tokens;
    }

    protected function fontForToken(array $token): string
    {
        $subtype = 'normal';
        if (!empty($token['bold']) && !empty($token['italic'])) {
            $subtype = 'bold_italic';
        } elseif (!empty($token['bold'])) {
            $subtype = 'bold';
        } elseif (!empty($token['italic'])) {
            $subtype = 'italic';
        }

        return $this->fontMetrics->getFont($this->fontFamily, $subtype);
    }

    protected function renderLineHtml(array $line): string
    {
        // Consecutive words sharing the same formatting are wrapped in ONE tag
        // (e.g. <strong>word1 word2 word3</strong>), not one tag per word —
        // wrapping each word individually breaks the text into separate
        // inline elements at every boundary, which measurably narrows how it
        // actually renders versus a contiguous run (confirmed empirically:
        // ~4-5pt narrower per dozen words in bold), while wrapTokens() sizes
        // lines assuming a contiguous run. Grouping keeps the two consistent.
        $parts = [];
        $runTokens = [];
        $runKey = null;

        $flushRun = function () use (&$parts, &$runTokens) {
            if (empty($runTokens)) {
                return;
            }
            $text = implode(' ', array_map(fn ($t) => e($t['text']), $runTokens));
            $first = $runTokens[0];
            if (!empty($first['href'])) {
                $text = '<a href="' . e($first['href']) . '">' . $text . '</a>';
            }
            if (!empty($first['underline'])) {
                $text = '<u>' . $text . '</u>';
            }
            if (!empty($first['italic'])) {
                $text = '<em>' . $text . '</em>';
            }
            if (!empty($first['bold'])) {
                $text = '<strong>' . $text . '</strong>';
            }
            $parts[] = $text;
            $runTokens = [];
        };

        foreach ($line as $token) {
            if (empty($token['text'])) {
                continue;
            }

            $key = ($token['bold'] ? 1 : 0) . ($token['italic'] ? 1 : 0) . ($token['underline'] ? 1 : 0) . ($token['href'] ?? '');
            if ($runKey !== null && $key !== $runKey) {
                $flushRun();
            }
            $runKey = $key;
            $runTokens[] = $token;
        }
        $flushRun();

        return implode(' ', $parts);
    }

    /**
     * @return array<int, array>
     */
    protected function parseBlocks(string $bodyHtml): array
    {
        $bodyHtml = trim($bodyHtml);
        if ($bodyHtml === '') {
            return [];
        }

        $dom = new DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8"?><div id="letter-pdf-root">' . $bodyHtml . '</div>',
            LIBXML_NOWARNING | LIBXML_NOERROR
        );
        libxml_clear_errors();

        $root = $dom->getElementById('letter-pdf-root');
        if (!$root) {
            return [];
        }

        $blocks = [];

        foreach ($root->childNodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if ($tag === 'hr') {
                $blocks[] = ['kind' => 'hr'];
                continue;
            }

            if ($tag === 'ul' || $tag === 'ol') {
                $index = 1;
                foreach ($node->childNodes as $li) {
                    if (!$li instanceof DOMElement || strtolower($li->tagName) !== 'li') {
                        continue;
                    }

                    // A hard double-<br> inside a single list item is rare and
                    // out of scope (list splitting isn't supported at all — see
                    // placeAtomicBlock) — flatten back to one token stream.
                    $groups = $this->collectTokenGroups($li, ['bold' => false, 'italic' => false, 'underline' => false, 'href' => null]);
                    $blocks[] = [
                        'kind' => 'li',
                        'listType' => $tag,
                        'listIndex' => $index,
                        'align' => null,
                        'fontSize' => $this->fontSize,
                        'lineHeight' => $this->lineHeight,
                        'tokens' => array_merge(...$groups),
                    ];
                    $index++;
                }
                continue;
            }

            if (in_array($tag, ['h1', 'h2', 'h3'], true)) {
                $level = (int) substr($tag, 1);
                $size = $this->headingSizes[$level] ?? $this->fontSize;
                $align = $this->extractAlign($node);

                foreach ($this->collectTokenGroups($node, ['bold' => true, 'italic' => false, 'underline' => false, 'href' => null]) as $tokens) {
                    $blocks[] = [
                        'kind' => $tag,
                        'align' => $align,
                        'fontSize' => $size,
                        'lineHeight' => $this->lineHeightFor($size, 1.3),
                        'tokens' => $tokens,
                    ];
                }
                continue;
            }

            // Paragraphs and any other block-level element are treated as body
            // text. A run of 2+ consecutive <br> is a deliberate blank-line
            // paragraph break and becomes a separate block (its own margin
            // spacing); a single <br> is a hard-wrap artifact from pasted
            // plain text and is dropped entirely rather than forced as a line
            // break, so the real page width determines wrapping, not wherever
            // the source document happened to wrap at ~85 characters.
            $align = $this->extractAlign($node);
            foreach ($this->collectTokenGroups($node, ['bold' => false, 'italic' => false, 'underline' => false, 'href' => null]) as $tokens) {
                $blocks[] = [
                    'kind' => 'p',
                    'align' => $align,
                    'fontSize' => $this->fontSize,
                    'lineHeight' => $this->lineHeight,
                    'tokens' => $tokens,
                ];
            }
        }

        return $blocks;
    }

    protected function extractAlign(DOMElement $node): ?string
    {
        $style = $node->getAttribute('style');
        if ($style && preg_match('/text-align:\s*(left|center|right|justify)/i', $style, $m)) {
            $align = strtolower($m[1]);
            return $align === 'left' ? null : $align;
        }

        return null;
    }

    /**
     * Flattens a node's inline content into one or more word-token groups.
     * Normally returns exactly one group; a run of 2+ consecutive <br> splits
     * off a new group (a deliberate blank-line paragraph break, preserved as
     * its own block by the caller), while a single, isolated <br> — the
     * signature of a hard-wrapped source line — is dropped entirely rather
     * than kept as a forced line break, so the actual page width decides
     * where lines wrap instead of wherever the source text happened to.
     *
     * @return array<int, array<int, array{text:string,bold:bool,italic:bool,underline:bool,href:?string,break:bool}>>
     */
    protected function collectTokenGroups(DOMNode $node, array $ctx): array
    {
        $groups = [[]];
        $children = iterator_to_array($node->childNodes);
        $count = count($children);
        $i = 0;

        while ($i < $count) {
            $child = $children[$i];

            if ($child instanceof DOMElement && strtolower($child->tagName) === 'br') {
                $j = $i;
                $brCount = 0;
                while ($j < $count) {
                    $sibling = $children[$j];
                    if ($sibling instanceof DOMElement && strtolower($sibling->tagName) === 'br') {
                        $brCount++;
                        $j++;
                        continue;
                    }
                    if ($sibling instanceof DOMText && trim($sibling->nodeValue) === '') {
                        $j++;
                        continue;
                    }
                    break;
                }

                if ($brCount >= 2) {
                    $groups[] = [];
                }

                $i = $j;
                continue;
            }

            if ($child instanceof DOMText) {
                $words = preg_split('/\s+/u', trim($child->nodeValue), -1, PREG_SPLIT_NO_EMPTY);
                foreach ($words as $word) {
                    $groups[count($groups) - 1][] = [
                        'text' => $word,
                        'bold' => $ctx['bold'],
                        'italic' => $ctx['italic'],
                        'underline' => $ctx['underline'],
                        'href' => $ctx['href'],
                        'break' => false,
                    ];
                }
                $i++;
                continue;
            }

            if ($child instanceof DOMElement) {
                $childTag = strtolower($child->tagName);
                $childCtx = $ctx;
                if (in_array($childTag, ['strong', 'b'], true)) {
                    $childCtx['bold'] = true;
                } elseif (in_array($childTag, ['em', 'i'], true)) {
                    $childCtx['italic'] = true;
                } elseif ($childTag === 'u') {
                    $childCtx['underline'] = true;
                } elseif ($childTag === 'a') {
                    $childCtx['href'] = $child->getAttribute('href') ?: null;
                }

                $subGroups = $this->collectTokenGroups($child, $childCtx);
                $groups[count($groups) - 1] = array_merge($groups[count($groups) - 1], $subGroups[0]);
                for ($k = 1; $k < count($subGroups); $k++) {
                    $groups[] = $subGroups[$k];
                }
            }

            $i++;
        }

        return $groups;
    }
}
