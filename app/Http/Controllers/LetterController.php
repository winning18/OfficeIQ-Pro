<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Letter;
use App\Services\LetterPageMetrics;
use App\Services\LetterPdfPaginator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use App\Mail\LetterSentMail;
use Illuminate\Support\Facades\Mail;

class LetterController extends Controller
{
    public function index()
    {
        $letters = Letter::with(['letterheadAsset', 'logoAsset', 'signatureAsset'])
            ->latest()
            ->paginate(10);

        return view('letters.index', [
            'pageTitle' => 'Letters',
            'letters' => $letters,
        ]);
    }

    public function create()
    {
        return view('letters.create', [
            'pageTitle' => 'Create Letter',
            'letterheads' => Asset::where('type', 'letterhead')->orderBy('name')->get(),
            'logos' => Asset::where('type', 'logo')->orderBy('name')->get(),
            'signatures' => Asset::where('type', 'signature')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'salutation' => ['nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'recipient_company' => ['nullable', 'string', 'max:255'],
            'recipient_address' => ['nullable', 'string'],
            'body_html' => ['required', 'string'],
            'letter_date' => ['nullable', 'date'],
            'sign_off' => ['required', 'string', 'max:255'],
            'writer_name' => ['required', 'string', 'max:255'],
            'writer_position' => ['required', 'string', 'max:255'],
            'letterhead_asset_id' => ['nullable', 'exists:assets,id'],
            'logo_asset_id' => ['nullable', 'exists:assets,id'],
            'signature_asset_id' => ['nullable', 'exists:assets,id'],
        ]);

        $validated['recipient_name'] = $this->cleanText($validated['recipient_name'] ?? null);
        $validated['recipient_company'] = $this->cleanText($validated['recipient_company'] ?? null);
        $validated['salutation'] = $this->cleanText($validated['salutation'] ?? null);
        $validated['subject'] = $this->cleanText($validated['subject'] ?? '');
        $validated['recipient_address'] = $this->cleanTextarea($validated['recipient_address'] ?? null);
        $validated['body_html'] = $this->cleanBodyHtml($validated['body_html'] ?? '');
        $validated['sign_off'] = $this->cleanText($validated['sign_off'] ?? null) ?: 'Yours faithfully,';
        $validated['writer_name'] = $this->cleanText($validated['writer_name'] ?? null);
        $validated['writer_position'] = $this->cleanText($validated['writer_position'] ?? null);

        Letter::create($validated);

        return redirect()
            ->route('letters.index')
            ->with('success', 'Letter created successfully.');
    }

    public function show(Letter $letter)
    {
        $letter->load(['letterheadAsset', 'signatureAsset']);

        return view('letters.preview', [
            'pageTitle' => 'Preview Letter',
            'letter' => $letter,
            'draft' => $this->letterToDraftArray($letter),
            'letterhead' => $letter->letterheadAsset,
            'signature' => $letter->signatureAsset,
            'metrics' => LetterPageMetrics::compute($letter->letterheadAsset),
        ]);
    }

    protected function letterToDraftArray(Letter $letter): array
    {
        return [
            'letter_date' => $letter->letter_date?->toDateString(),
            'recipient_name' => $letter->recipient_name,
            'recipient_email' => $letter->recipient_email,
            'recipient_company' => $letter->recipient_company,
            'recipient_address' => $letter->recipient_address,
            'salutation' => $letter->salutation,
            'subject' => $letter->subject,
            'body_html' => $letter->body_html,
            'sign_off' => $letter->sign_off,
            'writer_name' => $letter->writer_name,
            'writer_position' => $letter->writer_position,
        ];
    }


public function edit(Letter $letter)
{
    return view('letters.edit', [
        'pageTitle' => 'Edit Letter',
        'letter' => $letter->load(['letterheadAsset', 'logoAsset', 'signatureAsset']),
        'letterheads' => Asset::where('type', 'letterhead')->orderBy('name')->get(),
        'logos' => Asset::where('type', 'logo')->orderBy('name')->get(),
        'signatures' => Asset::where('type', 'signature')->orderBy('name')->get(),
    ]);
}

public function update(Request $request, Letter $letter)
{
    $validated = $request->validate([
        'salutation' => ['nullable', 'string', 'max:255'],
        'subject' => ['required', 'string', 'max:255'],
        'recipient_name' => ['required', 'string', 'max:255'],
        'recipient_email' => ['nullable', 'email', 'max:255'],
        'recipient_company' => ['nullable', 'string', 'max:255'],
        'recipient_address' => ['nullable', 'string'],
        'body_html' => ['required', 'string'],
        'letter_date' => ['nullable', 'date'],
        'sign_off' => ['required', 'string', 'max:255'],
        'writer_name' => ['required', 'string', 'max:255'],
        'writer_position' => ['required', 'string', 'max:255'],
        'letterhead_asset_id' => ['nullable', 'exists:assets,id'],
        'logo_asset_id' => ['nullable', 'exists:assets,id'],
        'signature_asset_id' => ['nullable', 'exists:assets,id'],
    ]);

    $validated['recipient_name'] = $this->cleanText($validated['recipient_name'] ?? null);
    $validated['recipient_company'] = $this->cleanText($validated['recipient_company'] ?? null);
    $validated['salutation'] = $this->cleanText($validated['salutation'] ?? null);
    $validated['subject'] = $this->cleanText($validated['subject'] ?? '');
    $validated['recipient_address'] = $this->cleanTextarea($validated['recipient_address'] ?? null);
    $validated['body_html'] = $this->cleanBodyHtml($validated['body_html'] ?? '');
    $validated['sign_off'] = $this->cleanText($validated['sign_off'] ?? null) ?: 'Yours faithfully,';
    $validated['writer_name'] = $this->cleanText($validated['writer_name'] ?? null);
    $validated['writer_position'] = $this->cleanText($validated['writer_position'] ?? null);

    $letter->update($validated);

    return redirect()
        ->route('letters.index')
        ->with('success', 'Letter updated successfully.');
}

public function destroy(Letter $letter)
{
    $letter->delete();

    return redirect()
        ->route('letters.index')
        ->with('success', 'Letter deleted successfully.');
}

public function send(Letter $letter)
{
    if (!$letter->recipient_email) {
        return redirect()
            ->route('letters.index')
            ->with('success', 'This letter has no recipient email address.');
    }

    Mail::to($letter->recipient_email)->send(new LetterSentMail($letter));

    return redirect()
        ->route('letters.index')
        ->with('success', 'Letter emailed to ' . $letter->recipient_email . '.');
}

 
public function pdf(Letter $letter)
{
    return response($this->generatePdfOutput($letter))
        ->header('Content-Type', 'application/pdf')
        ->header('Content-Disposition', 'attachment; filename="letter-' . $letter->id . '.pdf"');
}

public function generatePdfOutput(Letter $letter): string
{
    $letter->load(['letterheadAsset', 'logoAsset', 'signatureAsset']);

    $letter->recipient_name = $this->cleanText($letter->recipient_name);
    $letter->recipient_company = $this->cleanText($letter->recipient_company);
    $letter->salutation = $this->cleanText($letter->salutation);
    $letter->subject = $this->cleanText($letter->subject);
    $letter->recipient_address = $this->cleanTextarea($letter->recipient_address);
    $letter->body_html = $this->cleanBodyHtml($letter->body_html ?? '');

    $metrics = LetterPageMetrics::compute($letter->letterheadAsset);
    $displayDate = $letter->letter_date ? $letter->letter_date->format('d M Y') : now()->format('d M Y');

    [$signatureHtml, $signatureHeight] = $this->buildSignatureBlock($letter, $letter->signatureAsset);

    $firstWidth = $metrics['pageWidth'] - $metrics['marginLeft'] - $metrics['marginRight'];

    // DomPDF's own automatic page-break search prefers breaking between
    // paragraphs even when that leaves most of a page blank, so the body is
    // pre-split into page-sized fragments here by measuring real text height
    // with DomPDF's own font metrics (see LetterPdfPaginator) instead.
    $paginator = new LetterPdfPaginator();

    // The date/recipient/salutation/subject header renders above the body
    // inside the SAME calibrated box on page 1, so its height must be
    // subtracted from the body's budget there or the body would overflow the
    // box by however much room the header actually takes.
    $headerHeight = $this->letterHeaderHeight($letter, $displayDate, $firstWidth, $paginator);

    $pages = $paginator->paginate(
        bodyHtml: $letter->body_html,
        firstWidth: $firstWidth,
        firstHeight: max($metrics['pageHeight'] - $metrics['marginTop'] - $metrics['marginBottom'] - $headerHeight, 0),
        continuationWidth: $metrics['pageWidth'] - $metrics['continuationLeft'] - $metrics['continuationRight'],
        continuationHeight: $metrics['pageHeight'] - $metrics['continuationTop'] - $metrics['continuationBottom'],
        signatureHtml: $signatureHtml,
        signatureHeight: $signatureHeight,
    );

    $pdf = Pdf::loadView('letters.pdf', [
        'letter' => $letter,
        'metrics' => $metrics,
        'displayDate' => $displayDate,
        'letterheadDataUri' => $this->assetDataUri($letter->letterheadAsset),
        'pages' => $pages,
    ])->setPaper('a4');

    $pdf->getDomPDF()->set_option('isPhpEnabled', true);

    return $pdf->output();
}

protected function letterHeaderHeight(Letter $letter, string $displayDate, float $width, LetterPdfPaginator $paginator): float
{
    $lineHeight = $paginator->lineHeightFor(12);
    $height = $paginator->countLines($displayDate, $width) * $lineHeight + 18; // date-row

    // The recipient block can render as up to three separate <p> fields (name,
    // company, address), each with its own 8pt margin-bottom in the real CSS —
    // only the LAST field's margin-bottom collapses with the wrapping
    // .recipient div's own 18pt margin-bottom (18 > 8, so the collapsed value
    // is 18, not 8+18). Undercounting the intermediate 8pt gaps between fields
    // when 2+ are present understates the header's real rendered height,
    // which then overstates how much room is actually left for the body on
    // page 1 — the body gets over-packed there, overflows past what DomPDF
    // really has room for, and DomPDF's own imperfect fallback pagination
    // takes over for whatever didn't fit.
    $recipientFieldLineCounts = [
        $paginator->countLines($letter->recipient_name ?? '', $width),
    ];
    if ($letter->recipient_company) {
        $recipientFieldLineCounts[] = $paginator->countLines($letter->recipient_company, $width);
    }
    if ($letter->recipient_address) {
        $addressLines = 0;
        foreach (explode("\n", $letter->recipient_address) as $line) {
            if (trim($line) !== '') {
                $addressLines += $paginator->countLines($line, $width);
            }
        }
        if ($addressLines > 0) {
            $recipientFieldLineCounts[] = $addressLines;
        }
    }

    $lastFieldIndex = count($recipientFieldLineCounts) - 1;
    foreach ($recipientFieldLineCounts as $index => $lines) {
        $height += $lines * $lineHeight;
        $height += $index === $lastFieldIndex ? 18 : 8;
    }

    if ($letter->salutation) {
        $height += $paginator->countLines($letter->salutation, $width) * $lineHeight + 12;
    }

    $subjectLineHeight = $paginator->lineHeightFor(14);
    $height += $paginator->countLines($letter->subject ?? '', $width, 14) * $subjectLineHeight + 14;

    return $height;
}


protected function assetDataUri(?Asset $asset): ?string
{
    if (!$asset || empty($asset->file_path)) {
        return null;
    }

    $absolutePath = public_path('storage/' . $asset->file_path);
    if (!file_exists($absolutePath)) {
        return null;
    }

    $mime = mime_content_type($absolutePath) ?: 'image/png';

    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($absolutePath));
}

/**
 * @return array{0: string, 1: float} [html, estimatedHeightPt]
 */
protected function buildSignatureBlock(Letter $letter, ?Asset $signature): array
{
    $signatureDataUri = $this->assetDataUri($signature);

    $imageHeight = 48.0;
    if ($signatureDataUri && $signature?->original_width && $signature->original_height) {
        $imageHeight = 110 * ($signature->original_height / $signature->original_width);
    }

    $height = 14.0; // padding-top
    if ($letter->sign_off) {
        $height += 13.8 + 6; // line + margin-bottom
    }
    $height += $imageHeight + 4;
    if ($letter->writer_name) {
        $height += 13.8;
    }
    if ($letter->writer_position) {
        $height += 13.8;
    }

    $html = '<div class="signature-block">';

    if ($letter->sign_off) {
        $html .= '<p class="sign-off-text">' . e($letter->sign_off) . '</p>';
    }

    if ($signatureDataUri) {
        $html .= '<img class="signature-image" src="' . $signatureDataUri . '" alt="Signature">';
    } else {
        $html .= '<div class="signature-space"></div>';
    }

    if ($letter->writer_name) {
        $html .= '<div class="writer-name">' . e($letter->writer_name) . '</div>';
    }

    if ($letter->writer_position) {
        $html .= '<div class="writer-position">' . e($letter->writer_position) . '</div>';
    }

    $html .= '</div>';

    return [$html, $height];
}



    private function cleanText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/^\x{FEFF}/u', '', $value);
        $value = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{00AD}]/u', '', $value);
        $value = preg_replace('/\s+/u', ' ', $value);

        return trim($value);
    }

    private function cleanTextarea(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = preg_replace('/^\x{FEFF}/u', '', $value);
        $value = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{00AD}]/u', '', $value);
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        $lines = array_map(function ($line) {
            return trim(preg_replace('/\s+/u', ' ', $line));
        }, explode("\n", $value));

        $lines = array_filter($lines, fn ($line) => $line !== '');

        return count($lines) ? implode("\n", $lines) : null;
    }

    private function cleanBodyHtml(string $html): string
    {
        $html = preg_replace('/^\x{FEFF}/u', '', $html);
        $html = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{00AD}]/u', '', $html);
        $html = trim($html);

        $html = preg_replace('/^(?:\s|&nbsp;|<p>\s*(?:&nbsp;|\s|<br\s*\/?>)*<\/p>)+/iu', '', $html);
        $html = preg_replace('/^(?:<p[^>]*>)?\s*[^A-Za-z0-9<\s]{4,}\s*(?:<\/p>)?/u', '', $html, 1);

        return trim($html);
    }

}