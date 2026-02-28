<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class adminForgotPassword extends Mailable
{
    use Queueable, SerializesModels;

    private string $username;
    private string $password;
    private string $firstName;

    /**
     * Create a new message instance.
     *
     * @param string $username
     * @param string $password
     * @param string $firstName
     * @param string|null $otp
     */
    public function __construct(string $username, string $password, string $firstName)
    {
        $this->username = $username;
        $this->password = $password;
        $this->firstName = $firstName;
    }

    /**
     * Build the email message.
     *
     * @return $this
     */
    public function build()
    {
        return $this
            ->from('support@idmerit.net', 'IDMERIT Support')
            ->subject('Password Reset - IDM KYX')
            ->view('email.adminForgotPassword')
            ->with([
                'username' => $this->username,
                'password' => $this->password,
                'firstName' => $this->firstName,
            ]);
    }
}
