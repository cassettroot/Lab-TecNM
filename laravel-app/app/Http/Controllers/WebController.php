<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class WebController extends Controller
{
    public function index(): Response
    {
        return view('layouts.app');
    }

    public function waitingRoom(): Response
    {
        return view('waiting-room');
    }
}
