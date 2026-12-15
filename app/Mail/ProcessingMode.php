<?php

namespace App\Mail;

use App\Models\Setting;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ProcessingMode extends Mailable
{
    use Queueable, SerializesModels;

    protected $users; 
    protected $order;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    /**
     * @param mixed $users  The customer (User) or agent (Agent) the email is for.
     * @param \App\Models\ProcessHistory|null $order  The order, shown in the email when given.
     */
    public function __construct($users, $order = null)
    {
        $this->users = $users;
        $this->order = $order;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build() 
    {
        return $this->from(...Setting::mailFrom())
        ->subject('Your Order is Being Processed' . ($this->order?->process_number ? " (Order {$this->order->process_number})" : ''))
        ->markdown('emails.processing_mode')->with([
            'fullname' => $this->users?->fullname ?: 'Valued Customer',
            'order' => $this->order,
        ]);

       // return $this->markdown('emails.verification-email')->with(['email_token' => $this->user->email_token, 'fullname' => $this->user->fullname]);
    }
}
