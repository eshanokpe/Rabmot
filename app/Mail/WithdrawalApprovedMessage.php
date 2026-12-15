<?php

namespace App\Mail;

use App\Models\Setting;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WithdrawalApprovedMessage extends Mailable
{
    use Queueable, SerializesModels;

    protected $email;
    protected $fullname;
    protected $amount;

    public function __construct($email, $fullname, $amount)
    {
        $this->email = $email;
        $this->fullname = $fullname;
        $this->amount = $amount;
    }

    public function build()
    {
        return $this->from(...Setting::mailFrom())
        ->subject('Your Withdrawal Request Has Been Approved')
        ->markdown('emails.withdrawal-approved-email')->with([
            'fullname' => $this->fullname,
            'amount' => $this->amount,
        ]);
    }
}
