<?php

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
