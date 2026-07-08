<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DemoLoginController extends Controller
{
    public function __invoke()
    {
        // Hardcoded to the single demo account — this route can never
        // log in any other user.
        $demo = User::where('email', 'demo@atlanticanalytics.com')->first();

        if (! $demo) {
            abort(404);
        }

        Auth::login($demo);

        return redirect()->route('dashboard');
    }
}