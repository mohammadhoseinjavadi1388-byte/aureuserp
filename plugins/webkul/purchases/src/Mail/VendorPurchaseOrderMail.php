<?php

namespace Webkul\Purchase\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Webkul\Purchase\Services\DocumentGenerator;

class VendorPurchaseOrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subject;

    public $message;

    public $pdfPath;

    public function __construct($subject, $message, $pdfPath)
    {
        $this->subject = $subject;

        $this->message = $message;

        $this->pdfPath = $pdfPath;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            markdown: 'purchases::emails.index',
        );
    }

    /**
     * Get the attachments for the message. The PDF is read from the private disk.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [
            Attachment::fromStorageDisk(DocumentGenerator::DISK, $this->pdfPath),
        ];
    }
}
