<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CustomerProductRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;

    public function __construct(Order $order)
    {
        $this->order = $order;
        Log::info($this->order);
    }

    public function build()
    {
        return $this->subject(
            'Product Request Confirmation - ' . $this->order->order_number
        )
            ->view('emails.orders.customer-request');
    }
}
