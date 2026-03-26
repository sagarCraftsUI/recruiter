<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $otp,
        public int $ttlMinutes = 10,
    ) {
    }

    public function build(): self
    {
        return $this
            ->subject('Your OTP Code')
            ->html("<p>Your one-time code is:</p><h2 style='letter-spacing:4px'>{$this->otp}</h2><p>This code expires in {$this->ttlMinutes} minutes.</p>");
    }
}
