<?php

use App\Enums\JivoRating;
use App\Models\Department;
use App\Models\JivoChat;
use App\Models\JivoChatRating;
use App\Models\JivoClient;
use App\Models\JivoMessage;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;

beforeEach(function (): void {
    $this->seed(AccessControlSeeder::class);
});

it('returns accurate dashboard metrics and only the manager own data', function (): void {
    $this->travelTo('2026-10-28 15:00:00');

    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $otherManager = User::factory()->create();
    $otherManager->assignRole(AccessControl::MANAGER);

    $todayActiveChat = JivoChat::factory()
        ->for(JivoClient::factory()->state(['name' => 'Клиент сегодня']), 'client')
        ->create([
            'assigned_user_id' => $manager->id,
            'status' => 'active',
            'channel_type' => 'avito',
            'created_at' => '2026-10-28 10:00:00',
        ]);
    JivoMessage::factory()->for($todayActiveChat, 'chat')->create([
        'timestamp' => now()->subMinutes(5)->timestamp,
    ]);
    JivoMessage::factory()->for($todayActiveChat, 'chat')->create([
        'timestamp' => now()->subMinute()->timestamp,
    ]);

    JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'accepted',
        'created_at' => '2026-10-26 10:00:00',
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'offline',
        'created_at' => '2026-10-22 08:00:00',
    ]);

    $closedTodayChat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'closed',
        'created_at' => '2026-10-28 11:00:00',
        'finished_at' => '2026-10-28 12:00:00',
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'closed',
        'created_at' => '2026-10-02 10:00:00',
        'finished_at' => '2026-10-02 12:00:00',
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'closed',
        'created_at' => '2026-09-28 10:00:00',
        'finished_at' => '2026-09-29 12:00:00',
    ]);

    JivoChatRating::factory()->for($closedTodayChat, 'chat')->create([
        'rating' => JivoRating::Good,
    ]);
    $olderClosedChat = JivoChat::query()
        ->where('assigned_user_id', $manager->id)
        ->whereDate('created_at', '2026-10-02')
        ->firstOrFail();
    JivoChatRating::factory()->for($olderClosedChat, 'chat')->create([
        'rating' => JivoRating::BadNormal,
    ]);

    JivoChat::factory()->create([
        'assigned_user_id' => $otherManager->id,
        'status' => 'active',
        'created_at' => '2026-10-28 09:00:00',
    ]);

    $this->actingAs($manager)
        ->getJson(route('api.v1.dashboard.index'))
        ->assertOk()
        ->assertJsonPath('summary.new_chats.today', 2)
        ->assertJsonPath('summary.new_chats.week', 4)
        ->assertJsonPath('summary.new_chats.month', 6)
        ->assertJsonPath('summary.active_chats', 2)
        ->assertJsonPath('summary.closed_today', 1)
        ->assertJsonPath('summary.average_rating', 3.5)
        ->assertJsonCount(2, 'active_chats')
        ->assertJsonPath('active_chats.0.client_name', 'Клиент сегодня')
        ->assertJsonPath('active_chats.0.channel_type', 'avito')
        ->assertJsonPath(
            'active_chats.0.last_message_at',
            now()->subMinute()->toIso8601String(),
        )
        ->assertJsonPath('availability_scope', 'own')
        ->assertJsonCount(1, 'managers')
        ->assertJsonPath('managers.0.id', $manager->id)
        ->assertJsonPath('managers.0.can_change_status', true);
});

it('limits a sales manager dashboard to led departments', function (): void {
    $this->travelTo('2026-10-28 15:00:00');

    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $salesManager->id]);
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $department->users()->attach($manager);

    $otherDepartment = Department::factory()->create();
    $otherManager = User::factory()->create();
    $otherManager->assignRole(AccessControl::MANAGER);
    $otherDepartment->users()->attach($otherManager);

    $teamChat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'department_id' => $department->id,
        'status' => 'active',
        'created_at' => now(),
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => $otherManager->id,
        'department_id' => $otherDepartment->id,
        'status' => 'active',
        'created_at' => now(),
    ]);

    $this->actingAs($salesManager)
        ->getJson(route('api.v1.dashboard.index'))
        ->assertOk()
        ->assertJsonPath('summary.new_chats.today', 1)
        ->assertJsonPath('summary.active_chats', 1)
        ->assertJsonPath('availability_scope', 'department')
        ->assertJsonCount(1, 'managers')
        ->assertJsonPath('managers.0.id', $manager->id)
        ->assertJsonPath('active_chats.0.id', $teamChat->id);
});

it('returns all department managers to an administrator', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $firstManager = User::factory()->create();
    $firstManager->assignRole(AccessControl::MANAGER);
    $secondManager = User::factory()->create();
    $secondManager->assignRole(AccessControl::MANAGER);

    $this->actingAs($administrator)
        ->getJson(route('api.v1.dashboard.index'))
        ->assertOk()
        ->assertJsonPath('availability_scope', 'all')
        ->assertJsonCount(2, 'managers')
        ->assertJsonPath('managers.0.can_change_status', true)
        ->assertJsonPath('managers.1.can_change_status', true);
});

