<?php

namespace App\Http\Controllers;

use App\Support\WebScheduler;
use Illuminate\Http\JsonResponse;

/**
 * The admin panel's quiet background ping (every minute while it is open) on
 * hosting without cron: runs the scheduled tasks that are due, so visitors
 * normally never have to.
 */
class WebSchedulerController extends Controller
{
    public function __invoke(WebScheduler $scheduler): JsonResponse
    {
        if (! WebScheduler::enabled()) {
            return response()->json(['enabled' => false, 'ran' => false, 'next_due' => null]);
        }

        $ran = $scheduler->tick(byAdmin: true);

        return response()->json([
            'enabled' => true,
            'ran' => $ran,
            'next_due' => $scheduler->nextDue()?->toIso8601String(),
        ]);
    }
}
