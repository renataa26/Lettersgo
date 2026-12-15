<?php

namespace App\Http\Controllers;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Masuk satu klik ke akun demo. Hanya aktif bila config('lettersgo.demo_login') true. */
class DemoLoginController extends Controller
{
    public function __invoke(Request $r, string $key)
    {
        abort_unless(config('lettersgo.demo_login'), 404);
        $acc = config('lettersgo.demo_accounts.'.$key);
        abort_unless($acc, 404);
        $u = User::where('email', $acc['email'])->first();
        if (!$u) {
            app(DemoSeeder::class)->run();
            $u = User::where('email', $acc['email'])->firstOrFail();
        } // buat data demo bila belum ada
        if ($u->isBlocked()) {
            return back()->withErrors(['email' => __('Akun demo ini sedang diblokir')]);
        }
        Auth::login($u);
        $r->session()->regenerate();
        return redirect()->route('home')->with('ok', 'Masuk sebagai akun demo: '.$u->name);
    }
}
