<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class subscriptionMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($email,$serviceId,$first_name)
    {
        $this->serviceId = $serviceId;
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
                    ->subject('Subscribe Request -IDM KYX')
                    ->view('email.subscribe_service')
                    ->with(['serviceId' => $this->serviceId,'email' => $this->email, 'first_name' => $this->first_name]);
    }
}
