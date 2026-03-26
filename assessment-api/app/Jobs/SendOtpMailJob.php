<?php

namespace App\Jobs;

use App\Mail\OtpCodeMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendOtpMailJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $email,
        public string $otp,
    ) {
    }

    public function handle(): void
    {
        Mail::to($this->email)->send(new OtpCodeMail($this->otp));
    }
}
