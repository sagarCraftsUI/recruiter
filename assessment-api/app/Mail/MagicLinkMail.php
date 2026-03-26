<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class MagicLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $assessmentUrl,
        public string $testTitle,
    ) {
    }

    public function build(): self
    {
        return $this
            ->subject('Your Assessment Link')
            ->html("<p>You have been invited to take: <strong>{$this->testTitle}</strong></p><p><a href='{$this->assessmentUrl}'>Start Assessment</a></p><p>This link may expire based on your invitation settings.</p>");
    }
}
