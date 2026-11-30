<?php

namespace App\Services;

use Illuminate\Contracts\Session\Session;

/**
 * The logged-in employer lives in the PHP session only (token issued by the admin system + user/company
 * details). This app has no user table.
 */
class EmployerSession
{
    public const KEY = 'employer';

    public function __construct(private readonly Session $session)
    {
    }

    public function loggedIn(): bool
    {
        return $this->token() !== '' && ! $this->expired();
    }

    public function token(): string
    {
        return (string) $this->session->get(self::KEY . '.token', '');
    }

    public function expired(): bool
    {
        $at = (string) $this->session->get(self::KEY . '.expires_at', '');

        return $at !== '' && strtotime($at) !== false && strtotime($at) <= time();
    }

    /** @param array{token:string, expires_at:string, user:array, company:array} $login */
    public function login(array $login): void
    {
        $this->session->regenerate();
        $this->session->put(self::KEY, [
            'token' => (string) $login['token'],
            'expires_at' => (string) ($login['expires_at'] ?? ''),
            'user' => (array) ($login['user'] ?? []),
            'company' => (array) ($login['company'] ?? []),
        ]);
    }

    public function logout(): void
    {
        $this->session->forget(self::KEY);
        $this->session->invalidate();
        $this->session->regenerateToken();
    }

    public function user(): array
    {
        return (array) $this->session->get(self::KEY . '.user', []);
    }

    public function company(): array
    {
        return (array) $this->session->get(self::KEY . '.company', []);
    }

    public function isStaff(): bool
    {
        return (bool) ($this->user()['is_staff'] ?? false);
    }

    /** Staff members must pick a company before any data page. */
    public function hasCompany(): bool
    {
        return ! empty($this->company()['id']);
    }

    public function name(): string
    {
        return (string) ($this->user()['name'] ?? '');
    }

    public function companyName(): string
    {
        return (string) ($this->company()['name'] ?? '');
    }

    public function refresh(array $me): void
    {
        $this->session->put(self::KEY . '.user', (array) ($me['user'] ?? $this->user()));
        $this->session->put(self::KEY . '.company', (array) ($me['company'] ?? $this->company()));
    }

    public function setCompany(array $company): void
    {
        $this->session->put(self::KEY . '.company', $company);
    }
}
