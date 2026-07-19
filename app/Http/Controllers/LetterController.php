<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Letter;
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
            'sign_off' => ['nullable', 'string', 'max:255'],
            'writer_name' => ['nullable', 'string', 'max:255'],
            'writer_position' => ['nullable', 'string', 'max:255'],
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
        $validated['sign_off'] = $this->cleanText($validated['sign_off'] ?? null) ?: 'Yours faithfully';
        $validated['writer_name'] = $this->cleanText($validated['writer_name'] ?? null);
        $validated['writer_position'] = $this->cleanText($validated['writer_position'] ?? null);

        Letter::create($validated);

        return redirect()
            ->route('letters.index')
            ->with('success', 'Letter created successfully.');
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
        'sign_off' => ['nullable', 'string', 'max:255'],
        'writer_name' => ['nullable', 'string', 'max:255'],
        'writer_position' => ['nullable', 'string', 'max:255'],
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
    $validated['sign_off'] = $this->cleanText($validated['sign_off'] ?? null) ?: 'Yours faithfully';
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

    $plainBody = trim(strip_tags($letter->body_html));
    $isLongLetter = mb_strlen($plainBody) > 1400;

    if (!$isLongLetter) {
        $pdf = Pdf::loadView('letters.pdf', [
            'letter' => $letter,
        ])->setPaper('a4');

        $pdf->getDomPDF()->set_option('isPhpEnabled', true);

        return $pdf->output();
    }

    [$firstPageBodyHtml, $continuationBodyHtml] = $this->splitLetterBodyForPdf($letter->body_html);

    $letterForFirstPage = clone $letter;
    $letterForFirstPage->body_html = $firstPageBodyHtml;

    $firstPagePdf = Pdf::loadView('letters.pdf', [
        'letter' => $letterForFirstPage,
    ])->setPaper('a4');

    $firstPagePdf->getDomPDF()->set_option('isPhpEnabled', true);

    if (trim(strip_tags($continuationBodyHtml)) === '') {
        return $firstPagePdf->output();
    }

    $continuationPdf = Pdf::loadView('letters.pdf-continuation', [
        'letter' => $letter,
        'continuationBodyHtml' => $continuationBodyHtml,
    ])->setPaper('a4');

    $continuationPdf->getDomPDF()->set_option('isPhpEnabled', true);

    $tempDir = storage_path('app/pdf-temp');
    if (!is_dir($tempDir)) {
        mkdir($tempDir, 0755, true);
    }

    $firstPagePath = $tempDir . '/letter-' . $letter->id . '-part-1.pdf';
    file_put_contents($firstPagePath, $firstPagePdf->output());

    $continuationPath = $tempDir . '/letter-' . $letter->id . '-part-2.pdf';
    file_put_contents($continuationPath, $continuationPdf->output());

    $pdfMerger = new \setasign\Fpdi\Fpdi();

    foreach ([$firstPagePath, $continuationPath] as $file) {
        $pageCount = $pdfMerger->setSourceFile($file);

        for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
            $templateId = $pdfMerger->importPage($pageNo);
            $size = $pdfMerger->getTemplateSize($templateId);

            $pdfMerger->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdfMerger->useTemplate($templateId);
        }
    }

    @unlink($firstPagePath);
    @unlink($continuationPath);

    return $pdfMerger->Output('', 'S');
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



    private function splitLetterBodyForPdf(string $html): array
{
    $html = trim($html);

    if ($html === '') {
        return ['', ''];
    }

    preg_match_all('/<p\b[^>]*>.*?<\/p>/is', $html, $matches);

    $paragraphs = $matches[0] ?? [];

    if (empty($paragraphs)) {
        $paragraphs = preg_split('/\n{2,}/', strip_tags($html, '<br>'));
        $paragraphs = array_map(function ($chunk) {
            $chunk = trim($chunk);
            return $chunk !== '' ? '<p>' . $chunk . '</p>' : null;
        }, $paragraphs);
        $paragraphs = array_values(array_filter($paragraphs));
    }

    $firstPage = [];
    $continuation = [];
    $runningLength = 0;

    foreach ($paragraphs as $paragraph) {
        $textLength = mb_strlen(trim(strip_tags($paragraph)));

        if ($runningLength < 1800) {
            $firstPage[] = $paragraph;
            $runningLength += $textLength;
        } else {
            $continuation[] = $paragraph;
        }
    }

    return [
        trim(implode("\n", $firstPage)),
        trim(implode("\n", $continuation)),
    ];
}

}