<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\AccountPasswordUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Lets signed-in users and aspirants change their own password from their
 * dashboard.
 */
class AccountPasswordController extends Controller
{
    public function edit(): View
    {
        return view('account.password.edit');
    }

    public function editAspirant(): View
    {
        return view('aspirants.password.edit');
    }

    public function update(AccountPasswordUpdateRequest $request): RedirectResponse
    {
        $request->user()->forceFill([
            'password' => (string) $request->validated('password'),
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return back()->with('success', 'Your password has been changed.');
    }
}
