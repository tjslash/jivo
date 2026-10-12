<?php

use App\Enums\JivoAttachment as JivoAttachmentType;
use App\Enums\JivoMessageDirection;
use App\Enums\NotificationChannel;
use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoAttachment;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\NotificationSetting;
use App\Models\NotificationTemplate;
use App\Models\User;

it('creates records for every model using its table schema', function () {
    $models = [
        User::factory()->create(),
        JivoClient::factory()->create(),
        JivoChat::factory()->create(),
        JivoMessage::factory()->create(),
        JivoAttachment::factory()->create(),
        Department::factory()->create(),
        DistributionRule::factory()->create(),
        NotificationTemplate::factory()->create(),
        NotificationSetting::factory()->create(),
    ];

    foreach ($models as $model) {
        $this->assertModelExists($model);
    }
});

it('casts model enum attributes to their backed enum types', function () {
    $user = User::factory()->create([
        'status' => UserStatus::Available,
    ]);
    $attachment = JivoAttachment::factory()->create([
        'type' => JivoAttachmentType::Photo,
    ]);
    $setting = NotificationSetting::factory()->create([
        'channel' => NotificationChannel::Email,
    ]);
    $template = NotificationTemplate::factory()->create([
        'channel' => NotificationChannel::Telegram,
    ]);
    $message = JivoMessage::factory()->create([
        'direction' => JivoMessageDirection::Incoming,
    ]);

    expect($user->refresh()->status)->toBe(UserStatus::Available)
        ->and($attachment->refresh()->type)->toBe(JivoAttachmentType::Photo)
        ->and($setting->refresh()->channel)->toBe(NotificationChannel::Email)
        ->and($template->refresh()->channel)->toBe(NotificationChannel::Telegram)
        ->and($message->refresh()->direction)->toBe(JivoMessageDirection::Incoming);
});

it('allows mass assignment for every schema field intended to be writable', function () {
    expect((new DistributionRule)->isFillable('priority'))->toBeTrue()
        ->and((new JivoAttachment)->isFillable('mime_type'))->toBeTrue()
        ->and((new JivoAttachment)->isFillable('mimi_type'))->toBeFalse();
});
