<?php

namespace App\Http\Controllers;

class RecentController extends Controller
{
    public function index()
    {
        return view('recent.index', [
            'pageTitle' => 'Recent',
        ]);
    }
}