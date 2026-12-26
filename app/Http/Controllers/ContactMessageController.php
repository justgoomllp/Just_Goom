<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Support\AdminDataTable;
use App\Support\ContactSubjects;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ContactMessageController extends Controller
{
    public function index()
    {
        return view('admin.contact_messages.index', ['subjects' => ContactSubjects::ALL]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = ContactMessage::query();

        $subject = (string) $request->input('subject', '');
        if (in_array($subject, ContactSubjects::ALL, true)) {
            $query->where('subject', $subject);
        }

        return AdminDataTable::of(
            $request,
            $query,
            [
                'date' => 'created_at',
                'name' => 'name',
                'email' => 'email',
                'subject' => 'subject',
            ],
            ['name', 'email', 'phone', 'subject', 'message'],
            function (ContactMessage $row, int $index) {
                $date = $row->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?? '-';

                return [
                    'DT_RowIndex' => $index,
                    'date' => e($date),
                    'name' => e($row->name),
                    'email' => e($row->email),
                    'phone' => e($row->phone ? '+91 '.$row->phone : '-'),
                    'subject' => e($row->subject),
                    'message' => e(Str::limit(Str::squish($row->message), 60)),
                    'emailed' => $row->emailed_at
                        ? '<span class="badge badge-success">Sent</span>'
                        : '<span class="badge badge-danger">Not sent</span>',
                    'action' => '<button type="button" class="btn btn-sm btn-outline-primary js-view-message">View</button>',
                    // Plain text for the popup, which inserts it as text and not as HTML.
                    'full' => [
                        'date' => $date,
                        'name' => $row->name,
                        'email' => $row->email,
                        'phone' => $row->phone ? '+91 '.$row->phone : '-',
                        'subject' => $row->subject,
                        'message' => $row->message,
                    ],
                ];
            }
        );
    }
}
