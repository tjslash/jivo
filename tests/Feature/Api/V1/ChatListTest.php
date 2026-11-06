<?php

use App\Models\BotSession;
use App\Models\Department;
use App\Models\JivoChat;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    $this->seed(AccessControlSeeder::class);
});

it('returns chats in pages of twenty with the assigned manager', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $manager = User::factory()->create(['name' => 'Комаров Сергей']);
    $lastChat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'active',
    ]);
    $olderMessageAt = now()->subMinutes(30)->timestamp;
    $latestMessageAt = now()->subMinutes(10)->timestamp;
    JivoMessage::factory()->for($lastChat, 'chat')->create([
        'timestamp' => $olderMessageAt,
    ]);
    JivoMessage::factory()->for($lastChat, 'chat')->create([
        'timestamp' => $latestMessageAt,
    ]);
    JivoChat::factory()->count(20)->create();

    $firstPage = $this->actingAs($administrator)
        ->getJson(route('api.v1.chats.index'))
        ->assertOk()
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('meta.has_more', true);

    $this->getJson(route('api.v1.chats.index', ['page' => 2]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $lastChat->id)
        ->assertJsonPath('data.0.assigned_user.name', 'Комаров Сергей')
        ->assertJsonPath('data.0.status_title', 'Требуется принять чат')
        ->assertJsonPath(
            'data.0.last_message_at',
            Carbon::createFromTimestamp($latestMessageAt, config('app.timezone'))->toIso8601String(),
        )
        ->assertJsonPath('meta.has_more', false);
});

it('filters the API list by status, channel, and period', function (): void {
    $this->travelTo('2026-10-28 15:00:00');

    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $matchingChat = JivoChat::factory()->create([
        'status' => 'active',
        'channel_type' => 'avito',
        'created_at' => '2026-10-28 08:00:00',
    ]);

    JivoChat::factory()->create([
        'status' => 'active',
        'channel_type' => 'drom',
        'created_at' => '2026-10-28 08:00:00',
    ]);
    JivoChat::factory()->create([
        'status' => 'closed',
        'channel_type' => 'avito',
        'created_at' => '2026-10-28 08:00:00',
    ]);
    JivoChat::factory()->create([
        'status' => 'active',
        'channel_type' => 'avito',
        'created_at' => '2026-10-27 08:00:00',
    ]);

    $this->actingAs($administrator)
        ->getJson(route('api.v1.chats.index', [
            'status' => 'active',
            'channel' => 'avito',
            'period' => 'today',
        ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $matchingChat->id);
});

it('rejects an unknown channel in the API list filter', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $this->actingAs($administrator)
        ->getJson(route('api.v1.chats.index', ['channel' => 'telegram']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('channel');
});

it('searches chats by client name, phone, and message text', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $nameChat = JivoChat::factory()
        ->for(JivoClient::factory()->state(['name' => 'Клиент Альфа']), 'client')
        ->create();
    $phoneChat = JivoChat::factory()
        ->for(JivoClient::factory()->state(['phone' => '+7 900 000-00-01']), 'client')
        ->create();
    $messageChat = JivoChat::factory()->create();
    JivoMessage::factory()->create([
        'chat_id' => $messageChat->id,
        'jivo_chat_id' => $messageChat->jivo_chat_id,
        'text' => 'Уникальный текст переписки',
    ]);

    $this->actingAs($administrator)
        ->getJson(route('api.v1.chats.index', ['search' => 'Клиент Альфа']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $nameChat->id);

    $this->getJson(route('api.v1.chats.index', ['search' => '900 000-00-01']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $phoneChat->id);

    $this->getJson(route('api.v1.chats.index', ['search' => 'Уникальный текст']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $messageChat->id);
});

it('returns validation errors for unsupported list filters', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);

    $this->actingAs($administrator)
        ->getJson(route('api.v1.chats.index', [
            'period' => 'last_week',
            'status' => 'invalid',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['period', 'status']);
});

it('explains when an unassigned active chat is searching for a manager', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $chat = JivoChat::factory()->create([
        'status' => 'active',
        'assigned_user_id' => null,
    ]);

    $this->actingAs($administrator)
        ->getJson(route('api.v1.chats.index'))
        ->assertOk()
        ->assertJsonPath('data.0.id', $chat->id)
        ->assertJsonPath('data.0.status_title', 'Идёт поиск менеджера для назначения')
        ->assertJsonPath('data.0.last_message_at', null);
});

it('allows chat actions after acceptance or when the bot joins', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $waitingChat = JivoChat::factory()->create([
        'accepted_at' => null,
        'assigned_user_id' => null,
        'status' => 'active',
    ]);
    $botHandledChat = JivoChat::factory()->create([
        'accepted_at' => null,
        'assigned_user_id' => null,
        'status' => 'active',
    ]);
    BotSession::query()->create([
        'chat_id' => $botHandledChat->id,
        'state' => 'discovery',
        'context' => [],
    ]);
    $acceptedChat = JivoChat::factory()->create([
        'accepted_at' => now(),
        'status' => 'accepted',
    ]);

    $response = $this->actingAs($administrator)
        ->getJson(route('api.v1.chats.index'))
        ->assertOk();
    $chats = collect($response->json('data'))->keyBy('id');

    expect($chats->get($waitingChat->id)['can_use_chat_actions'])->toBeFalse()
        ->and($chats->get($botHandledChat->id)['can_use_chat_actions'])->toBeTrue()
        ->and($chats->get($acceptedChat->id)['can_use_chat_actions'])->toBeTrue();
});

it('marks a chat waiting for assignment as available for acceptance', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $manager->id]);
    $department->users()->attach($manager);
    $chat = JivoChat::factory()->create([
        'department_id' => $department->id,
        'assigned_user_id' => null,
        'status' => 'offline',
    ]);

    $this->actingAs($manager)
        ->getJson(route('api.v1.chats.index'))
        ->assertOk()
        ->assertJsonPath('data.0.id', $chat->id)
        ->assertJsonPath('data.0.status_title', 'Ожидает назначения')
        ->assertJsonPath('data.0.can_accept', true);
});

it('returns only chats assigned to a manager', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $ownChat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
    ]);
    JivoChat::factory()->create();

    $this->actingAs($manager)
        ->getJson(route('api.v1.chats.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $ownChat->id);
});

it('allows a sales manager to see chats from their department', function (): void {
    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $salesManager->id]);
    $otherDepartment = Department::factory()->create();

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $department->users()->attach($manager);

    $otherManager = User::factory()->create();
    $otherManager->assignRole(AccessControl::MANAGER);
    $otherDepartment->users()->attach($otherManager);

    $departmentChat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'department_id' => $department->id,
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => $otherManager->id,
        'department_id' => $otherDepartment->id,
    ]);

    $this->actingAs($salesManager)
        ->get(route('chat.index'))
        ->assertOk();

    $this->getJson(route('api.v1.chats.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $departmentChat->id);
});

it('shows the count of chats awaiting acceptance in the sidebar and topbar', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $otherManager = User::factory()->create();
    $otherManager->assignRole(AccessControl::MANAGER);

    JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'active',
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'accepted',
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => null,
        'status' => 'active',
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => $otherManager->id,
        'status' => 'active',
    ]);

    $response = $this->actingAs($manager)
        ->get(route('chat.index'))
        ->assertOk();

    expect(substr_count($response->getContent(), '<span class="badge">1</span>'))->toBe(2);
});

it('hides the count badge when no chats await acceptance', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'accepted',
    ]);

    $this->actingAs($manager)
        ->get(route('chat.index'))
        ->assertOk()
        ->assertDontSee('<span class="badge">', false);
});
