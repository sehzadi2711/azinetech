<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Queue\SerializesModels;

class supportTicketCustomerMail extends Mailable
{
    use Queueable, SerializesModels;

    public $ticket;

    public function __construct($ticket)
    {
        $this->ticket = $ticket;
    }
   
    public function content()
    {
        return new Content(
            view: 'email.support_ticket_customer',
            with: [
                'ticket' => $this->ticket,
            ],
        );
    }
}
