<?php

use App\Ai\Agents\SupportBotAgent;
use App\Logging\AuditLogger;
use App\Models\JivoChat;
use Laravel\Ai\Enums\Lab;

it('использует совместимый json object response format', function (): void {
    $agent = new SupportBotAgent(new JivoChat, new AuditLogger);

    expect($agent->providerOptions(Lab::OpenAICompatible))->toBe([
        'response_format' => ['type' => 'json_object'],
    ]);
});

it('не переопределяет параметры других провайдеров', function (): void {
    $agent = new SupportBotAgent(new JivoChat, new AuditLogger);

    expect($agent->providerOptions(Lab::OpenAI))->toBe([]);
});

it('требует json в инструкциях для режима json object', function (): void {
    $agent = new SupportBotAgent(new JivoChat, new AuditLogger);

    expect(strtolower((string) $agent->instructions()))->toContain('json');
});
