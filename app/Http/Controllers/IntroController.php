<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Halaman pembuka "Welcome To Lettersgo" sebelum beranda. */
class IntroController extends Controller
{
    public function show()
    {
        return view('intro');
    }

    public function start(Request $r)
    {
        $r->session()->put('intro_done_' . sha1($r->getHttpHost()), true);

        return redirect()->route('home');
    }
}
