<?php

namespace Webkul\Marketing\Mail;

use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Support\Str;
use Webkul\Marketing\Contracts\Campaign;

class NewsletterMail extends Mailable
{
    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(
        public string $email,
        public Campaign $campaign,
        public ?string $unsubscribeUrl = null
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            to: [
                new Address($this->email),
            ],
            subject: $this->campaign->subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            htmlString: $this->contentWithUnsubscribeLink(),
        );
    }

    /**
     * Get the message headers, naming the unsubscribe link for mail clients that offer one.
     */
    public function headers(): Headers
    {
        return new Headers(
            text: $this->unsubscribeUrl ? ['List-Unsubscribe' => '<'.$this->unsubscribeUrl.'>'] : [],
        );
    }

    /**
     * The campaign's template with the unsubscribe link at its foot, inside the body where it has one.
     */
    protected function contentWithUnsubscribeLink(): string
    {
        $content = (string) $this->campaign->email_template->content;

        if (! $this->unsubscribeUrl) {
            return $content;
        }

        $link = view('shop::emails.customers.newsletter-unsubscribe', ['url' => $this->unsubscribeUrl])->render();

        return Str::contains($content, '</body>')
            ? Str::replaceLast('</body>', $link.'</body>', $content)
            : $content.$link;
    }
}
