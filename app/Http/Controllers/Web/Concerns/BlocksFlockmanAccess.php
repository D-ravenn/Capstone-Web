<?php

namespace App\Http\Controllers\Web\Concerns;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

trait BlocksFlockmanAccess
{
    protected function blockFlockman(Request $request): ?RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null || ! $user->isFlockman()) {
            return null;
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->withErrors(['email' => 'Flockmen must use the mobile application.']);
    }
}
