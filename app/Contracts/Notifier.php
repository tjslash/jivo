<?php

namespace App\Contracts;

interface Notifier
{
    public function send(string $recipient, string $subject, string $message): void;
}
