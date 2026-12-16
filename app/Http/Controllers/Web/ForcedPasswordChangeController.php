<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\ForcedPasswordChangeRequest;
use App\Services\Web\DashboardDestinationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Where a user whose password an administrator chose replaces it with
 * their own before going on to their dashboard.
 */
class ForcedPasswordChangeController extends Controller
{
    public function __construct(private DashboardDestinationService $dashboardDestination) {}

    public function edit(Request $request): View|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect($this->dashboardDestination->urlFor($request->user(), absolute: false));
        }

        return view('account.password.force', ['user' => $request->user()]);
    }

    public function update(ForcedPasswordChangeRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->forceFill([
            'password' => (string) $request->validated('password'),
            'must_change_password' => false,
            'remember_token' => Str::random(60),
        ])->save();

        $request->session()->regenerate();

        return redirect($this->dashboardDestination->urlFor($user, absolute: false))
            ->with('success', 'Your password has been changed. Welcome to your dashboard.');
    }
}
