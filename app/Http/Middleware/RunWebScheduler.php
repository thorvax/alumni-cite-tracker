<?php

namespace App\Http\Middleware;

use App\Support\WebScheduler;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hosting without cron: after a page is sent, checks whether scheduled tasks
 * are due (see WebScheduler). Admins run them as soon as they are due;
 * other visitors only once they are overdue. Does nothing unless
 * CITE_WEB_SCHEDULER=true.
 */
class RunWebScheduler
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    /** Runs after the response (on most servers the visitor already has their page). */
    public function terminate(Request $request, Response $response): void
    {
        // The admin panel's background ping runs it itself.
        if (! WebScheduler::enabled() || $request->routeIs('web-scheduler.tick')) {
            return;
        }

        app(WebScheduler::class)->tick(byAdmin: $request->user('web') !== null);
    }
}
