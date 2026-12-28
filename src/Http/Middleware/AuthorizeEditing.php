<?php

declare(strict_types=1);

namespace Ruvelo\HelpCenter\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\ViewException;
use Ruvelo\HelpCenter\HelpCenter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the editor and every write.
 *
 * Guests are sent to the app's login page when it has one. A fresh app has
 * no `login` route until a starter kit is installed, and Laravel's own
 * `auth` middleware fails with a 500 there; this answers 401/403 instead.
 *
 * Inside your layout (help-center.layout.view), an editor page your layout
 * fails to render is shown again on its own, so the editor still opens.
 * The failure is reported like any other.
 */
class AuthorizeEditing
{
    public function handle(Request $request, Closure $next): Response
    {
        if (HelpCenter::canEdit($request->user())) {
            $response = $next($request);

            if ($request->isMethod('GET') && config('help-center.layout.view')
                && ($response->exception ?? null) instanceof ViewException) {
                config(['help-center.layout.view' => null]);
                $response = $next($request);
            }

            return $response;
        }

        if ($request->user() === null) {
            abort_if($request->expectsJson(), 401);

            if (Route::has('login')) {
                return redirect()->guest(route('login'));
            }
        }

        abort(403);
    }
}
