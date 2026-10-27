<?php

namespace App\Services\Notifications\Drivers;

use App\Contracts\Notifier;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

class EmailNotifier implements Notifier
{
    public function send(string $recipient, string $subject, string $message): void
    {
        Mail::raw($message, function (Message $mail) use ($recipient, $subject): void {
            $mail->to($recipient)->subject($subject);
        });
    }
}
