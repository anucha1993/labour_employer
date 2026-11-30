<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Number of tickets with a staff reply the employer has not opened yet, for the sidebar badge.
 * One admin call per minute per session (cached); cleared as soon as the employer opens / answers a ticket.
 */
class TicketBadge
{
    public const TTL = 60;

    public function __construct(private readonly AdminApi $api, private readonly EmployerSession $employer)
    {
    }

    public function count(): int
    {
        if (! $this->employer->loggedIn() || ! $this->employer->hasCompany()) {
            return 0;
        }
        try {
            return (int) Cache::remember($this->key(), self::TTL, fn () => $this->api->ticketsUnread($this->employer->token()));
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function forget(): void
    {
        try {
            Cache::forget($this->key());
        } catch (\Throwable $e) {
        }
    }

    private function key(): string
    {
        return 'ticket_unread:' . sha1($this->employer->token());
    }
}
