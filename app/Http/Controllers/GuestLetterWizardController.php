<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Letter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;


class GuestLetterWizardController extends Controller
{
    protected function guestToken(Request $request): string
    {
        if (! $request->session()->has('guest_letter_token')) {
            $request->session()->put('guest_letter_token', (string) Str::uuid());
        }

        return $request->session()->get('guest_letter_token');
    }

public function start(Request $request)
{
    $request->session()->forget([
        'guest_letter_draft',
        'guest_letter_letterhead_id',
        'guest_letter_signature_id',
    ]);

    return redirect()->route('guest-letter.letterhead');
}

    public function showLetterheadUpload(Request $request)
    {
        $guestToken = $this->guestToken($request);

        return view('guest-letter.letterhead', [
            'pageTitle' => 'Upload Letterhead',
            'guestToken' => $guestToken,
        ]);
    }

    public function storeLetterhead(Request $request)
    {
        $guestToken = $this->guestToken($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:5120', 'mimes:png,jpg,jpeg,pdf'],
            'canvas_width' => ['nullable', 'integer', 'min:1'],
            'canvas_height' => ['nullable', 'integer', 'min:1'],
            'content_x' => ['nullable', 'integer', 'min:0'],
            'content_y' => ['nullable', 'integer', 'min:0'],
            'content_width' => ['nullable', 'integer', 'min:1'],
            'content_height' => ['nullable', 'integer', 'min:1'],
        ]);

        $validated['type'] = 'letterhead';

        $asset = $this->createGuestAsset(
            validated: $validated,
            file: $request->file('file'),
            guestToken: $guestToken
        );

        $request->session()->put('guest_letter_letterhead_id', $asset->id);

