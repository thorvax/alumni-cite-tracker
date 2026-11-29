<?php

namespace App\Console\Commands;

use App\Services\AnnouncementService;
use Illuminate\Console\Command;

/**
 * Runs every 15 minutes (routes/console.php): sends scheduled announcements
 * whose time has come, the same way as "Send now".
 */
class PublishAnnouncements extends Command
{
    protected $signature = 'cite:publish-announcements';

    protected $description = 'Send scheduled announcements whose time has come';

    public function handle(AnnouncementService $announcements): int
    {
        $sent = $announcements->publishDue();

        foreach ($sent as $item) {
            $this->info("Sent \"{$item['title']}\" (queued {$item['emails']} email(s)).");
        }

        if ($sent === []) {
            $this->info('No scheduled announcements are due.');
        }

        return self::SUCCESS;
    }
}
