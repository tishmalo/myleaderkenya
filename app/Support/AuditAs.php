<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;

/**
 * Runs background work so the audit log records it as done by a person.
 *
 * The auditing package skips everything run from the console, queue
 * workers included, and takes the actor from the signed-in user. For the
 * length of the callback this turns console auditing on and signs the
 * person in, in memory only (no session, no login event); both are put
 * back afterwards, because a queue worker runs many jobs in one process.
 */
class AuditAs
{
    public static function run(?User $actor, callable $callback): mixed
    {
        $guard = Auth::guard('web');
        $previousUser = $guard->hasUser() ? $guard->user() : null;
        $previousConsole = Config::get('audit.console', false);

        Config::set('audit.console', true);
        if ($actor) {
            $guard->setUser($actor);
        }

        try {
            return $callback();
        } finally {
            Config::set('audit.console', $previousConsole);
            if ($previousUser instanceof Authenticatable) {
                $guard->setUser($previousUser);
            } else {
                $guard->forgetUser();
            }
        }
    }
}
