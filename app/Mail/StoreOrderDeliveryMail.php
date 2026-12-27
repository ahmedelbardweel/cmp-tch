<?php

namespace App\Mail;

use App\Models\StoreOrder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class StoreOrderDeliveryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly StoreOrder $order) {}

    public function envelope(): Envelope
    {
        $title = $this->order->product?->title_ar ?: 'منتج رقمي';

        return new Envelope(
            subject: "رابط تحميل طلبك #{$this->order->order_number} — {$title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.store-order-delivery',
            with: [
                'order' => $this->order,
                'downloadPageUrl' => route('store.orders.show', ['token' => $this->order->download_token]),
            ],
        );
    }
}
