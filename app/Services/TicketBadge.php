<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Number of tickets with a staff reply the employer has not opened yet, for the sidebar badge.
 * One admin call per minute per session (cached); cleared as soon as the employer opens / answers a ticket.
 * Never breaks a page: any failure is logged and shown as 0.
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
            $cached = Cache::get($this->key());
            if (is_int($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {
            logger()->warning('Ticket badge cache read failed: ' . $e->getMessage());
        }
        try {
            $n = $this->api->ticketsUnread($this->employer->token());
        } catch (\Throwable $e) {
            logger()->warning('Ticket badge: admin call failed: ' . ($e instanceof AdminApiException ? $e->technical() : $e->getMessage()));

            return 0;
        }
        try {
            Cache::put($this->key(), $n, self::TTL);
        } catch (\Throwable $e) {
            logger()->warning('Ticket badge cache write failed: ' . $e->getMessage());
        }

        return $n;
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
