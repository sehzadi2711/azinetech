<?php

namespace App\Http\Controllers\AdminController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class MessageController extends Controller
{
    public function index(Request $request)
    {
        $ticket =   DB::table('support_ticket')
            ->select('support_ticket.*', 'kyx_master.first_name', 'kyx_master.last_name', 'kyx_master.username', 'kyx_master.user_profile')->where('support_ticket.id', $request->ticketId)
            ->where('support_ticket.activation_status', 1)->join('kyx_master', 'kyx_master.id', '=', 'support_ticket.created_by')->first();
        return view('admin.message.create', ['ticket' => $ticket]);
    }


    // Get all messages for a specific ticket
    public function getMessagesByTicket($ticketId)
    {
        // Get messages using DB Query Builder
        $messages = DB::table('messages')
            ->leftJoin('kyx_master', 'messages.sender_id', '=', 'kyx_master.id') // Use left join to allow null sender_id
            ->where('messages.ticket_id', (int)$ticketId) // Filter messages by ticket_id
            ->select('messages.*', 'kyx_master.*') // Select columns from messages and kyx_master
            ->get();

        DB::table('messages')
            ->where('ticket_id', $ticketId)
            ->where('sender_id', '!=', auth()->user()->id)
            ->update(['watch_status' => 'seen']);

        $ticket =   DB::table('support_ticket')
            ->select('support_ticket.*', 'kyx_master.first_name', 'kyx_master.last_name', 'kyx_master.username', 'kyx_master.user_profile')->where('support_ticket.id', $ticketId)
            ->where('support_ticket.activation_status', 1)->join('kyx_master', 'kyx_master.id', '=', 'support_ticket.created_by')->first();

        return response()->json([
            'success' => true,
            'data' => [
                'messages' => $messages,
                'ticket' => $ticket
            ]
        ]);
    }

    // Update a message's status
    public function updateStatus(Request $request, $messageId)
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:sent,seen,replied,unread',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation error',
                'message' => $validator->errors(),
            ], 400);
        }

        // Update message status using DB Query Builder
        $updated = DB::table('messages')
            ->where('id', $messageId)
            ->update(['status' => $request->status, 'updated_at' => now()]);

        if ($updated) {
            $message = DB::table('messages')->where('id', $messageId)->first();
            return response()->json([
                'success' => true,
                'data' => $message
            ]);
        }

        return response()->json([
            'success' => false,
            'error' => 'Message not found or status not updated'
        ], 404);
    }

    // Soft delete a message (mark as deleted)
    public function deleteMessage($messageId)
    {
        // Soft delete the message using DB Query Builder
        $deleted = DB::table('messages')
            ->where('id', $messageId)
            ->update(['deleted_at' => now()]);

        if ($deleted) {
            return response()->json([
                'success' => true,
                'message' => 'Message deleted successfully'
            ]);
        }

        return response()->json([
            'success' => false,
            'error' => 'Message not found'
        ], 404);
    }


    // Store a new message (AJAX)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ticket_id' => 'required|exists:support_ticket,id',
            'sender_id' => 'required',
            'message' => 'required|string',
            'reply_id' => 'nullable|exists:messages,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => 'Validation error',
                'message' => $validator->errors(),
            ], 400);
        }

        $messageId = DB::table('messages')->insertGetId([
            'ticket_id' => $request->ticket_id,
            'sender_id' => $request->sender_id,
            'message' => $request->message,
            'reply_id' => $request->reply_id ?? NULL,
            'sender_type' => 'admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $messageData = DB::table('messages')->where('id', $messageId)->first();

        return response()->json([
            'success' => true,
            'data' => $messageData
        ], 201);
    }
}
