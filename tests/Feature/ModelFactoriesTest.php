<?php

use App\Enums\JivoAttachment as JivoAttachmentType;
use App\Enums\JivoMessageDirection;
use App\Enums\JivoRating;
use App\Enums\NotificationChannel;
use App\Enums\NotificationTemplateSubject;
use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoAttachment;
use App\Models\JivoChat;
use App\Models\JivoChatRating;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\NotificationSetting;
use App\Models\NotificationTemplate;
use App\Models\User;

it('creates records for every model using its table schema', function (): void {
    $models = [
        User::factory()->create(),
        JivoClient::factory()->create(),
        JivoChat::factory()->create(),
        JivoMessage::factory()->create(),
        JivoChatRating::factory()->create(),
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

it('casts model enum attributes to their backed enum types', function (): void {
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
        'subject' => NotificationTemplateSubject::NewChat,
    ]);
    $message = JivoMessage::factory()->create([
        'direction' => JivoMessageDirection::Incoming,
    ]);
    $rating = JivoChatRating::factory()->create([
        'rating' => JivoRating::GoodNormal,
    ]);

    expect($user->refresh()->status)->toBe(UserStatus::Available)
        ->and($attachment->refresh()->type)->toBe(JivoAttachmentType::Photo)
        ->and($setting->refresh()->channel)->toBe(NotificationChannel::Email)
        ->and($template->refresh()->channel)->toBe(NotificationChannel::Telegram)
        ->and($template->subject)->toBe(NotificationTemplateSubject::NewChat)
        ->and($message->refresh()->direction)->toBe(JivoMessageDirection::Incoming)
        ->and($rating->refresh()->rating)->toBe(JivoRating::GoodNormal);
});

it('defines the supported Jivo client rating values', function (): void {
    expect(array_map(
        fn (JivoRating $rating): string => $rating->value,
        JivoRating::cases(),
    ))->toBe(['bad', 'badnormal', 'normal', 'goodnormal', 'good']);
});

it('allows mass assignment for every schema field intended to be writable', function (): void {
    expect((new DistributionRule)->isFillable('priority'))->toBeTrue()
        ->and((new JivoAttachment)->isFillable('mime_type'))->toBeTrue()
        ->and((new JivoAttachment)->isFillable('mimi_type'))->toBeFalse();
});

it('exposes relationships defined by model foreign keys and pivot tables', function (): void {
    $leader = User::factory()->create();
    $member = User::factory()->create();
    $department = Department::factory()->for($leader, 'rop')->create();
    $department->users()->attach($member);
    $rule = DistributionRule::factory()->for($department)->create();
    $setting = NotificationSetting::factory()->for($member)->create();

    $message = JivoMessage::factory()->create();
    $attachment = JivoAttachment::factory()->for($message, 'message')->create();

    expect($leader->ledDepartments()->whereKey($department)->exists())->toBeTrue()
        ->and($department->rop->is($leader))->toBeTrue()
        ->and($department->users()->whereKey($member)->exists())->toBeTrue()
        ->and($member->departments()->whereKey($department)->exists())->toBeTrue()
        ->and($department->distributionRules()->whereKey($rule)->exists())->toBeTrue()
        ->and($rule->department->is($department))->toBeTrue()
        ->and($member->notificationSettings()->whereKey($setting)->exists())->toBeTrue()
        ->and($setting->user->is($member))->toBeTrue()
        ->and($message->attachments()->whereKey($attachment)->exists())->toBeTrue()
        ->and($attachment->message->is($message))->toBeTrue();

    $rating = JivoChatRating::factory()->for($message->chat, 'chat')->create();

    expect($message->chat->ratings()->whereKey($rating)->exists())->toBeTrue()
        ->and($rating->chat->is($message->chat))->toBeTrue();
});