        return redirect()->route('guest-letter.calibrate');
    }

    public function showCalibration(Request $request)
    {
        $guestToken = $this->guestToken($request);
        $letterheadId = $request->session()->get('guest_letter_letterhead_id');

        $letterhead = Asset::temporary()
            ->ownedBySession($guestToken)
            ->notExpired()
            ->where('type', 'letterhead')
            ->find($letterheadId);

        return view('guest-letter.calibrate', [
            'pageTitle' => 'Calibrate Letterhead',
            'guestToken' => $guestToken,
            'letterhead' => $letterhead,
        ]);
    }

    public function storeCalibration(Request $request)
    {
        $guestToken = $this->guestToken($request);
        $letterheadId = $request->session()->get('guest_letter_letterhead_id');

        $validated = $request->validate([
            'canvas_width' => ['required', 'integer', 'min:1'],
            'canvas_height' => ['required', 'integer', 'min:1'],
            'content_x' => ['required', 'integer', 'min:0'],
            'content_y' => ['required', 'integer', 'min:0'],
            'content_width' => ['required', 'integer', 'min:1'],
            'content_height' => ['required', 'integer', 'min:1'],
        ]);

        $letterhead = Asset::temporary()
            ->ownedBySession($guestToken)
            ->notExpired()
            ->where('type', 'letterhead')
            ->findOrFail($letterheadId);

        $letterhead->update([
            'canvas_width' => $validated['canvas_width'],
            'canvas_height' => $validated['canvas_height'],
            'content_x' => $validated['content_x'],
            'content_y' => $validated['content_y'],
            'content_width' => $validated['content_width'],
            'content_height' => $validated['content_height'],
        ]);

        return redirect()->route('guest-letter.signature');
    }

    public function showSignatureUpload(Request $request)
    {
        $guestToken = $this->guestToken($request);

        return view('guest-letter.signature', [
            'pageTitle' => 'Upload Signature',
            'guestToken' => $guestToken,
        ]);
    }

    public function storeSignature(Request $request)
    {
        $guestToken = $this->guestToken($request);

        if ($request->input('action') === 'skip') {
            $request->session()->forget('guest_letter_signature_id');

            return redirect()->route('guest-letter.form');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'file' => ['required', 'file', 'max:5120', 'mimes:png,jpg,jpeg,pdf'],
        ]);

        $validated['type'] = 'signature';

        $signature = $this->createGuestAsset(
            validated: $validated,
            file: $request->file('file'),
            guestToken: $guestToken
        );

        $request->session()->put('guest_letter_signature_id', $signature->id);

        return redirect()->route('guest-letter.form');
    }

    public function showForm(Request $request)
{
    $guestToken = $this->guestToken($request);
    $draft = $request->session()->get('guest_letter_draft', []);

    $letterhead = Asset::temporary()
        ->ownedBySession($guestToken)
        ->notExpired()
        ->where('type', 'letterhead')
        ->when($request->session()->get('guest_letter_letterhead_id'), function ($query, $id) {
            $query->where('id', $id);
        })
        ->first();

    $signature = Asset::temporary()
        ->ownedBySession($guestToken)
        ->notExpired()
        ->where('type', 'signature')
        ->when($request->session()->get('guest_letter_signature_id'), function ($query, $id) {
            $query->where('id', $id);
        })
        ->first();

    return view('guest-letter.form', [
        'letterhead' => $letterhead,
        'signature' => $signature,
        'draft' => $draft,
    ]);
}

    public function storeDraft(Request $request)
    {
        $validated = $request->validate([
            'letter_date' => ['nullable', 'date'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'recipient_company' => ['nullable', 'string', 'max:255'],
            'recipient_address' => ['nullable', 'string', 'max:1000'],
            'salutation' => ['nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body_html' => ['required', 'string'],
            'sign_off' => ['nullable', 'string', 'max:255'],
            'writer_name' => ['nullable', 'string', 'max:255'],
            'writer_position' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['sign_off'] = $validated['sign_off'] ?: 'Yours faithfully';

        $request->session()->put('guest_letter_draft', $validated);

        return redirect()->route('guest-letter.preview');
    }

    public function showPreview(Request $request)
{
    $guestToken = $this->guestToken($request);
    $draft = $request->session()->get('guest_letter_draft');

    if (! $draft) {
        return redirect()->route('guest-letter.form');
    }

    [$letterhead, $signature] = $this->resolveGuestAssets(
        $guestToken,
        $request->session()->get('guest_letter_letterhead_id'),
        $request->session()->get('guest_letter_signature_id')
    );

    return view('guest-letter.preview', [
        'draft' => $draft,
        'letterhead' => $letterhead,
        'signature' => $signature,
        'page' => $this->guestPageLayout($letterhead),
    ]);
}

    public function downloadPreview(Request $request)
{
    $guestToken = $this->guestToken($request);
    $draft = $request->session()->get('guest_letter_draft');

    if (! $draft) {
        return redirect()->route('guest-letter.form')
            ->with('error', 'No draft found for download.');
    }

    [$letterhead, $signature] = $this->resolveGuestAssets(
        $guestToken,
        $request->session()->get('guest_letter_letterhead_id'),
        $request->session()->get('guest_letter_signature_id')
    );

    $pdf = $this->buildGuestLetterPdf($draft, $letterhead, $signature);

    $fileName = Str::slug($draft['subject'] ?? 'guest-letter') . '.pdf';

    return $pdf->download($fileName);
}

public function savePreview(Request $request)
{
    $guestToken = $this->guestToken($request);
    $draft = $request->session()->get('guest_letter_draft');

    if (! $draft) {
        return redirect()->route('guest-letter.form')
            ->with('error', 'No draft found to save.');
    }

    $letter = new Letter();
    $letter->fill([
        'subject' => $draft['subject'] ?? null,
        'recipient_name' => $draft['recipient_name'] ?? null,
        'recipient_email' => $draft['recipient_email'] ?? null,
        'recipient_company' => $draft['recipient_company'] ?? null,
        'recipient_address' => $draft['recipient_address'] ?? null,
        'salutation' => $draft['salutation'] ?? null,
        'body_html' => $draft['body_html'] ?? null,
        'letter_date' => $draft['letter_date'] ?? now()->toDateString(),
        'sign_off' => $draft['sign_off'] ?? 'Yours faithfully',
        'writer_name' => $draft['writer_name'] ?? null,
        'writer_position' => $draft['writer_position'] ?? null,
    ]);

    $letter->is_temporary = true;
    $letter->session_token = $guestToken;
    $letter->expires_at = now()->addHours(2);
    $letter->letterhead_asset_id = $request->session()->get('guest_letter_letterhead_id');
    $letter->signature_asset_id = $request->session()->get('guest_letter_signature_id');
    $letter->save();

    return redirect()->route('guest-letter.recent')
        ->with('success', 'Letter saved for 2 hours.');
}

public function sendPreview(Request $request)
{
    $validated = $request->validate([
        'sender_email' => ['required', 'email'],
    ]);

    $guestToken = $this->guestToken($request);
    $draft = $request->session()->get('guest_letter_draft');

    if (! $draft) {
        return redirect()->route('guest-letter.form')
            ->with('error', 'No draft found to send.');
    }

    if (empty($draft['recipient_email'])) {
        return back()->with('error', 'Recipient email is required before sending.');
    }

    [$letterhead, $signature] = $this->resolveGuestAssets(
        $guestToken,
        $request->session()->get('guest_letter_letterhead_id'),
        $request->session()->get('guest_letter_signature_id')
    );

    $pdf = $this->buildGuestLetterPdf($draft, $letterhead, $signature);

    $pdfBinary = $pdf->output();
    $fileName = Str::slug($draft['subject'] ?? 'guest-letter') . '.pdf';

    Mail::send([], [], function ($message) use ($draft, $validated, $pdfBinary, $fileName) {
        $message->to($draft['recipient_email'], $draft['recipient_name'] ?? null)
            ->subject($draft['subject'] ?? 'Business Letter')
            ->replyTo($validated['sender_email'])
            ->attachData($pdfBinary, $fileName, ['mime' => 'application/pdf'])
            ->html('<p>Please find the attached letter.</p>');
    });

    return back()->with('success', 'Letter sent successfully.');
}

    public function recent(Request $request)
    {
        $guestToken = $this->guestToken($request);

        $letters = Letter::temporary()
            ->ownedBySession($guestToken)
            ->notExpired()
            ->latest()
            ->get();

        return view('guest-letter.recent', [
            'letters' => $letters,
        ]);
    }

    public function editRecent(Request $request, Letter $letter)
    {
        $this->authorizeGuestLetter($request, $letter);

        return view('guest-letter.recent-edit', [
            'pageTitle' => 'Edit Guest Letter',
            'letter' => $letter,
        ]);
    }

    public function updateRecent(Request $request, Letter $letter)
    {
        $this->authorizeGuestLetter($request, $letter);

        $validated = $request->validate([
            'letter_date' => ['nullable', 'date'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'recipient_company' => ['nullable', 'string', 'max:255'],
            'recipient_address' => ['nullable', 'string', 'max:1000'],
            'salutation' => ['nullable', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'body_html' => ['required', 'string'],
            'sign_off' => ['nullable', 'string', 'max:255'],
            'writer_name' => ['nullable', 'string', 'max:255'],
            'writer_position' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['sign_off'] = $validated['sign_off'] ?: 'Yours faithfully';

        $letter->update($validated);

        return redirect()->route('guest-letter.recent')
            ->with('success', 'Letter updated.');
    }

    public function downloadRecent(Request $request, Letter $letter)
    {
        $this->authorizeGuestLetter($request, $letter);

        $letter->load(['letterheadAsset', 'signatureAsset']);
        $draft = $this->letterToDraftArray($letter);

        $pdf = $this->buildGuestLetterPdf($draft, $letter->letterheadAsset, $letter->signatureAsset);

        $fileName = Str::slug($draft['subject'] ?? 'guest-letter') . '.pdf';

        return $pdf->download($fileName);
    }

    public function sendRecent(Request $request, Letter $letter)
    {
        $this->authorizeGuestLetter($request, $letter);

        if (! $letter->recipient_email) {
            return back()->with('error', 'This letter has no recipient email address.');
        }

        $letter->load(['letterheadAsset', 'signatureAsset']);
        $draft = $this->letterToDraftArray($letter);

        $pdf = $this->buildGuestLetterPdf($draft, $letter->letterheadAsset, $letter->signatureAsset);
        $pdfBinary = $pdf->output();
        $fileName = Str::slug($draft['subject'] ?? 'guest-letter') . '.pdf';

        Mail::send([], [], function ($message) use ($letter, $pdfBinary, $fileName) {
            $message->to($letter->recipient_email, $letter->recipient_name)
                ->subject($letter->subject ?: 'Business Letter')
                ->attachData($pdfBinary, $fileName, ['mime' => 'application/pdf'])
                ->html('<p>Please find the attached letter.</p>');
        });

        return redirect()->route('guest-letter.recent')
            ->with('success', 'Letter sent to ' . $letter->recipient_email . '.');
    }

    public function destroyRecent(Request $request, Letter $letter)
    {
        $this->authorizeGuestLetter($request, $letter);

        $letter->delete();

        return redirect()->route('guest-letter.recent')
            ->with('success', 'Letter deleted.');
    }

    protected function authorizeGuestLetter(Request $request, Letter $letter): void
    {
        $guestToken = $this->guestToken($request);

        abort_unless(
            $letter->is_temporary
                && $letter->session_token === $guestToken
                && (! $letter->expires_at || $letter->expires_at->isFuture()),
            404
        );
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

    protected function resolveGuestAssets(string $guestToken, ?int $letterheadId, ?int $signatureId): array
    {
        $letterhead = Asset::temporary()
            ->ownedBySession($guestToken)
            ->notExpired()
            ->where('type', 'letterhead')
            ->whereKey($letterheadId)
            ->first();

        $signature = Asset::temporary()
            ->ownedBySession($guestToken)
            ->notExpired()
            ->where('type', 'signature')
            ->whereKey($signatureId)
            ->first();

        return [$letterhead, $signature];
    }

    protected function guestPageLayout(?Asset $letterhead): array
    {
        return [
            'width' => $letterhead?->canvas_width ?: $letterhead?->original_width ?: 1240,
            'height' => $letterhead?->canvas_height ?: $letterhead?->original_height ?: 1754,
            'content_x' => $letterhead?->content_x ?? 120,
            'content_y' => $letterhead?->content_y ?? 160,
            'content_width' => $letterhead?->content_width ?? 1000,
            'content_height' => $letterhead?->content_height ?? 1350,
        ];
    }

    protected function buildGuestLetterPdf(array $draft, ?Asset $letterhead, ?Asset $signature)
    {
        return Pdf::loadView('guest-letter.pdf', [
            'draft' => $draft,
            'letterhead' => $letterhead,
            'signature' => $signature,
            'page' => $this->guestPageLayout($letterhead),
            'pages' => $this->paginateLetterForPdf($draft),
        ])->setPaper('a4', 'portrait');
    }

    protected function createGuestAsset(array $validated, UploadedFile $file, string $guestToken): Asset
    {
        $path = $file->store('assets', 'public');
        $mimeType = $file->getClientMimeType();

        $originalWidth = null;
        $originalHeight = null;

        if (str_starts_with($mimeType, 'image/')) {
            $imageSize = @getimagesize($file->getRealPath());

            if ($imageSize) {
                $originalWidth = (int) $imageSize[0];
                $originalHeight = (int) $imageSize[1];
            }
        }

        $data = [
            'user_id' => null,
            'session_token' => $guestToken,
            'is_temporary' => true,
            'expires_at' => now()->addHours(2),
            'name' => $validated['name'],
            'type' => $validated['type'],
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $mimeType,
            'size_bytes' => $file->getSize(),
            'canvas_width' => null,
            'canvas_height' => null,
            'original_width' => $originalWidth,
            'original_height' => $originalHeight,
            'content_x' => null,
            'content_y' => null,
            'content_width' => null,
            'content_height' => null,
        ];

        if ($validated['type'] === 'letterhead' && $originalWidth && $originalHeight) {
            $canvasWidth = (int) ($validated['canvas_width'] ?? $originalWidth);
            $canvasHeight = (int) ($validated['canvas_height'] ?? $originalHeight);

            [$contentX, $contentY, $contentWidth, $contentHeight] = $this->clampContentBox(
                $originalWidth,
                $originalHeight,
                (int) ($validated['content_x'] ?? 0),
                (int) ($validated['content_y'] ?? 0),
                (int) ($validated['content_width'] ?? $originalWidth),
                (int) ($validated['content_height'] ?? $originalHeight)
            );

            $data['canvas_width'] = $canvasWidth;
            $data['canvas_height'] = $canvasHeight;
            $data['content_x'] = $contentX;
            $data['content_y'] = $contentY;
            $data['content_width'] = $contentWidth;
            $data['content_height'] = $contentHeight;
        }

        return Asset::create($data);
    }

    protected function paginateLetterForPdf(array $draft): array
{
    $blocks = [];

    $push = function (?string $html) use (&$blocks) {
        $html = trim((string) $html);
        if ($html !== '') {
            $blocks[] = $html;
        }
    };

    $push('<p class="pdf-date">'.e(
        !empty($draft['letter_date'])
            ? \Illuminate\Support\Carbon::parse($draft['letter_date'])->format('d M Y')
            : now()->format('d M Y')
    ).'</p>');

    if (!empty($draft['recipient_name'])) {
        $push('<p>'.e($draft['recipient_name']).'</p>');
    }

    if (!empty($draft['recipient_company'])) {
        $push('<p>'.e($draft['recipient_company']).'</p>');
    }

    if (!empty($draft['recipient_email'])) {
        $push('<p>'.e($draft['recipient_email']).'</p>');
    }

    if (!empty($draft['recipient_address'])) {
        $push('<p>'.nl2br(e($draft['recipient_address'])).'</p>');
    }

    if (!empty($draft['salutation'])) {
        $push('<p>'.e($draft['salutation']).'</p>');
    }

    if (!empty($draft['subject'])) {
        $push('<p class="pdf-subject">'.e($draft['subject']).'</p>');
    }

    $bodyHtml = trim((string) ($draft['body_html'] ?? ''));
    if ($bodyHtml !== '') {
        preg_match_all('/<(p|ul|ol|h1|h2|h3|h4|blockquote|table)[^>]*>.*?<\/\1>/si', $bodyHtml, $matches);

        if (!empty($matches[0])) {
            foreach ($matches[0] as $blockHtml) {
                $push($blockHtml);
            }
        } else {
            $push($bodyHtml);
        }
    }

    
    $pages = [];
    $current = [];
    $currentLength = 0;

    $firstPageLimit = 3600;
    $continuationLimit = 4300;

    foreach ($blocks as $index => $block) {
        $blockLength = mb_strlen(strip_tags($block));
        $limit = empty($pages) ? $firstPageLimit : $continuationLimit;

        if (($currentLength + $blockLength) > $limit && !empty($current)) {
            $pages[] = $current;
            $current = [$block];
            $currentLength = $blockLength;
        } else {
            $current[] = $block;
            $currentLength += $blockLength;
        }
    }

    if (!empty($current)) {
        $pages[] = $current;
    }

    if (empty($pages)) {
        $pages[] = [];
    }

    return $pages;
}
}





