<?php

namespace App\Http\Controllers;

class LetterFlowController extends Controller
{
    public function start()
    {
        if (auth()->check()) {
            return redirect()->route('letters.create');
        }

        return redirect()->route('guest-letter.start');
    }

    public function recent()
    {
        if (auth()->check()) {
            return redirect()->route('letters.index');
        }

        return redirect()->route('guest-letter.recent');
    }
}