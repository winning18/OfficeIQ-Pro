<?php

namespace App\Mail;

use App\Http\Controllers\LetterController;
use App\Models\Letter;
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

        $pdfBytes = app(LetterController::class)->generatePdfOutput($letter);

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