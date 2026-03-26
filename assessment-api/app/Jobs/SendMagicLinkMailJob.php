<?php

namespace App\Jobs;

use App\Mail\MagicLinkMail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendMagicLinkMailJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $email,
        public string $url,
        public string $testTitle,
    ) {
    }

    public function handle(): void
    {
        Mail::to($this->email)->send(new MagicLinkMail($this->url, $this->testTitle));
    }
}
