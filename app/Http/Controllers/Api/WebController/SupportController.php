<?php

namespace App\Http\Controllers\Api\WebController;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

class SupportController extends Controller
{

    public function index(Request $request)
    {
        $query = DB::table('support_ticket')
            ->where('activation_status', 1)
            ->where('created_by', $request->kyx_id);

        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = "%" . $request->search . "%";
            $query->where(function ($q) use ($searchTerm) {
                $q->where('support_ticket.subject', 'like', $searchTerm)
                    ->orWhere('support_ticket.ticket_status', 'like', $searchTerm)
                    ->orWhere('support_ticket.priority', 'like', $searchTerm)
                    ->orWhere('support_ticket.ticket_id', 'like', str_replace("IDM", "", $searchTerm))
                    ->orWhere('support_ticket.service', 'like', $searchTerm)
                    ->orWhere('support_ticket.ticket_type', 'like', $searchTerm);
            });
        }

        $open = DB::table('support_ticket')->where('activation_status', 1)->where('created_by', $request->kyx_id)->where('ticket_status', 'Open')->count();
        $resolved = DB::table('support_ticket')->where('activation_status', 1)->where('created_by', $request->kyx_id)->where('ticket_status', 'Resolved')->count();
        $total = DB::table('support_ticket')->where('activation_status', 1)->where('created_by', $request->kyx_id)->count();

        $support = $query->orderBy('id', 'desc')->get();

        $support = $support->map(function ($record) use ($request) {
            $unseenCount = DB::table('messages')
                ->where('ticket_id', $record->id)
                ->where('sender_type', '!=', 'user')
                // ->where('sender_id', '!=', $request->kyx_id)
                ->where('watch_status', 'unseen')
                ->count();
            $record->unseen_messages_count = $unseenCount;
            return $record;
        });

        $totalUnSeenMessage = collect($support)->pluck('unseen_messages_count')->sum();
        if ($totalUnSeenMessage > 0) {
            $support = collect($support)->sortByDesc('unseen_messages_count');
        }

        $subService = DB::table('services')->select('service_name')->get()->toArray();
        return response()->json([
            'status' => 200,
            'response' => collect($support)->values()->toArray(),
            'subService' => $subService,
            'ticket_counts' => [
                'open' => $open,
                'resolved' => $resolved,
                'total' => $total
            ]
        ]);
    }

    public function createTicket(Request $request)
    {
        $ticketInsert = [
            'subject' => $request->subject,
            'ticket_id' => time(),
            'ticket_type' => $request->type,
            'ticket_status' => 'Open',
            'priority' => $request->priority,
            'group' => $request->group,
            'service' => implode(',', $request->service),
            'trans_id' => $request->transactionId,
            'description' => $request->description,
            'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'created_by' => $request->kyx_id,
        ];

        try {
            DB::beginTransaction();

            $supportTicketId = DB::table('support_ticket')->insertGetId($ticketInsert);

            $ticket =   DB::table('support_ticket')
                ->select('support_ticket.*', 'kyx_master.id', 'kyx_master.email', 'kyx_master.first_name', 'kyx_master.last_name', 'kyx_master.username', 'kyx_master.user_profile')->where('support_ticket.id', $supportTicketId)
                ->where('support_ticket.activation_status', 1)->join('kyx_master', 'kyx_master.id', '=', 'support_ticket.created_by')->first();
            $userName = $ticket ? $ticket->username : 'Csutomer';

            // Compose the message
            $ticketMessage = "Dear $userName,<br /><br />" .
                "Thank you for contacting IDMERIT! We’ve received your request and have assigned it the following ticket number: <strong>{$ticketInsert['ticket_id']}</strong>. Please reference this number in any future communication with us.<br /><br />" .
                "Our team will review your inquiry and respond as soon as possible.<br /><br />" .
                "We appreciate your patience as we work to resolve your issue.<br /><br />" .
                "Regards,<br />" .
                "IDMERIT Team<br />";

            $recordExists = DB::table('messages')->where('ticket_id', $supportTicketId)->exists();

            if (!$recordExists) {
                DB::table('messages')->insertGetId([
                    'ticket_id' => $supportTicketId,
                    'sender_id' => NULL,
                    'sender_type' => 'admin',
                    'message' => $ticketMessage,
                    'status' => $request->status ?? 'sent',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            Mail::to(explode(',', env('ALERTTO')))->send(new \App\Mail\supportTicketAdminMail($ticket));
            Mail::to($ticket->email)->send(new \App\Mail\supportTicketCustomerMail($ticket));
            // If insertion fails
            if (!$supportTicketId) {
                return response()->json([
                    'status' => 500,
                    'message' => "Something went wrong. Ticket creation failed.",
                ], 500);
            }
            DB::commit();
            // Return success response
            return response()->json([
                'status' => 200,
                'message' => "Ticket Created Successfully",
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            // Handle general exception
            return response()->json([
                'status' => 500,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
