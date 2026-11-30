<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Employer portal pages with the admin API faked.
 */
class EmployerPortalTest extends TestCase
{
    private const ADMIN = 'https://admin.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.admin.url' => self::ADMIN, 'services.admin.key' => 'secret-key']);
    }

    protected function loginResponse(): array
    {
        return ['ok' => true, 'token' => 'tok-123', 'expires_at' => now()->addHours(12)->toIso8601String(),
            'user' => ['id' => 1, 'name' => 'คุณสมศรี', 'email' => 'hr@saenglin.test', 'role' => 'owner', 'role_label' => 'เจ้าของ / ผู้จัดการ', 'locale' => 'th', 'last_login_at' => null],
            'company' => ['id' => 1, 'name' => 'แสงลินฟู้ดส์', 'name_en' => 'Saeng Lin Foods', 'type' => '', 'tax' => '', 'phone' => '', 'email' => '', 'contact_sale' => '']];
    }

    protected function dashboard(): array
    {
        $lbl = fn ($th) => ['th' => $th, 'en' => $th];

        return ['ok' => true, 'company' => $this->loginResponse()['company'],
            'summary' => ['total' => 12, 'job' => 10, 'resign' => 1, 'escape' => 1, 'joined_30' => 2],
            'expiring' => ['visa' => ['label' => $lbl('วีซ่า'), 'within_days' => 90, 'count' => 3], 'passport' => ['label' => $lbl('หนังสือเดินทาง'), 'within_days' => 90, 'count' => 0], 'work' => ['label' => $lbl('ใบอนุญาตทำงาน'), 'within_days' => 30, 'count' => 1], 'ninety' => ['label' => $lbl('รายงานตัว 90 วัน'), 'within_days' => 15, 'count' => 2]],
            'expiring_total' => 6,
            'overdue' => ['visa' => ['label' => $lbl('วีซ่า'), 'count' => 1], 'passport' => ['label' => $lbl('หนังสือเดินทาง'), 'count' => 0], 'work' => ['label' => $lbl('ใบอนุญาตทำงาน'), 'count' => 0], 'ninety' => ['label' => $lbl('รายงานตัว 90 วัน'), 'count' => 0]],
            'overdue_total' => 1,
            'timeline' => ['keys' => ['2026-12', '2027-01', '2027-02', '2027-03', '2027-04', '2027-05'], 'labels' => ['ธ.ค. 69', 'ม.ค. 70', 'ก.พ. 70', 'มี.ค. 70', 'เม.ย. 70', 'พ.ค. 70'], 'series' => ['visa' => [1, 0, 2, 0, 0, 0], 'passport' => [0, 0, 0, 0, 0, 0], 'work' => [0, 1, 0, 0, 0, 0], 'ninety' => [2, 0, 0, 0, 0, 0]], 'totals' => [3, 1, 2, 0, 0, 0], 'peak' => 3],
            'generated_at' => '2026-11-30T10:00:00+07:00'];
    }

    protected function workerRow(): array
    {
        $d = fn ($date, $days, $level) => ['date' => $date, 'text' => $date ? date('d/m/Y', strtotime($date)) : '-', 'days_left' => $days, 'level' => $level];

        return ['id' => 7, 'full_name' => 'Mr MYO MIN AUNG', 'name' => 'MYO MIN AUNG', 'passport_number' => 'AA1234567', 'nationality' => 'myanmar', 'nationality_th' => 'พม่า', 'sex' => 'male', 'sex_label' => 'ชาย',
            'status' => ['job' => 'job', 'label_th' => 'ทำงาน', 'label_en' => 'Employed'], 'job_date_start' => '2025-01-15', 'job_date_start_text' => '15/01/2025',
            'passport' => $d('2026-11-01', -29, 'expired'), 'visa' => $d('2026-12-20', 20, 'warning'), 'work_permit' => ['number' => 'WP-1'] + $d('2027-02-10', 72, 'ok'), 'ninety_day' => $d('2026-12-05', 5, 'critical'), 'photo_url' => null];
    }

    protected function profile(): array
    {
        $sec = fn ($end, $days, $level) => ['date_start' => null, 'date_start_text' => '-', 'date_end' => $end, 'date_end_text' => $end ? date('d/m/Y', strtotime($end)) : '-', 'days_left' => $days, 'level' => $level, 'warn_days' => 30];

        return ['id' => 7, 'passport_number' => 'AA1234567', 'prefix' => 'Mr', 'name' => 'MYO MIN AUNG', 'full_name' => 'Mr MYO MIN AUNG', 'sex' => 'male', 'sex_label' => 'ชาย', 'birthday' => '1997-12-06', 'birthday_text' => '06/12/1997', 'age_text' => '28 ปี 11 เดือน', 'labour_number' => 'L-1',
            'nationality' => ['code' => 'myanmar', 'name_th' => 'พม่า', 'name_en' => 'Myanmar'],
            'status' => ['enabled' => true, 'job' => 'job', 'active' => true, 'label_th' => 'ทำงาน', 'label_en' => 'Employed', 'job_date_start' => '2025-01-15', 'job_date_start_text' => '15/01/2025', 'resign_date' => null, 'escape_date' => null],
            'employer' => ['id' => 1, 'name' => 'แสงลินฟู้ดส์'],
            'passport' => ['number' => 'AA1234567'] + $sec('2026-11-01', -29, 'expired'),
            'visa' => ['number' => 'V-1', 'date_in' => null, 'date_in_text' => '-'] + $sec('2026-12-20', 20, 'warning'),
            'work_permit' => ['number' => 'WP-1', 'labour_number' => ''] + $sec('2027-02-10', 72, 'ok'),
            'ninety_day' => ['tm_number' => ''] + $sec('2026-12-05', 5, 'critical'),
            'alerts' => [['type' => 'ninety_day', 'label_th' => 'รายงานตัว 90 วัน', 'label_en' => '90-Day Report', 'date_end' => '2026-12-05', 'date_end_text' => '05/12/2026', 'days_left' => 5, 'level' => 'critical']],
            'photo_url' => null,
            'documents' => [['key' => '12', 'name' => 'Passport', 'file_name' => 'AA1234567_Passport.pdf', 'ext' => 'pdf', 'is_image' => false, 'size' => 120000, 'size_text' => '117 KB', 'updated_at' => null, 'preview_url' => self::ADMIN . '/portal-file/7/12?signature=pv']],
            'generated_at' => '2026-11-30T10:00:00+07:00'];
    }

    protected function fakeAll(array $overrides = []): void
    {
        Http::fake(array_replace([
            self::ADMIN . '/api/portal/employer/login' => Http::response($this->loginResponse()),
            self::ADMIN . '/api/portal/employer/dashboard' => Http::response($this->dashboard()),
            self::ADMIN . '/api/portal/employer/tickets/unread' => Http::response(['ok' => true, 'count' => 0]),
            self::ADMIN . '/api/portal/employer/workers?*' => Http::response(['ok' => true, 'total' => 1, 'page' => 1, 'per_page' => 25, 'last_page' => 1, 'thresholds' => ['visa' => 90, 'passport' => 90, 'work' => 30, 'ninety' => 15], 'facets' => ['nationalities' => [['code' => 'myanmar', 'name' => 'พม่า', 'count' => 9], ['code' => 'lao', 'name' => 'ลาว', 'count' => 2]], 'status_counts' => ['job' => 10, 'resign' => 1, 'escape' => 0, 'all' => 11], 'date_fields' => ['visa_end' => 'วันหมดอายุวีซ่า', 'job_start' => 'วันที่เริ่มงาน']], 'workers' => [$this->workerRow()]]),
            self::ADMIN . '/api/portal/employer/workers/7/documents/12/link' => Http::response(['ok' => true, 'key' => '12', 'name' => 'Passport', 'file_name' => 'x.pdf', 'url' => self::ADMIN . '/portal-file/7/12?signature=abc', 'expires_at' => '2026-11-30T10:15:00+07:00']),
            self::ADMIN . '/api/portal/employer/workers/7/documents/nope/link' => Http::response(['message' => 'document_not_found'], 404),
            self::ADMIN . '/api/portal/employer/workers/7/zip' => Http::sequence()->push(['ok' => true, 'url' => self::ADMIN . '/portal-zip/7?keys=12&signature=abc', 'files' => 1, 'file_name' => 'x.zip', 'expires_at' => '2026-11-30T10:15:00+07:00'])->push(['message' => 'document_not_found'], 404),
            self::ADMIN . '/api/portal/employer/workers/7' => Http::response(['ok' => true, 'profile' => $this->profile()]),
            self::ADMIN . '/api/portal/employer/workers/8' => Http::response(['message' => 'worker_not_found'], 404),
            self::ADMIN . '/api/portal/employer/me' => Http::response(['ok' => true, 'user' => $this->loginResponse()['user'], 'company' => $this->loginResponse()['company']]),
            self::ADMIN . '/api/portal/employer/me/password' => Http::sequence()->push(['ok' => true])->push(['message' => 'current_password_wrong'], 422),
            self::ADMIN . '/api/portal/employer/logout' => Http::response(['ok' => true]),
            self::ADMIN . '/api/portal/employer/password/forgot' => Http::response(['ok' => true]),
            self::ADMIN . '/api/portal/employer/password/set' => Http::sequence()->push(['ok' => true, 'email' => 'hr@saenglin.test', 'company' => ['name' => 'แสงลินฟู้ดส์']])->push(['message' => 'link_invalid'], 422),
        ], $overrides));
    }

    protected function login(): void
    {
        $this->post('/login', ['email' => 'HR@SaengLin.test', 'password' => 'Secret123!'])->assertRedirect();
    }

    public function test_guest_pages_and_login_errors()
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/workers')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('เข้าสู่ระบบนายจ้าง')->assertSee('ลืมรหัสผ่าน');
        $this->get('/password/forgot')->assertOk()->assertSee('ส่งลิงก์ตั้งรหัสผ่านใหม่');
        $this->get('/password/set/abc123')->assertOk()->assertSee('ตั้งรหัสผ่าน');

        // Http::fake() keeps the first stub per URL, so the admin answers are scripted as one sequence.
        Http::fake([self::ADMIN . '/api/portal/employer/login' => Http::sequence()
            ->push(['message' => 'invalid_credentials'], 422)
            ->push(['message' => 'account_locked'], 423)
            ->push(['message' => 'password_not_set'], 422)
            ->push($this->loginResponse())]);
        $this->from('/login')->post('/login', ['email' => 'x@y.test', 'password' => 'bad'])->assertRedirect('/login')->assertSessionHasErrors(['email' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง']);
        $this->from('/login')->post('/login', ['email' => 'x@y.test', 'password' => 'bad'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('ล็อกชั่วคราว', session('errors')->first('email'));
        $this->from('/login')->post('/login', ['email' => 'x@y.test', 'password' => 'bad'])->assertSessionHasErrors('email');
        $this->assertStringContainsString('ยังไม่ได้ตั้งรหัสผ่าน', session('errors')->first('email'));

        // the shared key is sent, the browser's IP is forwarded, the e-mail is lower-cased
        $this->post('/login', ['email' => 'HR@SaengLin.test', 'password' => 'Secret123!'])->assertRedirect('/workers'); // intended page from the guest redirect above
        Http::assertSent(fn ($r) => $r->hasHeader('X-Portal-Key', 'secret-key') && $r->hasHeader('X-Client-Ip') && $r['email'] === 'hr@saenglin.test');
    }

    public function test_dashboard_workers_detail_documents_and_account()
    {
        $this->fakeAll();
        $this->login();

        $this->get('/login')->assertRedirect('/'); // already in

        $this->get('/')->assertOk()->assertSee('แสงลินฟู้ดส์')->assertSee('กำลังทำงาน')->assertSee('เอกสารใกล้หมดอายุ')->assertSee('id="chTimeline"', false)->assertSee('expiring=visa&amp;within=90', false);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/employer/dashboard') && $r->hasHeader('X-Employer-Token', 'tok-123'));

        $res = $this->get('/workers?expiring=visa&within=30&sort=visa_end&dir=desc')->assertOk();
        $res->assertSee('Mr MYO MIN AUNG')->assertSee('AA1234567')->assertSee('หมดอายุแล้ว 29 วัน')->assertSee('เหลือ 20 วัน')->assertSee('วีซ่าใกล้หมดอายุภายใน 30 วัน');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/employer/workers?') && str_contains($r->url(), 'expiring=visa') && str_contains($r->url(), 'within=30') && str_contains($r->url(), 'sort=visa_end') && str_contains($r->url(), 'status=job'));

        // advanced filters: forwarded to the admin, shown as chips, and exportable as the same report spec
        $res = $this->get('/workers?status=all&nationality[]=lao&sex=female&date_field=job_start&date_from=2025-01-01&date_to=2025-12-31&expired=all&per_page=50&sort=job_start&dir=desc')->assertOk();
        $res->assertSee('สัญชาติ: ลาว')->assertSee('เพศ: หญิง')->assertSee('หมดอายุแล้ว: ทุกประเภท')->assertSee('วันที่เริ่มงาน 01/01/2025 – 31/12/2025')->assertSee('ทำงานอยู่ <span class="text-3 small">(10)</span>', false)
            ->assertSee('name="filters[nationality][0]" value="lao"', false)->assertSee('name="filters[expired][doc]" value="all"', false)->assertSee('name="sort" value="job_start"', false)->assertSee('Excel จากเงื่อนไขนี้');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/employer/workers?') && str_contains(urldecode($r->url()), 'nationality[0]=lao') && str_contains($r->url(), 'sex=female') && str_contains($r->url(), 'expired=all') && str_contains($r->url(), 'per_page=50') && str_contains($r->url(), 'date_field=job_start'));

        $this->get('/workers/7')->assertOk()->assertSee('Mr MYO MIN AUNG')->assertSee('ต้องดำเนินการ')->assertSee('AA1234567_Passport.pdf')->assertSee('อายุงาน')->assertSee('รหัสพนักงานที่นายจ้าง')->assertSee('เลขที่ ตม.')->assertDontSee('TOP MANPOWER');
        $this->get('/workers/8')->assertNotFound();

        $this->get('/workers/7/documents/12')->assertRedirect(self::ADMIN . '/portal-file/7/12?signature=abc');
        $this->get('/workers/7')->assertSee('name="keys[]" value="12"', false)->assertSee('ดาวน์โหลด zip');
        $this->post('/workers/7/zip', ['keys' => ['12']])->assertRedirect(self::ADMIN . '/portal-zip/7?keys=12&signature=abc');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/workers/7/zip') && $r['keys'] === ['12']);
        $this->from('/workers/7')->post('/workers/7/zip', ['keys' => ['nope']])->assertRedirect('/workers/7');
        $this->assertStringContainsString('ไม่พบไฟล์', session('error'));
        $this->from('/workers/7')->post('/workers/7/zip', [])->assertSessionHasErrors('keys');
        $this->get('/workers/7/documents/nope')->assertNotFound();

        $this->get('/account')->assertOk()->assertSee('hr@saenglin.test')->assertSee('เปลี่ยนรหัสผ่าน');
        $this->post('/account/password', ['current_password' => 'Secret123!', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertRedirect('/account');
        $this->from('/account')->post('/account/password', ['current_password' => 'bad', 'password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertSessionHasErrors('current_password');

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/')->assertRedirect('/login');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/employer/logout'));
    }

    public function test_expired_token_sends_the_employer_back_to_login()
    {
        $this->fakeAll(['https://admin.test/api/portal/employer/dashboard' => Http::response(['message' => 'unauthenticated'], 401)]);
        $this->login();
        $this->get('/')->assertRedirect('/login');
        $this->assertStringContainsString('หมดเวลาการใช้งาน', session('error'));
        $this->get('/workers')->assertRedirect('/login');
    }

    public function test_an_admin_outage_shows_a_friendly_page()
    {
        $this->fakeAll(['https://admin.test/api/portal/employer/dashboard' => Http::response('boom', 500)]);
        $this->login();
        $this->get('/')->assertStatus(503)->assertSee('ไม่สามารถเชื่อมต่อ');
    }

    public function test_staff_view_logs_in_with_the_admin_account_and_picks_a_company()
    {
        $staffUser = ['id' => 0, 'name' => 'Master One', 'email' => 'master@test.local', 'role' => 'staff_view', 'role_label' => 'เจ้าหน้าที่ The Importer 168 (ผู้ดูแลระบบสูงสุด)', 'is_staff' => true, 'locale' => 'th', 'last_login_at' => null];
        $company = $this->loginResponse()['company'];
        Http::fake([
            self::ADMIN . '/api/portal/employer/staff-login' => Http::sequence()
                ->push(['message' => 'not_allowed'], 403)
                ->push(['ok' => true, 'token' => 'staff-tok', 'expires_at' => now()->addHours(12)->toIso8601String(), 'user' => $staffUser, 'company' => null]),
            self::ADMIN . '/api/portal/employer/companies*' => Http::response(['ok' => true, 'companies' => [
                ['id' => 1, 'name' => 'แสงลินฟู้ดส์', 'name_en' => 'Saeng Lin Foods', 'status' => 'enable', 'working' => 10, 'total' => 12],
                ['id' => 2, 'name' => 'บริษัท บี จำกัด', 'name_en' => '', 'status' => 'disable', 'working' => 0, 'total' => 3],
            ]]),
            self::ADMIN . '/api/portal/employer/company' => Http::sequence()
                ->push(['message' => 'company_not_found'], 404)
                ->push(['ok' => true, 'user' => $staffUser, 'company' => $company]),
            self::ADMIN . '/api/portal/employer/dashboard' => Http::response($this->dashboard()),
        ]);

        $this->get('/staff/login')->assertOk()->assertSee('มุมมองนายจ้าง (เจ้าหน้าที่)');
        $this->get('/login')->assertSee('เจ้าหน้าที่ The Importer 168 เข้าที่นี่');

        // a plain member is refused with a clear message
        $this->from('/staff/login')->post('/staff/login', ['email' => 'member@test.local', 'password' => 'x'])->assertRedirect('/staff/login')->assertInvalid(['email' => 'ไม่มีสิทธิ์ใช้มุมมองนายจ้าง']);

        // MasterAdmin lands on the company picker; data pages bounce there until a company is chosen
        $this->post('/staff/login', ['email' => 'master@test.local', 'password' => 'MasterPass1'])->assertRedirect('/companies');
        $this->get('/')->assertRedirect('/companies');
        $this->get('/workers')->assertRedirect('/companies');
        $this->get('/companies?q=' . urlencode('แสง'))->assertOk()->assertSee('แสงลินฟู้ดส์')->assertSee('บริษัท บี จำกัด')->assertSee('ยังไม่ได้เลือกบริษัท')->assertSee('มุมมองเจ้าหน้าที่');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/employer/companies') && $r->hasHeader('X-Employer-Token', 'staff-tok'));

        // unknown company -> 404; a real one -> dashboard scoped to it, ribbon names the staff member
        $this->post('/companies/999')->assertNotFound();
        $this->post('/companies/1')->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('กำลังดูในฐานะบริษัท แสงลินฟู้ดส์')->assertSee('เปลี่ยนบริษัท')->assertSee('Master One')->assertSee('บัญชีของฉัน');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/employer/company') && $r['company_id'] === 1);

        // employers (not staff) cannot open the picker
        $this->post('/logout');
        $this->fakeAll();
        $this->login();
        $this->get('/companies')->assertForbidden();
    }

    public function test_two_step_login_asks_for_the_e_mailed_code()
    {
        Http::fake([
            self::ADMIN . '/api/portal/employer/login' => Http::response(['ok' => true, 'two_factor' => true, 'challenge' => 'ch-1', 'expires_at' => now()->addMinutes(10)->toIso8601String(), 'email_hint' => 'hr*@saenglin.test']),
            self::ADMIN . '/api/portal/employer/login/verify' => Http::sequence()->push(['message' => 'otp_invalid'], 422)->push($this->loginResponse()),
            self::ADMIN . '/api/portal/employer/login/resend' => Http::response(['ok' => true]),
            self::ADMIN . '/api/portal/employer/dashboard' => Http::response($this->dashboard()),
        ]);
        $this->get('/login/verify')->assertRedirect('/login'); // nothing pending
        $this->post('/login', ['email' => 'hr@saenglin.test', 'password' => 'Secret123!'])->assertRedirect('/login/verify');
        $this->get('/')->assertRedirect('/login'); // not logged in yet
        $this->get('/login/verify')->assertOk()->assertSee('hr*@saenglin.test')->assertSee('ส่งรหัสใหม่');
        $this->from('/login/verify')->post('/login/verify', ['code' => '000000'])->assertRedirect('/login/verify')->assertInvalid(['code' => 'รหัสยืนยันไม่ถูกต้อง']);
        $this->post('/login/resend')->assertRedirect();
        $this->assertStringContainsString('ส่งรหัสใหม่', session('success'));
        $this->post('/login/verify', ['code' => '123456'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('แสงลินฟู้ดส์');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/login/verify') && $r['challenge'] === 'ch-1' && $r['code'] === '123456');
    }

    public function test_report_builder_presets_live_count_and_download_redirect()
    {
        $this->fakeAll([
            self::ADMIN . '/api/portal/employer/reports/count' => Http::response(['ok' => true, 'rows' => 7, 'max_rows' => 5000]),
            self::ADMIN . '/api/portal/employer/reports' => Http::sequence()
                ->push(['ok' => true,
                    'presets' => [['key' => 'workers', 'label' => 'รายชื่อแรงงานที่ทำงานอยู่', 'desc' => 'x', 'spec' => ['filters' => ['status' => ['job']], 'columns' => ['no', 'fullname'], 'sort' => 'fullname', 'dir' => 'asc']], ['key' => 'monthly', 'label' => 'สรุปกำลังคนรายเดือน', 'desc' => 'y', 'spec' => ['type' => 'monthly']]],
                    'filters' => ['statuses' => ['job' => 'ทำงานอยู่', 'resign' => 'ลาออก', 'escape' => 'หลบหนี'], 'sexes' => ['male' => 'ชาย', 'female' => 'หญิง'], 'nationalities' => [['code' => 'myanmar', 'name' => 'พม่า', 'count' => 9]], 'date_fields' => ['visa_end' => 'วันหมดอายุวีซ่า'], 'docs' => ['visa' => 'วีซ่า'], 'thresholds' => ['visa' => 90, 'passport' => 90, 'work' => 30, 'ninety' => 15]],
                    'columns' => [['key' => 'no', 'label' => 'ลำดับ'], ['key' => 'fullname', 'label' => 'ชื่อ-สกุล'], ['key' => 'tenure', 'label' => 'อายุงาน']],
                    'default_columns' => ['no', 'fullname'], 'sorts' => ['fullname' => 'ชื่อ-สกุล', 'visa_end' => 'วันหมดอายุวีซ่า'], 'formats' => ['xlsx' => 'Excel', 'pdf' => 'PDF'], 'max_rows' => 5000])
                ->push(['ok' => true, 'type' => 'custom', 'format' => 'pdf', 'title' => 'x', 'rows' => 7, 'truncated' => false, 'file_name' => 'custom.pdf', 'url' => self::ADMIN . '/portal-report/custom_1.pdf?signature=abc', 'expires_at' => now()->addMinutes(15)->toIso8601String()])
                ->push(['message' => 'unknown_format'], 422),
        ]);
        $this->login();
        $this->get('/reports')->assertOk()->assertSee('รายชื่อแรงงานที่ทำงานอยู่')->assertSee('สรุปกำลังคนรายเดือน')->assertSee('พม่า')->assertSee('อายุงาน')->assertSee('id="rptForm"', false);

        // live count: empty selects are dropped before reaching the admin
        $this->postJson('/reports/count', ['filters' => ['status' => ['job'], 'sex' => '', 'expiring' => ['doc' => '', 'within' => ''], 'keyword' => 'ZIN']])->assertOk()->assertJsonPath('rows', 7);
        Http::assertSent(fn ($r) => str_contains($r->url(), '/reports/count') && $r['filters']['status'] === ['job'] && ! isset($r['filters']['sex']) && ! isset($r['filters']['expiring']) && $r['filters']['keyword'] === 'ZIN');

        // download: the spec is forwarded and the browser is sent to the signed link
        $this->post('/reports', ['format' => 'pdf', 'title' => 'ของฉัน', 'filters' => ['status' => ['job', 'resign'], 'nationality' => ['myanmar'], 'expiring' => ['doc' => 'visa', 'within' => '60']], 'columns' => ['no', 'fullname', 'tenure'], 'sort' => 'visa_end', 'dir' => 'desc'])
            ->assertRedirect(self::ADMIN . '/portal-report/custom_1.pdf?signature=abc');
        Http::assertSent(fn ($r) => $r->method() === 'POST' && str_ends_with($r->url(), '/employer/reports') && $r['format'] === 'pdf' && $r['columns'] === ['no', 'fullname', 'tenure'] && $r['filters']['expiring']['within'] === '60' && $r['sort'] === 'visa_end');
        $this->from('/reports')->post('/reports', ['format' => 'xlsx'])->assertRedirect('/reports');
        $this->assertStringContainsString('เงื่อนไขรายงานไม่ถูกต้อง', session('error'));
        $this->from('/reports')->post('/reports', ['format' => 'docx'])->assertSessionHasErrors('format');
    }

    public function test_document_explorer_folders_search_and_multi_zip()
    {
        $folder = fn ($id, $name, $files) => ['id' => $id, 'full_name' => 'Mr ' . $name, 'name' => $name, 'passport_number' => 'AA' . $id, 'status' => ['job' => 'job', 'label_th' => 'ทำงาน'], 'files' => $files, 'bytes' => $files * 1000, 'bytes_text' => $files . ' KB', 'photo_url' => null];
        $root = ['ok' => true, 'total' => 2, 'page' => 1, 'per_page' => 60, 'last_page' => 1, 'stats' => ['workers' => 2, 'files' => 3, 'bytes' => 3000, 'bytes_text' => '3 KB', 'types' => [['name' => 'Passport', 'count' => 2], ['name' => 'Visa', 'count' => 1]]], 'zip_max_files' => 500, 'zip_max_bytes' => 1073741824, 'folders' => [$folder(7, 'MYO MIN AUNG', 2), $folder(8, 'ZIN MAR', 1)]];
        $this->fakeAll([
            self::ADMIN . '/api/portal/employer/documents?*' => Http::response($root),
            self::ADMIN . '/api/portal/employer/documents' => Http::response($root),
            self::ADMIN . '/api/portal/employer/documents/search?*' => Http::response(['ok' => true, 'total' => 1, 'files' => [['key' => '12', 'id' => 12, 'name' => 'Visa', 'file_name' => 'AA7_Visa.pdf', 'ext' => 'pdf', 'is_image' => false, 'size' => 1000, 'size_text' => '1 KB', 'updated_at' => null, 'labour' => ['id' => 7, 'full_name' => 'Mr MYO MIN AUNG', 'passport_number' => 'AA7']]]]),
            self::ADMIN . '/api/portal/employer/documents/zip' => Http::sequence()->push(['ok' => true, 'url' => self::ADMIN . '/portal-zip-selection?labours=7,8&documents=12&signature=abc', 'labours' => 2, 'documents' => 1, 'expires_at' => 'x'])->push(['message' => 'document_not_found'], 404),
        ]);
        $this->login();

        $this->get('/documents')->assertOk()->assertSee('คลังเอกสาร')->assertSee('Mr MYO MIN AUNG')->assertSee('2 ไฟล์')->assertSee('data-kind="labour" value="7"', false)->assertSee('id="dxSelBar"', false)->assertSee('Passport <b>2</b>', false);
        $this->get('/documents?q=ZIN&status=job&only_files=1&sort=files')->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), '/employer/documents?') && str_contains($r->url(), 'q=ZIN') && str_contains($r->url(), 'only_files=1') && str_contains($r->url(), 'sort=files') && str_contains($r->url(), 'status=job'));

        $this->get('/documents')->assertSee(url('/documents/7'))->assertDontSee('href="' . url('/workers/7') . '" class="stretched-link"', false);
        $this->get('/documents/7')->assertOk()->assertSee('AA1234567_Passport.pdf')->assertSee('data-kind="document" value="12"', false)->assertSee('action="' . url('/workers/7/zip') . '"', false)->assertSee('"keys"', false)->assertSee('id="dxPreview"', false)->assertSee('data-url="' . url('/workers/7/documents/12') . '"', false)->assertSee('data-preview="' . self::ADMIN . '/portal-file/7/12?signature=pv"', false)->assertSee('pdf.min.js')->assertSee('pdf.worker.min.js');
        $this->get('/documents/8')->assertNotFound();

        $this->get('/documents/search?q=visa')->assertOk()->assertSee('AA7_Visa.pdf')->assertSee('data-kind="document" value="12"', false)->assertSee('Passport (2)');
        Http::assertSent(fn ($r) => str_contains($r->url(), '/documents/search?') && str_contains($r->url(), 'q=visa'));

        $this->post('/documents/zip', ['labours' => [7, 8], 'documents' => [12]])->assertRedirect(self::ADMIN . '/portal-zip-selection?labours=7,8&documents=12&signature=abc');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/documents/zip') && $r['labours'] === [7, 8] && $r['documents'] === [12]);
        $this->post('/documents/zip', ['labours' => [99]])->assertRedirect('/documents');
        $this->assertStringContainsString('ไม่พบรายการ', session('error'));
        $this->post('/documents/zip', [])->assertRedirect('/documents');
    }

    public function test_tickets_list_create_with_attachment_thread_reply_and_close()
    {
        $ticket = ['id' => 5, 'number' => 'T2611-0005', 'category' => 'data_fix', 'category_label' => 'ขอแก้ไขข้อมูลแรงงาน', 'priority' => 'high', 'priority_label' => 'ด่วน', 'subject' => 'วันเกิดผิด', 'status' => 'in_progress', 'status_label' => 'กำลังดำเนินการ', 'status_color' => 'primary', 'active' => true, 'unread' => true, 'opened_by' => 'คุณสมศรี', 'labour' => ['id' => 7, 'full_name' => 'Mr MYO MIN AUNG', 'passport_number' => 'AA1234567'], 'last_reply_by' => 'staff', 'last_message_at' => '2026-11-30T11:00:00+07:00', 'created_at' => '2026-11-30T10:00:00+07:00', 'resolved_at' => null, 'closed_at' => null];
        $ticket['labours'] = [$ticket['labour'], ['id' => 8, 'full_name' => 'Ms ZIN MAR', 'passport_number' => 'AA2222222']];
        $thread = $ticket + ['assignee' => 'Staff One', 'can_reply' => true, 'can_close' => true, 'messages' => [
            ['id' => 1, 'kind' => 'message', 'from' => 'employer', 'author' => 'คุณสมศรี', 'body' => 'วันเกิดในระบบผิด', 'created_at' => '2026-11-30T10:00:00+07:00', 'files' => [['id' => 9, 'name' => 'passport.pdf', 'size' => 1000, 'size_text' => '1 KB', 'is_image' => false, 'ext' => 'pdf', 'url' => self::ADMIN . '/portal-ticket-file/9?signature=x']]],
            ['id' => 2, 'kind' => 'message', 'from' => 'staff', 'author' => 'เจ้าหน้าที่ The Importer 168', 'body' => 'รับเรื่องแล้วครับ', 'created_at' => '2026-11-30T11:00:00+07:00', 'files' => []],
            ['id' => 3, 'kind' => 'status', 'from' => 'staff', 'author' => 'เจ้าหน้าที่ The Importer 168', 'body' => 'เปลี่ยนสถานะเป็น "กำลังดำเนินการ"', 'created_at' => '2026-11-30T11:00:00+07:00', 'files' => []],
        ]];
        $this->fakeAll([
            self::ADMIN . '/api/portal/employer/tickets/unread' => Http::sequence()->push(['ok' => true, 'count' => 2])->push(['ok' => true, 'count' => 0]),
            self::ADMIN . '/api/portal/employer/tickets/meta' => Http::response(['ok' => true, 'categories' => [['key' => 'data_fix', 'label' => 'ขอแก้ไขข้อมูลแรงงาน', 'icon' => 'mdi-account-edit', 'hint' => 'ชื่อ วันเกิด']], 'priorities' => [['key' => 'normal', 'label' => 'ปกติ'], ['key' => 'high', 'label' => 'ด่วน']], 'statuses' => [], 'workers' => [['id' => 7, 'full_name' => 'Mr MYO MIN AUNG', 'passport_number' => 'AA1234567', 'active' => true]], 'max_files' => 3, 'max_kb' => 10240, 'mimes' => ['pdf']]),
            self::ADMIN . '/api/portal/employer/tickets?*' => Http::response(['ok' => true, 'total' => 1, 'page' => 1, 'per_page' => 20, 'last_page' => 1, 'counts' => ['all' => 1, 'active' => 1, 'unread' => 1, 'open' => 0, 'in_progress' => 1, 'waiting' => 0, 'resolved' => 0, 'closed' => 0], 'tickets' => [$ticket]]),
            self::ADMIN . '/api/portal/employer/tickets/5/reply' => Http::sequence()->push(['ok' => true, 'status' => 'open'])->push(['message' => 'ticket_closed'], 409),
            self::ADMIN . '/api/portal/employer/tickets/5/close' => Http::response(['ok' => true, 'status' => 'closed']),
            self::ADMIN . '/api/portal/employer/tickets/5' => Http::response(['ok' => true, 'ticket' => $thread]),
            self::ADMIN . '/api/portal/employer/tickets/6' => Http::response(['message' => 'ticket_not_found'], 404),
            self::ADMIN . '/api/portal/employer/tickets' => Http::sequence()->push(['ok' => true, 'id' => 5, 'number' => 'T2611-0005'], 201)->push(['message' => 'worker_not_found'], 422),
        ]);
        $this->login();

        $this->get('/tickets')->assertOk()->assertSee('แจ้งเรื่อง')->assertSee('วันเกิดผิด')->assertSee('T2611-0005')->assertSee('กำลังดำเนินการ')->assertSee('ตอบแล้ว')->assertSee('class="sb-badge" title="เจ้าหน้าที่ตอบกลับแล้ว 2 เรื่อง">2<', false);
        $this->get('/')->assertOk()->assertSee('เจ้าหน้าที่ตอบกลับแล้ว 2 เรื่อง'); // cached for a minute: still 2 without asking the admin again
        $this->get('/tickets?status=waiting&category=data_fix&q=เกิด')->assertOk();
        Http::assertSent(fn ($r) => str_contains($r->url(), '/employer/tickets?') && str_contains($r->url(), 'status=waiting') && str_contains($r->url(), 'category=data_fix'));

        $this->get('/tickets/create?labour_id=7&category=data_fix')->assertOk()->assertSee('แจ้งเรื่องใหม่')->assertSee('Mr MYO MIN AUNG')->assertSee('value="data_fix" checked', false)->assertSee('name="labour_ids[]" value="7"', false)->assertSee('id="workerSearch"', false);
        $this->get('/tickets/create?labour_ids[]=7&labour_ids[]=8')->assertOk()->assertSee('data-selected="7,8"', false);
        $this->get('/workers/7')->assertOk()->assertSee('แจ้งแก้ไขข้อมูล');

        // validation stays local; a good form is forwarded as multipart with the file
        $this->post('/tickets', ['category' => 'data_fix', 'subject' => '', 'body' => ''])->assertSessionHasErrors(['subject', 'body']);
        $this->post('/tickets', ['category' => 'data_fix', 'priority' => 'high', 'subject' => 'วันเกิดผิด', 'body' => 'ที่ถูกคือ 1996', 'labour_ids' => [7, 8], 'files' => [UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf')]])
            ->assertRedirect('/tickets/5');
        $this->assertStringContainsString('T2611-0005', session('success'));
        Http::assertSent(function ($r) {
            if (! str_ends_with($r->url(), '/employer/tickets') || $r->method() !== 'POST') {
                return false;
            }
            $this->assertTrue($r->isMultipart());
            $this->assertTrue($r->hasFile('files[0]', null, 'passport.pdf'));
            $fields = collect($r->data())->pluck('contents', 'name');

            return $fields['subject'] === 'วันเกิดผิด' && (string) $fields['labour_ids[0]'] === '7' && (string) $fields['labour_ids[1]'] === '8' && $fields['priority'] === 'high';
        });
        $this->post('/tickets', ['category' => 'data_fix', 'subject' => 'x', 'body' => 'y', 'labour_ids' => [99]])->assertRedirect();
        $this->assertStringContainsString('ไม่ถูกต้อง', session('error'));

        // thread (opening it clears the badge cache: next page asks the admin again -> 0)
        $this->get('/tickets/5')->assertOk()->assertDontSee('sb-badge')->assertSee('วันเกิดในระบบผิด')->assertSee('รับเรื่องแล้วครับ')->assertSee('passport.pdf')->assertSee('portal-ticket-file/9')->assertSee('Staff One')->assertSee('เปลี่ยนสถานะเป็น')->assertSee('ตอบกลับ / เพิ่มข้อมูล')->assertSee('แรงงาน (2)')->assertSee('Ms ZIN MAR');
        $this->get('/tickets/6')->assertNotFound();

        // reply (multipart), closed ticket refuses, close
        $this->post('/tickets/5/reply', ['body' => 'แนบเพิ่ม', 'files' => [UploadedFile::fake()->image('id.jpg')]])->assertRedirect('/tickets/5');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/tickets/5/reply') && $r->isMultipart() && $r->hasFile('files[0]', null, 'id.jpg') && collect($r->data())->firstWhere('name', 'body')['contents'] === 'แนบเพิ่ม');
        $this->post('/tickets/5/reply', ['body' => 'late'])->assertRedirect('/tickets/5');
        $this->assertStringContainsString('ปิดแล้ว', session('error'));
        $this->post('/tickets/5/close')->assertRedirect('/tickets/5');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/tickets/5/close'));
    }

    public function test_account_page_name_and_two_factor()
    {
        $user = $this->loginResponse()['user'] + ['two_factor' => false, 'two_factor_required' => false];
        $this->fakeAll([
            self::ADMIN . '/api/portal/employer/me' => Http::response(['ok' => true, 'user' => $user, 'company' => $this->loginResponse()['company']]),
            self::ADMIN . '/api/portal/employer/me/two-factor' => Http::sequence()->push(['message' => 'current_password_wrong'], 422)->push(['ok' => true, 'user' => ['two_factor' => true] + $user]),
        ]);
        $this->login();
        $this->get('/account')->assertOk()->assertSee('เปิดยืนยัน 2 ขั้น')->assertSee('บันทึกชื่อ')->assertSee('hr@saenglin.test');
        $this->post('/account/profile', ['name' => 'HR Renamed'])->assertRedirect('/account');
        Http::assertSent(fn ($r) => $r->method() === 'PATCH' && str_ends_with($r->url(), '/employer/me') && $r['name'] === 'HR Renamed');
        $this->from('/account')->post('/account/two-factor', ['enabled' => 1, 'current_password' => 'bad'])->assertRedirect('/account')->assertSessionHasErrors('tfa_password');
        $this->post('/account/two-factor', ['enabled' => 1, 'current_password' => 'Secret123!'])->assertRedirect('/account');
        $this->assertStringContainsString('เปิดยืนยันตัวตน 2 ขั้นแล้ว', session('success'));
    }

    public function test_password_links_and_forgot()
    {
        $this->fakeAll();
        $this->from('/password/set/abc123')->post('/password/set/abc123', ['password' => 'short', 'password_confirmation' => 'short'])->assertSessionHasErrors('password');
        $this->post('/password/set/abc123', ['password' => 'Secret123!', 'password_confirmation' => 'Secret123!'])->assertRedirect('/login');
        $this->assertStringContainsString('hr@saenglin.test', session('success'));
        Http::assertSent(fn ($r) => str_contains($r->url(), '/password/set') && $r['token'] === 'abc123');

        $this->post('/password/set/bad', ['password' => 'Secret123!', 'password_confirmation' => 'Secret123!'])->assertRedirect('/login');
        $this->assertStringContainsString('ลิงก์นี้ใช้ไม่ได้แล้ว', session('error'));

        $this->post('/password/forgot', ['email' => 'hr@saenglin.test'])->assertRedirect('/login');
        $this->assertStringContainsString('ส่งลิงก์', session('success'));
    }
}
