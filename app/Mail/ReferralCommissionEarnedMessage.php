<?php

namespace App\Mail;

use App\Models\Setting;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ReferralCommissionEarnedMessage extends Mailable
{
    use Queueable, SerializesModels;

    protected $fullname;
    protected $referredAgentName;
    protected $orderNumber;
    protected $amount;
    protected $rate;

    public function __construct($fullname, $referredAgentName, $orderNumber, $amount, $rate)
    {
        $this->fullname = $fullname;
        $this->referredAgentName = $referredAgentName;
        $this->orderNumber = $orderNumber;
        $this->amount = $amount;
        $this->rate = $rate;
    }

    public function build()
    {
        return $this->from(...Setting::mailFrom())
        ->subject('You Have Earned a Referral Commission')
        ->markdown('emails.referral-commission-earned-email')->with([
            'fullname' => $this->fullname,
            'referredAgentName' => $this->referredAgentName,
            'orderNumber' => $this->orderNumber,
            'amount' => $this->amount,
            'rate' => $this->rate,
            'loginUrl' => route('agent.login'),
        ]);
    }
}
