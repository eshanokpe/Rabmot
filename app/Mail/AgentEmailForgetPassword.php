<?php

namespace App\Mail;

use App\Models\Setting;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AgentEmailForgetPassword extends Mailable
{
    use Queueable, SerializesModels;

    protected $email;
    protected $token;
    protected $expiresIn;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    /** @param string $expiresIn  e.g. "60 minutes" or "72 hours", shown in the email */
    public function __construct($email, $token, $expiresIn = '60 minutes')
    {
        $this->email = $email; 
        $this->token = $token;
        $this->expiresIn = $expiresIn;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->from(...Setting::mailFrom())
        ->subject('Password Reset')
        ->markdown('emails.AgentforgetPassword-email')->with([
            'token' => $this->token, 
            'email' => $this->email,
            'expiresIn' => $this->expiresIn,
        ]);
 }
}
