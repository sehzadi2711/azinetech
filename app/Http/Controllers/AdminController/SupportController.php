<?php

namespace App\Http\Controllers\AdminController;

use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $support = DB::table('support_ticket')
            ->select('support_ticket.*', 'kyx_master.first_name', 'kyx_master.last_name', 'kyx_master.username')
            ->where('support_ticket.activation_status', 1)
            ->join('kyx_master', 'kyx_master.id', '=', 'support_ticket.created_by')
            ->orderBy('support_ticket.id', 'desc')
            ->get();

        $support = $support->map(function ($record) {
            $unseenCount = DB::table('messages')
                ->where('ticket_id', $record->id)
                ->where('sender_type', '!=', 'admin')
                ->where('sender_id', '!=', auth()->user()->id)
                ->where('watch_status', 'unseen')
                ->count();
            $record->message_count = $unseenCount;  // Add message count to the record
            return $record;  // Return the modified record
        });

        $totalUnSeenMessage = collect($support)->pluck('message_count')->sum();
        if ($totalUnSeenMessage > 0) {
            $support = collect($support)->sortByDesc('message_count');
        }

        $formattedData = $support->map(function ($ticket, $index) {
            $html = $ticket->message_count != 0 ? '<span class="chat-count">' . $ticket->message_count . '</span>' : '';

            $statusDropdown = '
            <select class="status-change custom-status-dropdown" data-ticket-id="' . $ticket->id . '" ' . (auth()->user()->can('update source') ? '' : 'disabled') . '>
                <option value="Open" ' . ($ticket->ticket_status == 'Open' ? 'selected' : '') . '>Open</option>
                <option value="Resolved" ' . ($ticket->ticket_status == 'Resolved' ? 'selected' : '') . '>Resolved</option>
                <option value="UnResolved" ' . ($ticket->ticket_status == 'UnResolved' ? 'selected' : '') . '>UnResolved</option>
            </select>';

            return [
                'ticket_id' => $ticket->ticket_id,
                'username' => $ticket->username,
                'service' => $ticket->service,
                'subject' => $ticket->subject,
                'priority' => $ticket->priority,
                'ticket_type' => $ticket->ticket_type,
                'action' => '<div class="action-wrapper">
                                <a class="btn-tbl chat-btn" href="' . route('admin.messages.index', $ticket->id) . '">' . $html . '<i class="fas fa-comment"></i> Chat</a>
                                ' . $statusDropdown . '
                            </div>',
            ];
        })->values()->toArray();

        return view('admin.support.index', compact('formattedData'));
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
            'service' => $request->service,
            'trans_id' => $request->transactionId,
            'description' => $request->description,
            'created_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'created_by' => $request->kyx_id,
        ];

        try {
            DB::beginTransaction();

            $supportTicketId = DB::table('support_ticket')->insertGetId($ticketInsert);

            $user = DB::table('kyx_master')->where('id', $request->kyx_id)->first();
            $userName = $user ? $user->username : 'Csutomer';

            // Compose the message
            $ticketMessage = "Dear $userName,\n\n" .
                "Thank you for contacting IDMERIT! We've received your request and have assigned it the following ticket number: {$ticketInsert['ticket_id']}. Please reference this number in any future communication with us.\n\n" .
                "Our team will review your inquiry and respond as soon as possible.\n\n" .
                "We appreciate your patience as we work to resolve your issue.\n\n" .
                "Regards,\n" .
                "IDMERIT Team\n";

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
                'message' => "An unexpected error occurred: " . $e->getMessage(),
            ], 500);
        }
    }

    public function changeStatus(Request $request)
    {
        $request->validate([
            'data.ticket_id' => 'required|exists:support_ticket,id',
            'data.status' => 'required|in:Open,Pending,Resolved,Closed,UnResolved',
        ]);

        $ticket_id = $request->input('data.ticket_id');
        $status = $request->input('data.status');

        DB::beginTransaction();
        try {
            $ticket = DB::table('support_ticket')->where('id', $ticket_id);
            $updated = $ticket->update([
                'ticket_status' => $status,
                'updated_by' => auth()->user()->id,
            ]);

            if (!$updated) {
                return response()->json(['success' => false, 'message' => 'Ticket update failed'], 400);
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'ticket_id' => $ticket_id,
                'status' => $status
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'An error occurred: ' . $e->getMessage()
            ], 500);
        }
    }
}
