<?php

namespace App\Modules\Collaboration\Jobs;

use App\Modules\Collaboration\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Notifications are queued rather than written inline — per
 * docs/09-roadmap.md Milestone 8 / docs/03-architecture.md, expensive or
 * non-critical side effects (here: writing a notification row) go through
 * the queue so the triggering request (posting a comment, assigning an
 * issue) isn't slowed down by it.
 */
class SendNotificationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public int $recipientUserId,
        public int $organizationId,
        public string $type,
        public array $data,
    ) {}

    public function handle(NotificationService $notifications): void
    {
        $recipient = \App\Models\User::find($this->recipientUserId);

        if ($recipient === null) {
            return;
        }

        $notifications->notify($recipient, $this->organizationId, $this->type, $this->data);
    }
}