it('requires authentication to load dashboard data', function (): void {
    $this->getJson(route('api.v1.dashboard.index'))
        ->assertUnauthorized();
});

it('renders the dashboard with its data component for an authenticated manager', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $chat = JivoChat::factory()->create([
        'assigned_user_id' => $manager->id,
        'status' => 'active',
    ]);

    $this->actingAs($manager)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertViewIs('dashboard')
        ->assertSee('dashboard-app')
        ->assertSee(route('api.v1.dashboard.index'));

    $this->get(route('chat.index', ['chat_id' => $chat->id]))
        ->assertOk()
        ->assertSee('data-initial-chat-id="'.$chat->id.'"', false);
});

it('opens an active chat by id and hides chats outside the manager scope', function (): void {
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $otherManager = User::factory()->create();
    $otherManager->assignRole(AccessControl::MANAGER);
    $chat = JivoChat::factory()->create([
        'accepted_at' => null,
        'assigned_user_id' => $manager->id,
        'status' => 'active',
    ]);
    JivoChat::factory()->create([
        'assigned_user_id' => $otherManager->id,
        'status' => 'active',
    ]);

    $this->actingAs($manager)
        ->getJson(route('api.v1.chats.active-summary', ['chat' => $chat]))
        ->assertOk()
        ->assertJsonPath('data.id', $chat->id)
        ->assertJsonPath('data.status', 'active')
        ->assertJsonPath('data.can_use_chat_actions', false);

    $this->getJson(route('api.v1.chats.active-summary', [
        'chat' => JivoChat::query()
            ->where('assigned_user_id', $otherManager->id)
            ->firstOrFail(),
    ]))->assertNotFound();
});

it('updates a manager availability status within permitted scope', function (): void {
    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $salesManager->id]);
    $manager = User::factory()->create(['status' => 'available']);
    $manager->assignRole(AccessControl::MANAGER);
    $department->users()->attach($manager);

    $this->actingAs($salesManager)
        ->patchJson(route('api.v1.dashboard.managers.status', ['user' => $manager]), [
            'status' => 'pause',
        ])
        ->assertOk()
        ->assertJsonPath('manager.id', $manager->id)
        ->assertJsonPath('manager.status', 'pause');

    $this->assertDatabaseHas('users', [
        'id' => $manager->id,
        'status' => 'pause',
    ]);

    $this->actingAs($manager)
        ->patchJson(route('api.v1.dashboard.managers.status', ['user' => $manager]), [
            'status' => 'vacation',
        ])
        ->assertOk()
        ->assertJsonPath('manager.status', 'vacation');

    $this->assertDatabaseHas('users', [
        'id' => $manager->id,
        'status' => 'vacation',
    ]);
});

it('forbids managers and sales managers from changing availability outside their scope', function (): void {
    $salesManager = User::factory()->create();
    $salesManager->assignRole(AccessControl::SALES_MANAGER);
    $department = Department::factory()->create(['rop_id' => $salesManager->id]);
    $outsideDepartment = Department::factory()->create();

    $manager = User::factory()->create(['status' => 'available']);
    $manager->assignRole(AccessControl::MANAGER);
    $outsideDepartment->users()->attach($manager);

    $this->actingAs($salesManager)
        ->patchJson(route('api.v1.dashboard.managers.status', ['user' => $manager]), [
            'status' => 'vacation',
        ])
        ->assertForbidden();

    $otherManager = User::factory()->create(['status' => 'available']);
    $otherManager->assignRole(AccessControl::MANAGER);
    $this->actingAs($otherManager)
        ->patchJson(route('api.v1.dashboard.managers.status', ['user' => $manager]), [
            'status' => 'sick',
        ])
        ->assertForbidden();

    $this->assertDatabaseHas('users', [
        'id' => $manager->id,
        'status' => 'available',
    ]);
});

it('allows administrators to change any manager status and rejects unsupported statuses', function (): void {
    $administrator = User::factory()->create();
    $administrator->assignRole(AccessControl::ADMINISTRATOR);
    $manager = User::factory()->create(['status' => 'available']);
    $manager->assignRole(AccessControl::MANAGER);

    $this->actingAs($administrator)
        ->patchJson(route('api.v1.dashboard.managers.status', ['user' => $manager]), [
            'status' => 'sick',
        ])
        ->assertOk()
        ->assertJsonPath('manager.status', 'sick');

    $this->patchJson(route('api.v1.dashboard.managers.status', ['user' => $manager]), [
        'status' => 'unavailable',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['status']);

    $this->assertDatabaseHas('users', [
        'id' => $manager->id,
        'status' => 'sick',
    ]);
});
