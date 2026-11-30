<?php

namespace App\Http\Controllers;

use App\Services\AdminApi;
use App\Services\AdminApiException;
use App\Services\EmployerSession;
use Illuminate\Http\Request;

/** Dashboard, worker list / detail, documents and the employer's own account. */
class PortalController extends Controller
{
    public const TYPE_LABELS = ['visa' => 'วีซ่า', 'passport' => 'หนังสือเดินทาง', 'work' => 'ใบอนุญาตทำงาน', 'ninety' => 'รายงานตัว 90 วัน'];
    public const SORTS = ['name' => 'ชื่อ', 'visa_end' => 'วันหมดอายุวีซ่า', 'passport_end' => 'วันหมดอายุพาสปอร์ต', 'work_end' => 'วันหมดอายุใบอนุญาต', 'ninety_end' => 'วันรายงานตัว 90 วัน', 'job_start' => 'วันเริ่มงาน'];

    public function __construct(private readonly AdminApi $api, private readonly EmployerSession $employer)
    {
    }

    public function dashboard()
    {
        return $this->guarded(function () {
            $d = $this->api->dashboard($this->employer->token());

            return view('dashboard', ['d' => $d, 'types' => self::TYPE_LABELS]);
        });
    }

    public function workers(Request $request)
    {
        return $this->guarded(function () use ($request) {
            $docOpt = fn ($v) => $v === 'all' || isset(self::TYPE_LABELS[$v]) ? $v : '';
            $f = [
                'q' => trim((string) $request->query('q', '')),
                'status' => in_array($request->query('status'), ['job', 'resign', 'escape', 'all'], true) ? $request->query('status') : 'job',
                'nationality' => array_values(array_filter((array) $request->query('nationality', []), fn ($v) => is_string($v) && $v !== '')),
                'sex' => in_array($request->query('sex'), ['male', 'female'], true) ? $request->query('sex') : '',
                'date_field' => preg_match('/^[a-z_]{1,30}$/', (string) $request->query('date_field', '')) ? $request->query('date_field') : '',
                'date_from' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date_from', '')) ? $request->query('date_from') : '',
                'date_to' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('date_to', '')) ? $request->query('date_to') : '',
                'expiring' => $docOpt((string) $request->query('expiring', '')),
                'within' => (int) $request->query('within', 0) ?: '',
                'expired' => $docOpt((string) $request->query('expired', '')),
                'sort' => isset(self::SORTS[$request->query('sort', '')]) ? $request->query('sort') : 'name',
                'dir' => $request->query('dir') === 'desc' ? 'desc' : 'asc',
                'page' => max(1, (int) $request->query('page', 1)),
                'per_page' => in_array((int) $request->query('per_page'), [25, 50, 100], true) ? (int) $request->query('per_page') : 25,
            ];
            $list = $this->api->workers($this->employer->token(), array_filter($f, fn ($v) => $v !== '' && $v !== null && $v !== []));
            $advanced = $f['nationality'] || $f['sex'] || ($f['date_field'] && ($f['date_from'] || $f['date_to'])) || $f['expired'] || $f['per_page'] !== 25;

            return view('workers.index', ['list' => $list, 'f' => $f, 'types' => self::TYPE_LABELS, 'sorts' => self::SORTS, 'advanced' => $advanced]);
        });
    }

    public function worker(int $id)
    {
        return $this->guarded(function () use ($id) {
            $p = $this->api->worker($this->employer->token(), $id);
            abort_unless($p, 404);

            return view('workers.show', ['p' => $p]);
        });
    }

    /** Redirect to the short-lived signed file URL on the admin domain. */
    public function document(int $id, string $key)
    {
        return $this->guarded(function () use ($id, $key) {
            $link = $this->api->documentLink($this->employer->token(), $id, $key);
            abort_unless($link, 404);

            return redirect()->away($link['url']);
        });
    }

    /** Staff view: pick (or switch) the company to look at. */
    public function companies(Request $request)
    {
        abort_unless($this->employer->isStaff(), 403);

        return $this->guarded(function () use ($request) {
            $q = trim((string) $request->query('q', ''));

            return view('companies', ['companies' => $this->api->companies($this->employer->token(), $q ?: null), 'q' => $q]);
        });
    }

    public function selectCompany(int $id)
    {
        abort_unless($this->employer->isStaff(), 403);

        return $this->guarded(function () use ($id) {
            $r = $this->api->selectCompany($this->employer->token(), $id);
            abort_unless($r, 404);
            $this->employer->refresh($r);

            return redirect()->route('dashboard')->with('success', 'กำลังดูข้อมูลในฐานะบริษัท ' . ($r['company']['name'] ?? ''));
        });
    }

    public function reports()
    {
        return $this->guarded(function () {
            $cat = $this->api->reportCatalog($this->employer->token());

            return view('reports', ['cat' => $cat]);
        });
    }

    /** The spec the builder posts: type/preset/title/format + filters + columns + sort. */
    private function reportSpec(Request $request): array
    {
        $data = $request->validate([
            'type' => ['nullable', 'string', 'max:20'],
            'preset' => ['nullable', 'string', 'max:20'],
            'title' => ['nullable', 'string', 'max:80'],
            'format' => ['nullable', 'in:xlsx,pdf'],
            'filters' => ['nullable', 'array'],
            'columns' => ['nullable', 'array'],
            'columns.*' => ['string', 'max:30'],
            'sort' => ['nullable', 'string', 'max:30'],
            'dir' => ['nullable', 'in:asc,desc'],
        ]);
        $filters = (array) ($data['filters'] ?? []);
        // empty selects mean "no filter"
        foreach (['sex', 'keyword', 'date_field', 'date_from', 'date_to'] as $k) {
            if (isset($filters[$k]) && $filters[$k] === '') {
                unset($filters[$k]);
            }
        }
        foreach (['expiring', 'expired'] as $k) {
            if (isset($filters[$k]) && (! is_array($filters[$k]) || ($filters[$k]['doc'] ?? '') === '')) {
                unset($filters[$k]);
            } elseif (isset($filters[$k]['within']) && $filters[$k]['within'] === '') {
                unset($filters[$k]['within']);
            }
        }
        $data['filters'] = $filters;

        return array_filter($data, fn ($v) => $v !== null && $v !== '');
    }

    public function reportCount(Request $request)
    {
        $spec = $this->reportSpec($request);
        try {
            return response()->json(['ok' => true, 'rows' => $this->api->reportCount($this->employer->token(), $spec)]);
        } catch (AdminApiException $e) {
            return response()->json(['ok' => false, 'message' => $e->userMessage()], 503);
        }
    }

    public function report(Request $request)
    {
        $spec = $this->reportSpec($request);

        return $this->guarded(function () use ($spec) {
            try {
                $r = $this->api->report($this->employer->token(), $spec);
            } catch (AdminApiException $e) {
                if ($e->reason === 'bad_report') {
                    return redirect()->route('reports')->with('error', $e->userMessage());
                }
                throw $e;
            }

            return redirect()->away($r['url']);
        });
    }

    public function updateProfile(Request $request)
    {
        abort_if($this->employer->isStaff(), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:150']], ['name.required' => 'กรุณากรอกชื่อ']);

        return $this->guarded(function () use ($data) {
            $r = $this->api->updateMe($this->employer->token(), $data['name']);
            $this->employer->refresh($r);

            return redirect()->route('account')->with('success', 'บันทึกชื่อแล้ว');
        });
    }

    public function twoFactor(Request $request)
    {
        abort_if($this->employer->isStaff(), 403);
        $data = $request->validate(['enabled' => ['required', 'boolean'], 'current_password' => ['required', 'string']], ['current_password.required' => 'กรุณากรอกรหัสผ่านปัจจุบันเพื่อยืนยัน']);

        return $this->guarded(function () use ($data) {
            try {
                $ok = $this->api->setTwoFactor($this->employer->token(), (bool) $data['enabled'], $data['current_password']);
            } catch (AdminApiException $e) {
                if ($e->reason === 'two_factor_required') {
                    return redirect()->route('account')->with('error', $e->userMessage());
                }
                throw $e;
            }
            if (! $ok) {
                return redirect()->route('account')->withErrors(['tfa_password' => 'รหัสผ่านปัจจุบันไม่ถูกต้อง']);
            }

            return redirect()->route('account')->with('success', $data['enabled'] ? 'เปิดยืนยันตัวตน 2 ขั้นแล้ว ครั้งต่อไปที่เข้าสู่ระบบจะต้องกรอกรหัสจากอีเมล' : 'ปิดยืนยันตัวตน 2 ขั้นแล้ว');
        });
    }

    /** Document explorer: one folder per worker. */
    public function documents(Request $request)
    {
        return $this->guarded(function () use ($request) {
            $f = [
                'q' => trim((string) $request->query('q', '')),
                'status' => in_array($request->query('status'), ['job', 'resign', 'escape', 'all'], true) ? $request->query('status') : 'all',
                'only_files' => $request->boolean('only_files') ? 1 : '',
                'sort' => $request->query('sort') === 'files' ? 'files' : 'name',
                'page' => max(1, (int) $request->query('page', 1)),
            ];
            $d = $this->api->documents($this->employer->token(), array_filter($f, fn ($v) => $v !== '' && $v !== null));

            return view('documents.index', ['d' => $d, 'f' => $f]);
        });
    }

    public function searchDocuments(Request $request)
    {
        return $this->guarded(function () use ($request) {
            $q = trim((string) $request->query('q', ''));
            $type = trim((string) $request->query('type', ''));
            $r = $this->api->searchDocuments($this->employer->token(), $q, $type);
            $root = $this->api->documents($this->employer->token(), ['per_page' => 1]);

            return view('documents.search', ['r' => $r, 'q' => $q, 'type' => $type, 'types' => $root['stats']['types'] ?? [], 'zipMaxFiles' => $root['zip_max_files'] ?? 500, 'zipMaxBytes' => $root['zip_max_bytes'] ?? 1073741824]);
        });
    }

    /** One worker's folder: the file list straight away (the profile stays at /workers/{id}). */
    public function folder(int $id)
    {
        return $this->guarded(function () use ($id) {
            $p = $this->api->worker($this->employer->token(), $id);
            abort_unless($p, 404);

            return view('documents.folder', ['p' => $p, 'zipMaxFiles' => 500, 'zipMaxBytes' => 1073741824]);
        });
    }

    /** Folders / files picked in the explorer as one zip. */
    public function zipSelection(Request $request)
    {
        $data = $request->validate(['labours' => ['nullable', 'array', 'max:500'], 'labours.*' => ['integer'], 'documents' => ['nullable', 'array', 'max:500'], 'documents.*' => ['integer']]);
        if (empty($data['labours']) && empty($data['documents'])) {
            return redirect()->route('documents')->with('error', 'กรุณาเลือกโฟลเดอร์หรือไฟล์อย่างน้อย 1 รายการ');
        }

        return $this->guarded(function () use ($data) {
            $link = $this->api->zipSelection($this->employer->token(), $data['labours'] ?? [], $data['documents'] ?? []);
            if (! $link) {
                return redirect()->route('documents')->with('error', 'ไม่พบรายการที่เลือก');
            }

            return redirect()->away($link['url']);
        });
    }

    /** Chosen files of one worker as a zip: the admin streams it from a signed link. */
    public function zip(Request $request, int $id)
    {
        $data = $request->validate(['keys' => ['required', 'array', 'min:1', 'max:200'], 'keys.*' => ['string', 'max:60']], ['keys.required' => 'กรุณาเลือกไฟล์อย่างน้อย 1 ไฟล์']);

        return $this->guarded(function () use ($id, $data) {
            $link = $this->api->zipLink($this->employer->token(), $id, $data['keys']);
            if (! $link) {
                return redirect()->route('workers.show', $id)->with('error', 'ไม่พบไฟล์ที่เลือก');
            }

            return redirect()->away($link['url']);
        });
    }

    public function account()
    {
        return $this->guarded(function () {
            $me = $this->api->me($this->employer->token());
            if (! $me) {
                throw new AdminApiException('session_expired', 401);
            }
            $this->employer->refresh($me);

            return view('account', ['me' => $me, 'isStaff' => $this->employer->isStaff()]);
        });
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:200', 'confirmed'],
        ], [
            'current_password.required' => 'กรุณากรอกรหัสผ่านปัจจุบัน',
            'password.required' => 'กรุณากรอกรหัสผ่านใหม่',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'ยืนยันรหัสผ่านไม่ตรงกัน',
        ]);

        return $this->guarded(function () use ($data) {
            if (! $this->api->changePassword($this->employer->token(), $data['current_password'], $data['password'])) {
                return back()->withErrors(['current_password' => 'รหัสผ่านปัจจุบันไม่ถูกต้อง']);
            }

            return redirect()->route('account')->with('success', 'เปลี่ยนรหัสผ่านแล้ว อุปกรณ์อื่นที่เคยเข้าสู่ระบบถูกออกจากระบบ');
        });
    }

    /** Expired / revoked token → back to login; admin unreachable → friendly page. */
    private function guarded(callable $fn)
    {
        try {
            return $fn();
        } catch (AdminApiException $e) {
            if ($e->reason === 'session_expired') {
                $this->employer->logout();

                return redirect()->route('login')->with('error', $e->userMessage());
            }
            if ($e->reason === 'company_not_selected') {
                return redirect()->route('companies')->with('info', $e->userMessage());
            }

            return response()->view('unavailable', ['message' => $e->userMessage()], 503);
        }
    }
}
