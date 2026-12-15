<?php

declare(strict_types=1);

namespace App\Mail;

use App\Storefront\Checkout\NovaPoshtaDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Shopper\Core\Models\Order;

final class OrderPlacedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: __('backend.order.mail.subject', ['number' => $this->order->number]),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.orders.placed',
            with: [
                'items' => $this->order->items()->get(),
                'shippingAddress' => $this->order->shippingAddress,
                'novaPoshta' => NovaPoshtaDelivery::fromOrder($this->order),
            ],
        );
    }
}
