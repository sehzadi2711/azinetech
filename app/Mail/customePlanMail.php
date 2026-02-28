<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class customePlanMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($email,$first_name)
    {
        $this->email = $email;
        $this->first_name = $first_name;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    { 
        return $this->from('support@idmerit.net')
                    ->subject('Custome Plan Request -IDM KYX')
                    ->view('email.custome_plan_req')
                    ->with(['email' => $this->email, 'first_name' => $this->first_name]);
    }
}
