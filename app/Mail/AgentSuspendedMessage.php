<?php

namespace App\Mail;

use App\Models\Setting;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AgentSuspendedMessage extends Mailable
{
    use Queueable, SerializesModels;

    protected $email;
    protected $fullname;
    protected $username;

    public function __construct($email, $fullname, $username)
    {
        $this->email = $email;
        $this->fullname = $fullname;
        $this->username = $username;
    }

    public function build()
    {
        return $this->from(...Setting::mailFrom())
        ->subject('Your Agent Account Has Been Suspended')
        ->markdown('emails.agent-suspended-email')->with([
            'fullname' => $this->fullname,
            'username' => $this->username,
            'email' => $this->email,
        ]);
    }
}
