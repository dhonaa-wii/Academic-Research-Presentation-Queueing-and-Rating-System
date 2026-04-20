<?php

namespace App\Http\Controllers\Panelist;

use App\Http\Controllers\Controller;
use App\Models\Panelist;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (session()->has('panelist_id')) {
            return redirect()->route('panelist.dashboard');
        }

        return view('panelist.auth.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'access_code' => ['required', 'string'],
        ]);

        $panelist = Panelist::where('access_code', $validated['access_code'])
            ->where('status', 'active')
            ->first();

        if (!$panelist) {
            return back()
                ->withInput()
                ->withErrors([
                    'access_code' => 'Invalid or inactive access code.',
                ]);
        }

        $request->session()->put('panelist_id', $panelist->id);
        $request->session()->put('panelist_name', $panelist->full_name);

        return redirect()->route('panelist.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['panelist_id', 'panelist_name']);

        return redirect()
            ->route('panelist.login')
            ->with('success', 'Logged out successfully.');
    }
}