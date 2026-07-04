<?php

namespace App\Mail;

use App\Models\Letter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LetterSentMail extends Mailable
{
    use Queueable, SerializesModels;

    public Letter $letter;

    public function __construct(Letter $letter)
    {
        $this->letter = $letter->load(['letterheadAsset', 'logoAsset', 'signatureAsset']);
    }

    public function build()
    {
        $letter = $this->letter;

        // Reuse cleaning logic from controller
        $letter->recipient_name = preg_replace('/\s+/u', ' ', trim((string) $letter->recipient_name));
        $letter->recipient_company = preg_replace('/\s+/u', ' ', trim((string) $letter->recipient_company));
        $letter->salutation = preg_replace('/\s+/u', ' ', trim((string) $letter->salutation));
        $letter->subject = preg_replace('/\s+/u', ' ', trim((string) $letter->subject));
        $letter->recipient_address = $letter->recipient_address;
        $letter->body_html = $letter->body_html ?? '';

        $plainBody = trim(strip_tags($letter->body_html));
        $isLongLetter = mb_strlen($plainBody) > 1400;

        if (!$isLongLetter) {
            $pdf = Pdf::loadView('letters.pdf', [
                'letter' => $letter,
            ])->setPaper('a4');

            $pdf->getDomPDF()->set_option('isPhpEnabled', true);

            $pdfBytes = $pdf->output();
        } else {
            // For now, use merged PDF from controller PDF flow; you can refactor later.
            $pdf = Pdf::loadView('letters.pdf', [
                'letter' => $letter,
            ])->setPaper('a4');

            $pdf->getDomPDF()->set_option('isPhpEnabled', true);

            $pdfBytes = $pdf->output();
        }

        return $this
            ->subject($letter->subject ?: 'Business letter')
            ->view('emails.letter')
            ->with([
                'letter' => $letter,
            ])
            ->attachData($pdfBytes, 'letter-' . $letter->id . '.pdf', [
                'mime' => 'application/pdf',
            ]);
    }
}