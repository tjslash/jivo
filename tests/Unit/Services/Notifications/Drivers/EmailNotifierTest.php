<?php

use App\Services\Notifications\Drivers\EmailNotifier;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Mockery;

it('sends an email with the notification subject and body', function (): void {
    Mail::shouldReceive('raw')
        ->once()
        ->withArgs(function (string $content, callable $callback): bool {
            $mail = Mockery::mock(Message::class);
            $mail->shouldReceive('to')->once()->with('manager@example.com')->andReturn($mail);
            $mail->shouldReceive('subject')->once()->with('Новый чат')->andReturn($mail);
            $callback($mail);

            return $content === 'Текст уведомления';
        });

    (new EmailNotifier)->send('manager@example.com', 'Новый чат', 'Текст уведомления');
});
