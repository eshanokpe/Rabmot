<?php

namespace App\Mail;

use App\Models\Setting;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PendingMode extends Mailable
{  
    use Queueable, SerializesModels;

    protected $users; 
    protected $items;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    /**
     * @param mixed $users  The customer/agent (anything with ->fullname).
     * @param iterable|null $items  The order's ProcessHistory rows, listed in the email when given.
     */
    public function __construct($users, $items = null)
    {
        $this->users = $users;
        $this->items = collect($items ?? []);
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build() 
    {
        $orderNumber = $this->items->pluck('process_number')->filter()->first();

        return $this->from(...Setting::mailFrom())
        ->subject('Your Order Has Been Placed' . ($orderNumber ? " (Order {$orderNumber})" : ''))
        ->markdown('emails.pending_mode')->with([
            'fullname' => $this->users?->fullname ?: 'Valued Customer',
            'items' => $this->items,
        ]);

       // return $this->markdown('emails.verification-email')->with(['email_token' => $this->user->email_token, 'fullname' => $this->user->fullname]);
    }
}
