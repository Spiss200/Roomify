<?php

namespace App\Mail;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Voucher & Konfirmasi Pemesanan Roomify — ' . $this->booking->booking_code,
        );
    }

    public function content(): Content
    {
        $subtotal = (int) $this->booking->subtotal;
        $tax = (int) ($this->booking->tax ?: round($subtotal * 0.11));
        $total = (int) ($this->booking->total_price ?: ($subtotal + $tax));

        return new Content(
            view: 'emails.booking-confirmation',
            with: [
                'booking'    => $this->booking,
                'subtotal'   => $subtotal,
                'tax'        => $tax,
                'total'      => $total,
                'lookupUrl'  => url('/booking/cari') . '?booking_code=' . urlencode($this->booking->booking_code),
            ],
        );
    }
}
