<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use Illuminate\Http\RedirectResponse;

/**
 * Settings > Demo Data: fill the app with sample graduates for a demonstration,
 * and delete them again afterwards. Only demo graduates (is_demo) are touched.
 */
class DemoDataController extends Controller
{
    public function store(): RedirectResponse
    {
        // One set at a time, so sample Student IDs never collide.
        if (DemoData::count() > 0) {
            return back()->with('status', 'Demo data is already added. Delete it first to add a fresh set.');
        }

        $count = DemoData::add();

        return back()->with('status', "Added {$count} demo graduates. They appear in the dashboard, lists and reports, and are never emailed.");
    }

    public function destroy(): RedirectResponse
    {
        $count = DemoData::delete();

        return back()->with('status', $count > 0
            ? "Deleted {$count} demo graduates. Real graduates were kept."
            : 'There was no demo data to delete.');
    }
}
