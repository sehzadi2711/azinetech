<?php

namespace App\Http\Controllers\Api\WebController;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class MessageController extends Controller
{
    // Create a new message
    public function store(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'ticket_id' => 'required|exists:support_ticket,id',
                'sender_id' => 'required',
                'message' => 'required|string',
                'reply_id' => 'nullable|exists:messages,id',
                'status' => 'in:sent,seen,replied,unread',
            ]);
            if ($validator->fails()) {
                return response()->json([
                    'error' => 'Validation error',
                    'message' => $validator->errors(),
                ], 400);
            }
            // Insert message using DB Query Builder
            $messageId = DB::table('messages')->insertGetId([
                'ticket_id' => $request->ticket_id,
                'sender_id' => $request->sender_id,
                'sender_type' => $request->sender_type,
                'message' => $request->message,
                'reply_id' => $request->reply_id,
                'status' => $request->status ?? 'sent',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Retrieve the inserted message
            $messageData = DB::table('messages')
            ->where('messages.id', $messageId)
            ->leftJoin('kyx_master', 'kyx_master.id', '=', 'messages.sender_id')
            ->first();


            return response()->json([
                'success' => true,
                'data' => $messageData
            ], 201);
        } catch (\Exception $e) {
            dd($e->getMessage());
        }
    }

    // Get all messages for a specific ticket
    public function getMessagesByTicket($ticketId, Request $request)
    {
        // Get messages using DB Query Builder
        $messages = DB::table('messages')
            ->leftJoin('kyx_master', 'messages.sender_id', '=', 'kyx_master.id')
            ->where('messages.ticket_id', (int)$ticketId)
            ->select('messages.*', 'kyx_master.*')
            ->get();

        DB::table('messages')
            ->where('ticket_id', $ticketId)
            // ->where('sender_id', '!=', $request->kyx_id)
            ->where('sender_type', '!=', 'user')
            ->update(['watch_status' => 'seen']);

        $ticket = DB::table('support_ticket')
            ->where('id', $ticketId)
            ->first();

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
}
