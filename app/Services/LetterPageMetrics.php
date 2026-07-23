<?php

namespace App\Services;

use App\Models\Asset;

/**
 * Single source of truth for a letter's page geometry, shared by the PDF
 * (LetterController/GuestLetterWizardController -> letters/pdf.blade.php,
 * guest-letter/pdf.blade.php) and the on-screen preview (partials.letter-preview)
 * so both engines paginate against literally the same numbers instead of two
 * independently hand-tuned copies drifting apart.
 */
class LetterPageMetrics
{
    public const PAGE_WIDTH = 595;
    public const PAGE_HEIGHT = 842;

    /**
     * Vertical space the running header ("Name / Page N / Date" + rule)
     * actually occupies on continuation pages, measured from the page's top
     * edge down to the rule beneath it. Must stay in sync with the textY/lineY
     * values the PDF's page_script and the preview's continuation-header CSS
     * both use to draw that header.
     */
    public const HEADER_BAND_HEIGHT = 44.0;

    /** Buffer between the header rule and where the content column begins. */
    public const HEADER_CONTENT_GAP = 6.0;

    public const CONTINUATION_BOTTOM = 40.0;

    public static function compute(?Asset $letterhead): array
    {
        $pageWidth = self::PAGE_WIDTH;
        $pageHeight = self::PAGE_HEIGHT;

        $originalWidth = $letterhead?->original_width ?: $pageWidth;
        $originalHeight = $letterhead?->original_height ?: $pageHeight;
        $contentX = $letterhead?->content_x ?? 60;
        $contentY = $letterhead?->content_y ?? 100;
        $contentWidth = $letterhead?->content_width ?? ($originalWidth - 120);
        $contentHeight = $letterhead?->content_height ?? ($originalHeight - 200);

        $scaleX = $pageWidth / $originalWidth;
        $scaleY = $pageHeight / $originalHeight;

        // The calibrated content box becomes the first page's own margins, so the
        // letter's text is confined to exactly that box — nothing can render
        // outside it. The letterhead image still full-bleeds via a negative offset
        // on .letterhead-bg/.lp-letterhead-{uid} despite the page having margins.
        $marginTop = round($contentY * $scaleY, 2);
        $marginLeft = round($contentX * $scaleX, 2);
        $marginRight = max(round($pageWidth - ($contentX + $contentWidth) * $scaleX, 2), 20);
        $marginBottom = max(round($pageHeight - ($contentY + $contentHeight) * $scaleY, 2), 20);

        $headerBandHeight = self::HEADER_BAND_HEIGHT;
        $continuationTop = $headerBandHeight + self::HEADER_CONTENT_GAP;

        // DomPDF's actual rendered line pitch for an unset-in-length line-height
        // (e.g. CSS `line-height: 1.15`) comes from the font's own natural
        // ascent/descent metrics times that number — not "font-size × number"
        // the way the CSS spec (and every real browser) defines it. Same
        // declaration, two different results, compounding over every line of
        // the document. Rather than let each engine interpret the unitless
        // value its own way, compute the exact pitch DomPDF will use and hand
        // it to both templates as an explicit length, so there's nothing left
        // for either engine to interpret differently.
        $paginator = new LetterPdfPaginator();
        $lineHeights = [
            'body' => $paginator->lineHeightFor(12, 1.15),
            'subject' => $paginator->lineHeightFor(14, 1.15),
            'continuationHeader' => $paginator->lineHeightFor(10, 1.15),
            'h1' => $paginator->lineHeightFor(18, 1.3),
            'h2' => $paginator->lineHeightFor(15, 1.3),
            'h3' => $paginator->lineHeightFor(13, 1.3),
        ];

        return [
            'pageWidth' => $pageWidth,
            'pageHeight' => $pageHeight,
            'marginTop' => $marginTop,
            'marginLeft' => $marginLeft,
            'marginRight' => $marginRight,
            'marginBottom' => $marginBottom,
            // Layout change: page 2+ shares the exact same left edge and width as
            // the calibrated rectangle on page 1, so wrapping is identical
            // throughout the document instead of using a separate, independently
            // chosen continuation margin.
            'continuationLeft' => $marginLeft,
            'continuationRight' => $marginRight,
            'continuationTop' => $continuationTop,
            'continuationBottom' => self::CONTINUATION_BOTTOM,
            'headerBandHeight' => $headerBandHeight,
            'lineHeights' => $lineHeights,
        ];
    }
}
