<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin client for the admin system's employer API (admin.importer168.com /api/portal/employer/*).
 * Two secrets travel server-to-server only: the shared portal key (X-Portal-Key) and, once logged in,
 * the employer's session token (X-Employer-Token). The browser never sees either.
 */
class AdminApi
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $key,
        private readonly int $timeout = 20,
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            rtrim((string) config('services.admin.url'), '/'),
            (string) config('services.admin.key'),
            (int) config('services.admin.timeout', 20),
        );
    }

    public function configured(): bool
    {
        return $this->baseUrl !== '' && $this->key !== '';
    }

    // ------------------------------------------------------------------ auth

    /**
     * @return array{token:string, expires_at:string, user:array, company:array}
     *
     * @throws AdminApiException invalid_credentials | password_not_set | account_disabled | account_locked | throttled | unavailable
     */
    public function login(string $email, string $password, ?string $clientIp = null, ?string $agent = null): array
    {
        $res = $this->send(fn (PendingRequest $http) => $http
            ->withHeaders(array_filter(['X-Client-Ip' => $clientIp, 'X-Client-Agent' => $agent]))
            ->post('/api/portal/employer/login', ['email' => $email, 'password' => $password]));

        if (in_array($res->status(), [422, 403, 423], true)) {
            $code = (string) ($res->json('message') ?: 'invalid_credentials');
            throw new AdminApiException(in_array($code, ['invalid_credentials', 'password_not_set', 'account_disabled', 'account_locked'], true) ? $code : 'invalid_credentials', $res->status());
        }
        if ($res->status() === 503 && $res->json('message') === 'employer_portal_not_ready') {
            throw new AdminApiException('not_migrated', 503);
        }
        if ($res->status() === 429) {
            throw new AdminApiException('throttled', 429);
        }
        $this->guard($res);

        return $res->json();
    }

    /**
     * Staff view: an admin-system user (MasterAdmin / company.portal_view) logs in with the admin account.
     *
     * @throws AdminApiException invalid_credentials | account_disabled | not_allowed | throttled | unavailable
     */
    public function staffLogin(string $email, string $password, ?string $clientIp = null, ?string $agent = null): array
    {
        $res = $this->send(fn (PendingRequest $http) => $http
            ->withHeaders(array_filter(['X-Client-Ip' => $clientIp, 'X-Client-Agent' => $agent]))
            ->post('/api/portal/employer/staff-login', ['email' => $email, 'password' => $password]));

        if (in_array($res->status(), [422, 403], true)) {
            $code = (string) ($res->json('message') ?: 'invalid_credentials');
            throw new AdminApiException(in_array($code, ['invalid_credentials', 'account_disabled', 'not_allowed'], true) ? $code : 'invalid_credentials', $res->status());
        }
        if ($res->status() === 503 && $res->json('message') === 'employer_portal_not_ready') {
            throw new AdminApiException('not_migrated', 503);
        }
        if ($res->status() === 429) {
            throw new AdminApiException('throttled', 429);
        }
        $this->guard($res);

        return $res->json();
    }

    /** Staff view: companies to choose from. */
    public function companies(string $token, ?string $q = null): array
    {
        return (array) ($this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/companies', array_filter(['q' => $q])))['companies'] ?? []);
    }

    /** Staff view: switch company. Returns user + company, or null when the company does not exist. */
    public function selectCompany(string $token, int $companyId): ?array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->post('/api/portal/employer/company', ['company_id' => $companyId]));
        if ($res->status() === 404) {
            return null;
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        $this->guard($res);

        return $res->json();
    }

    /** Second login step. @throws AdminApiException otp_invalid | otp_expired | throttled | unavailable */
    public function verifyOtp(string $challenge, string $code, ?string $clientIp = null, ?string $agent = null): array
    {
        $res = $this->send(fn (PendingRequest $http) => $http
            ->withHeaders(array_filter(['X-Client-Ip' => $clientIp, 'X-Client-Agent' => $agent]))
            ->post('/api/portal/employer/login/verify', ['challenge' => $challenge, 'code' => $code]));
        if (in_array($res->status(), [422, 410], true)) {
            throw new AdminApiException($res->status() === 410 ? 'otp_expired' : 'otp_invalid', $res->status());
        }
        if ($res->status() === 429) {
            throw new AdminApiException('throttled', 429);
        }
        $this->guard($res);

        return $res->json();
    }

    public function resendOtp(string $challenge, ?string $clientIp = null): bool
    {
        $res = $this->send(fn (PendingRequest $http) => $http->withHeaders(array_filter(['X-Client-Ip' => $clientIp]))->post('/api/portal/employer/login/resend', ['challenge' => $challenge]));
        if ($res->status() === 429) {
            throw new AdminApiException('throttled', 429);
        }
        $this->guard($res);

        return (bool) $res->json('ok');
    }

    public function updateMe(string $token, string $name): array
    {
        return $this->authed($token, fn (PendingRequest $http) => $http->patch('/api/portal/employer/me', ['name' => $name]));
    }

    /** @return bool false when the current password was wrong; throws two_factor_required when the admin forces it */
    public function setTwoFactor(string $token, bool $enabled, string $currentPassword): bool
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->patch('/api/portal/employer/me/two-factor', ['enabled' => $enabled, 'current_password' => $currentPassword]));
        if ($res->status() === 422) {
            if ($res->json('message') === 'two_factor_required') {
                throw new AdminApiException('two_factor_required', 422);
            }

            return false;
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        $this->guard($res);

        return true;
    }

    public function reportCatalog(string $token): array
    {
        return $this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/reports'));
    }

    /** Rows a report spec would produce (live preview). */
    public function reportCount(string $token, array $spec): int
    {
        return (int) ($this->authed($token, fn (PendingRequest $http) => $http->post('/api/portal/employer/reports/count', $spec))['rows'] ?? 0);
    }

    /** @return array{url:string, file_name:string, rows:int, title:string, truncated:bool, expires_at:string} */
    public function report(string $token, array $spec): array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->post('/api/portal/employer/reports', $spec));
        if ($res->status() === 422) {
            throw new AdminApiException('bad_report', 422, null, (string) $res->json('message'));
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        if ($res->status() === 409) {
            throw new AdminApiException('company_not_selected', 409);
        }
        $this->guard($res);

        return $res->json();
    }

    /** Set the password from an invite / reset link. Returns company + email, or null when the link is bad. */
    public function setPassword(string $token, string $password): ?array
    {
        $res = $this->send(fn (PendingRequest $http) => $http->post('/api/portal/employer/password/set', ['token' => $token, 'password' => $password]));
        if ($res->status() === 422) {
            return null;
        }
        $this->guard($res);

        return $res->json();
    }

    public function forgot(string $email, ?string $clientIp = null): void
    {
        $res = $this->send(fn (PendingRequest $http) => $http->withHeaders(array_filter(['X-Client-Ip' => $clientIp]))->post('/api/portal/employer/password/forgot', ['email' => $email]));
        if ($res->status() === 429) {
            throw new AdminApiException('throttled', 429);
        }
        $this->guard($res);
    }

    public function logout(string $token): void
    {
        try {
            $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->post('/api/portal/employer/logout'));
        } catch (AdminApiException $e) {
            // the local session is dropped anyway
        }
    }

    /** Current user + company, or null when the token is no longer valid (the portal then logs out). */
    public function me(string $token): ?array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->get('/api/portal/employer/me'));
        if ($res->status() === 401) {
            return null;
        }
        $this->guard($res);

        return $res->json();
    }

    /** @return bool false when the current password was wrong */
    public function changePassword(string $token, string $current, string $new): bool
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->patch('/api/portal/employer/me/password', ['current_password' => $current, 'password' => $new]));
        if ($res->status() === 422) {
            return false;
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        $this->guard($res);

        return true;
    }

    // ------------------------------------------------------------------ data

    public function dashboard(string $token): array
    {
        return $this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/dashboard'));
    }

    public function workers(string $token, array $filters): array
    {
        return $this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/workers', $filters));
    }

    /** Worker profile, or null when it is not this employer's worker. */
    public function worker(string $token, int $id): ?array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->get("/api/portal/employer/workers/{$id}"));
        if ($res->status() === 404) {
            return null;
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        $this->guard($res);

        return (array) $res->json('profile');
    }

    /** Document explorer root: folders (workers) with counts + company totals. */
    public function documents(string $token, array $filters): array
    {
        return $this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/documents', $filters));
    }

    public function searchDocuments(string $token, string $q, string $type = ''): array
    {
        return $this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/documents/search', array_filter(['q' => $q, 'type' => $type])));
    }

    /** Signed zip link for whole folders and/or single files; null when nothing of the company was selected. */
    public function zipSelection(string $token, array $labours, array $documents): ?array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->post('/api/portal/employer/documents/zip', ['labours' => array_values($labours), 'documents' => array_values($documents)]));
        if ($res->status() === 404) {
            return null;
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        $this->guard($res);

        return $res->json();
    }

    // ------------------------------------------------------------------ tickets

    public function tickets(string $token, array $filters): array
    {
        return $this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/tickets', $filters));
    }

    public function ticketsUnread(string $token): int
    {
        return (int) ($this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/tickets/unread'))['count'] ?? 0);
    }

    public function ticketMeta(string $token): array
    {
        return $this->authed($token, fn (PendingRequest $http) => $http->get('/api/portal/employer/tickets/meta'));
    }

    /**
     * @param  \Illuminate\Http\UploadedFile[]  $files
     * @return array{id:int, number:string}
     *
     * @throws AdminApiException bad_ticket (422 from the admin: unknown worker / invalid file)
     */
    public function createTicket(string $token, array $data, array $files): array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->withFiles($this->auth($http, $token), $files)->post('/api/portal/employer/tickets', $this->multipartFields(array_filter($data, fn ($v) => $v !== null && $v !== ''))), true);

        return $this->ticketResponse($res);
    }

    public function ticket(string $token, int $id): ?array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->get("/api/portal/employer/tickets/{$id}"));
        if ($res->status() === 404) {
            return null;
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        if ($res->status() === 409) {
            throw new AdminApiException('company_not_selected', 409);
        }
        $this->guard($res);

        return $res->json('ticket');
    }

    /** @throws AdminApiException ticket_closed */
    public function replyTicket(string $token, int $id, string $body, array $files): bool
    {
        $res = $this->send(fn (PendingRequest $http) => $this->withFiles($this->auth($http, $token), $files)->post("/api/portal/employer/tickets/{$id}/reply", ['body' => $body]), true);
        if ($res->status() === 404) {
            return false;
        }
        $this->ticketResponse($res);

        return true;
    }

    public function closeTicket(string $token, int $id): bool
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->post("/api/portal/employer/tickets/{$id}/close"));
        if ($res->status() === 404) {
            return false;
        }
        $this->ticketResponse($res);

        return true;
    }

    /** Multipart parts cannot hold arrays: labour_ids => [7, 8] becomes labour_ids[0] / labour_ids[1]. */
    private function multipartFields(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                foreach (array_values($value) as $i => $v) {
                    $out["{$key}[{$i}]"] = (string) $v;
                }
            } else {
                $out[$key] = (string) $value;
            }
        }

        return $out;
    }

    /** Attach uploaded files as files[]; attach() switches the request to multipart. */
    private function withFiles(PendingRequest $http, array $files): PendingRequest
    {
        foreach (array_values($files) as $i => $file) {
            if ($file instanceof \Illuminate\Http\UploadedFile && $file->isValid()) {
                $http = $http->attach("files[{$i}]", file_get_contents($file->getRealPath()), $file->getClientOriginalName());
            }
        }

        return $http;
    }

    private function ticketResponse(Response $res): array
    {
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        if ($res->status() === 409) {
            throw new AdminApiException($res->json('message') === 'ticket_closed' ? 'ticket_closed' : 'company_not_selected', 409);
        }
        if ($res->status() === 422) {
            throw new AdminApiException('bad_ticket', 422, null, (string) ($res->json('message') ?: ''));
        }
        if ($res->status() === 503 && $res->json('message') === 'tickets_not_ready') {
            throw new AdminApiException('not_migrated', 503);
        }
        $this->guard($res);

        return $res->json();
    }

    /** Signed zip link for the chosen document keys, or null when none belong to this worker. */
    public function zipLink(string $token, int $id, array $keys): ?array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->post("/api/portal/employer/workers/{$id}/zip", ['keys' => array_values($keys)]));
        if ($res->status() === 404) {
            return null;
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        $this->guard($res);

        return $res->json();
    }

    /** @return array{url:string, name:string, file_name:string, expires_at:string}|null */
    public function documentLink(string $token, int $id, string $key): ?array
    {
        $res = $this->send(fn (PendingRequest $http) => $this->auth($http, $token)->get("/api/portal/employer/workers/{$id}/documents/" . rawurlencode($key) . '/link'));
        if ($res->status() === 404) {
            return null;
        }
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        $this->guard($res);

        return $res->json();
    }

    // ------------------------------------------------------------------

    private function authed(string $token, callable $call): array
    {
        $res = $this->send(fn (PendingRequest $http) => $call($this->auth($http, $token)));
        if ($res->status() === 401) {
            throw new AdminApiException('session_expired', 401);
        }
        if ($res->status() === 409) {
            throw new AdminApiException('company_not_selected', 409);
        }
        if ($res->status() === 503 && in_array($res->json('message'), ['employer_portal_not_ready', 'tickets_not_ready'], true)) {
            throw new AdminApiException('not_migrated', 503);
        }
        if ($res->status() === 404 && ! $res->json('message')) {
            throw new AdminApiException('admin_outdated', 404, null, $this->baseUrl . ' ตอบ 404 (route ไม่มี)');
        }
        $this->guard($res);

        return $res->json();
    }

    private function auth(PendingRequest $http, string $token): PendingRequest
    {
        return $http->withHeaders(['X-Employer-Token' => $token, 'X-Client-Ip' => request()->ip()]);
    }

    /** $multipart: send form fields + attached files instead of a JSON body (asJson() would pin the Content-Type header). */
    private function send(callable $call, bool $multipart = false): Response
    {
        if (! $this->configured()) {
            throw new AdminApiException('not_configured', 503);
        }
        try {
            $base = Http::baseUrl($this->baseUrl)->acceptJson();
            $base = $multipart ? $base->asMultipart() : $base->asJson();

            return $call($base
                ->withHeaders(['X-Portal-Key' => $this->key])
                ->timeout($this->timeout)
                // Retry only network failures and 5xx: a 422 (wrong password) must not be sent twice.
                ->retry(2, 300, fn ($e) => $e instanceof ConnectionException || ($e instanceof RequestException && $e->response->serverError()), throw: false));
        } catch (ConnectionException $e) {
            report($e);
            throw new AdminApiException('unavailable', 503, $e, 'ต่อ ' . $this->baseUrl . ' ไม่ได้: ' . $e->getMessage());
        }
    }

    private function guard(Response $res): void
    {
        if ($res->successful()) {
            return;
        }
        logger()->error('Admin API error', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);
        throw new AdminApiException($res->status() === 401 ? 'bad_key' : 'unavailable', 503, null, $this->baseUrl . ' ตอบ HTTP ' . $res->status() . ' ' . mb_substr(preg_replace('/\s+/', ' ', strip_tags($res->body())), 0, 160));
    }
}
