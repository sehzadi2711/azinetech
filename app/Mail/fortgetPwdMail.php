<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class fortgetPwdMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($uname,$pwd,$first_name,$otp)
    {
        $this->uname = $uname;
        $this->pwd = $pwd;
        $this->first_name = $first_name;
        $this->otp = $otp;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    { 
        return $this->from('support@idmerit.net')
                    ->subject('Forget Password -IDM KYX')
                    ->view('email.forgetPwd')
                    ->with(['uname' => $this->uname,'pwd' => $this->pwd, 'first_name' => $this->first_name,'otp' => $this->otp]);
    }
}
