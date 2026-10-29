<?php

use App\Enums\CrmRequestStatus;
use App\Jobs\SendCrmRequest;
use App\Models\CrmRequest;
use App\Models\JivoChat;
use App\Models\User;
use App\Support\AccessControl;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->seed(AccessControlSeeder::class);
});

it('stores a CRM request linked to chat, client and manager and queues sending', function (): void {
    Bus::fake();
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $chat = JivoChat::factory()->create(['assigned_user_id' => $manager->id, 'status' => 'accepted']);

    $this->actingAs($manager)
        ->postJson(route('api.v1.chats.crm-requests.store', $chat), [
            'phone' => '+79991234567',
            'name' => 'Иван',
            'title' => 'Подделанный заголовок',
            'email' => 'ivan@example.com',
        ])
        ->assertCreated();

    $crmRequest = CrmRequest::query()->firstOrFail();
    expect($crmRequest->title)->toBe('Обращение в Jivo №'.$chat->jivo_chat_id)
        ->and($crmRequest->chat_id)->toBe($chat->id)
        ->and($crmRequest->client_id)->toBe($chat->client_id)
        ->and($crmRequest->user_id)->toBe($manager->id)
        ->and($crmRequest->status)->toBe(CrmRequestStatus::Pending);
    Bus::assertDispatched(SendCrmRequest::class, fn (SendCrmRequest $job): bool => $job->crmRequestId === $crmRequest->id);
});

it('validates required fields and email format', function (): void {
    Bus::fake();
    $manager = User::factory()->create();
    $manager->assignRole(AccessControl::MANAGER);
    $chat = JivoChat::factory()->create(['assigned_user_id' => $manager->id]);

    $this->actingAs($manager)
        ->postJson(route('api.v1.chats.crm-requests.store', $chat), ['email' => 'bad'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['phone', 'name', 'email']);
    Bus::assertNothingDispatched();
});

it('hides the chat from managers who cannot view it', function (): void {
    Bus::fake();
    $chat = JivoChat::factory()->create();

    $this->actingAs(User::factory()->create())
        ->postJson(route('api.v1.chats.crm-requests.store', $chat), ['phone' => '1', 'name' => 'A'])
        ->assertNotFound();
    expect(CrmRequest::query()->count())->toBe(0);
});

it('sends the request to the configured CRM url and marks it sent', function (): void {
    config(['services.crm.api_key' => 'test-key']);
    config(['services.crm.create_request_url' => 'http://crm.test/index.php?option=com_api&task=createRequest']);
    Http::fake(['crm.test/*' => Http::response(['id' => 7])]);
    $crmRequest = CrmRequest::factory()->create([
        'user_id' => User::factory()->create(['joomla_group_id' => 78])->id,
    ]);

    (new SendCrmRequest($crmRequest->id))->handle();

    Http::assertSent(fn ($request): bool => $request->url() === 'http://crm.test/index.php?option=com_api&task=createRequest'
        && $request->header('X-Api-Key') === ['test-key']
        && $request['title'] === $crmRequest->title
        && $request['phone'] === $crmRequest->phone
        && $request['order_group'] === 78);
    expect($crmRequest->fresh()->status)->toBe(CrmRequestStatus::Sent)
        ->and($crmRequest->fresh()->response)->toBe(['id' => 7]);
});

it('marks the request failed when sending finally fails', function (): void {
    $crmRequest = CrmRequest::factory()->create();

    (new SendCrmRequest($crmRequest->id))->failed(new RuntimeException('timeout'));

    expect($crmRequest->fresh()->status)->toBe(CrmRequestStatus::Failed)
        ->and($crmRequest->fresh()->error)->toBe('timeout');
});
