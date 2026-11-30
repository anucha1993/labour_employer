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
            $f = [
                'q' => trim((string) $request->query('q', '')),
                'status' => in_array($request->query('status'), ['job', 'resign', 'escape', 'all'], true) ? $request->query('status') : 'job',
                'expiring' => isset(self::TYPE_LABELS[$request->query('expiring', '')]) ? $request->query('expiring') : '',
                'within' => (int) $request->query('within', 0) ?: '',
                'expired' => isset(self::TYPE_LABELS[$request->query('expired', '')]) ? $request->query('expired') : '',
                'sort' => isset(self::SORTS[$request->query('sort', '')]) ? $request->query('sort') : 'name',
                'dir' => $request->query('dir') === 'desc' ? 'desc' : 'asc',
                'page' => max(1, (int) $request->query('page', 1)),
                'per_page' => in_array((int) $request->query('per_page'), [25, 50, 100], true) ? (int) $request->query('per_page') : 25,
            ];
            $list = $this->api->workers($this->employer->token(), array_filter($f, fn ($v) => $v !== '' && $v !== null));

            return view('workers.index', ['list' => $list, 'f' => $f, 'types' => self::TYPE_LABELS, 'sorts' => self::SORTS]);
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

    public function report(Request $request)
    {
        $data = $request->validate([
            'type' => ['required', 'string', 'max:20'],
            'format' => ['required', 'in:xlsx,pdf'],
            'status' => ['nullable', 'string', 'max:10'],
            'doc' => ['nullable', 'string', 'max:10'],
            'within' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        return $this->guarded(function () use ($data) {
            $r = $this->api->report($this->employer->token(), array_filter($data, fn ($v) => $v !== null && $v !== ''));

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
