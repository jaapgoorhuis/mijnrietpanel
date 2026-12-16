<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class orderRemoved extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct($order)
    {
        $this->order = $order;
        $this->order_id = $order->order_id;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Order verwijderd #order-'.$this->order_id.' op mijn.rietpanel.nl',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.orderRemoved',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        $path = public_path('/storage/orders/order-'.$this->order_id.'.pdf');

        // Geen PDF op deze server: mail zonder bijlage versturen in plaats van een fout geven
        if (! is_file($path)) {
            return [];
        }

        return [
            Attachment::fromPath($path)
                ->as('order-'.$this->order_id.'.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
