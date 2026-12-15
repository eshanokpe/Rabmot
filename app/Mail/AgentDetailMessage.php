<?php

namespace App\Mail;

use App\Models\Setting;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AgentDetailMessage extends Mailable
{
    use Queueable, SerializesModels;

    protected $email;
    protected $fullname;
    protected $username;
    protected $setPasswordUrl;
    protected $linkHours;

    /**
     * @param string $setPasswordUrl  One-time link where the agent chooses their password.
     * @param int    $linkHours       How long that link stays valid.
     */
    public function __construct($email, $fullname, $username, $setPasswordUrl, $linkHours = 72)
    {
        $this->email = $email;
        $this->username = $username;
        $this->fullname = $fullname;
        $this->setPasswordUrl = $setPasswordUrl;
        $this->linkHours = $linkHours;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->from(...Setting::mailFrom())
        ->subject('Welcome to Rabmot Licensing Agency Sub Agent Program!')
        ->markdown('emails.agentdetails-email')->with([
            'fullname' => $this->fullname, 
            'username' => $this->username,
            'email' => $this->email, 
            'setPasswordUrl' => $this->setPasswordUrl,
            'linkHours' => $this->linkHours,
            'loginUrl' => route('agent.login'),
            'forgotUrl' => route('agent.forgotpassword'),
        ]);
    }
}
 