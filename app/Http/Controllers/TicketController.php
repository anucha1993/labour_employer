<?php

namespace App\Http\Controllers;

use App\Services\AdminApi;
use App\Services\AdminApiException;
use App\Services\EmployerSession;
use App\Services\TicketBadge;
use Illuminate\Http\Request;

/**
 * แจ้งเรื่อง (tickets): the employer opens a request (data correction, wrong data, document, usage problem, …),
 * follows the thread and replies. Everything is stored in the admin system; files are forwarded as multipart.
 */
class TicketController extends Controller
{
    public const MAX_FILES = 3;

    public const MAX_KB = 10240;

    public const MIMES = 'pdf,jpg,jpeg,png,webp,xlsx,xls,docx,doc';

    public function __construct(private readonly AdminApi $api, private readonly EmployerSession $employer, private readonly TicketBadge $badge)
    {
    }

    public function index(Request $request)
    {
        return $this->guarded(function () use ($request) {
            $f = [
                'status' => in_array($request->query('status'), ['active', 'all', 'open', 'in_progress', 'waiting', 'resolved', 'closed'], true) ? $request->query('status') : 'active',
                'category' => preg_match('/^[a-z_]{1,20}$/', (string) $request->query('category', '')) ? $request->query('category') : '',
                'q' => trim((string) $request->query('q', '')),
                'page' => max(1, (int) $request->query('page', 1)),
            ];
            $list = $this->api->tickets($this->employer->token(), array_filter($f, fn ($v) => $v !== '' && $v !== null));

            return view('tickets.index', ['list' => $list, 'f' => $f]);
        });
    }

    public function create(Request $request)
    {
        return $this->guarded(function () use ($request) {
            $meta = $this->api->ticketMeta($this->employer->token());

            return view('tickets.create', ['meta' => $meta, 'labourIds' => array_values(array_filter(array_map('intval', (array) $request->query('labour_ids', $request->query('labour_id') ? [$request->query('labour_id')] : [])))), 'category' => (string) $request->query('category', '')]);
        });
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:20'],
            'priority' => ['nullable', 'in:low,normal,high'],
            'subject' => ['required', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:5000'],
            'labour_ids' => ['nullable', 'array', 'max:100'],
            'labour_ids.*' => ['integer'],
            'files' => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'files.*' => ['file', 'max:' . self::MAX_KB, 'mimes:' . self::MIMES],
        ], [
            'category.required' => 'กรุณาเลือกประเภทเรื่อง',
            'subject.required' => 'กรุณาระบุหัวเรื่อง',
            'body.required' => 'กรุณาอธิบายรายละเอียด',
            'files.max' => 'แนบได้สูงสุด ' . self::MAX_FILES . ' ไฟล์',
            'files.*.max' => 'ไฟล์ต้องไม่เกิน 10 MB',
            'files.*.mimes' => 'รองรับเฉพาะ PDF รูปภาพ Excel และ Word',
        ]);

        return $this->guarded(function () use ($data, $request) {
            try {
                $r = $this->api->createTicket($this->employer->token(), \Illuminate\Support\Arr::except($data, ['files']), $request->file('files', []));
            } catch (AdminApiException $e) {
                if ($e->reason === 'bad_ticket') {
                    return back()->withInput()->with('error', $e->userMessage());
                }
                throw $e;
            }

            return redirect()->route('tickets.show', $r['id'])->with('success', 'ส่งเรื่อง ' . $r['number'] . ' แล้ว เจ้าหน้าที่จะตอบกลับในระบบนี้');
        });
    }

    public function show(int $id)
    {
        return $this->guarded(function () use ($id) {
            $t = $this->api->ticket($this->employer->token(), $id);
            abort_unless($t, 404);
            $this->badge->forget(); // the admin marked the staff reply as read

            return view('tickets.show', ['t' => $t]);
        });
    }

    public function reply(Request $request, int $id)
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'files' => ['nullable', 'array', 'max:' . self::MAX_FILES],
            'files.*' => ['file', 'max:' . self::MAX_KB, 'mimes:' . self::MIMES],
        ], ['body.required' => 'กรุณาพิมพ์ข้อความ', 'files.*.max' => 'ไฟล์ต้องไม่เกิน 10 MB', 'files.*.mimes' => 'รองรับเฉพาะ PDF รูปภาพ Excel และ Word']);

        return $this->guarded(function () use ($data, $request, $id) {
            try {
                $ok = $this->api->replyTicket($this->employer->token(), $id, $data['body'], $request->file('files', []));
            } catch (AdminApiException $e) {
                if ($e->reason === 'ticket_closed') {
                    return redirect()->route('tickets.show', $id)->with('error', $e->userMessage());
                }
                throw $e;
            }
            abort_unless($ok, 404);

            return redirect()->route('tickets.show', $id)->with('success', 'ส่งข้อความแล้ว');
        });
    }

    public function close(int $id)
    {
        return $this->guarded(function () use ($id) {
            abort_unless($this->api->closeTicket($this->employer->token(), $id), 404);

            return redirect()->route('tickets.show', $id)->with('success', 'ปิดเรื่องแล้ว ขอบคุณครับ');
        });
    }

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
