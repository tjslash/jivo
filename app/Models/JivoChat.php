<?php

namespace App\Models;

use App\Enums\ChatListPeriod;
use App\Enums\JivoChatStatus;
use Carbon\Carbon;
use Database\Factories\JivoChatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $jivo_chat_id
 * @property string $jivo_client_id
 * @property int $client_id
 * @property int|null $assigned_user_id
 * @property int|null $department_id
 * @property string $channel_id
 * @property string|null $channel_type
 * @property string $url
 * @property string $status
 * @property Carbon|null $accepted_at
 * @property Carbon|null $finished_at
 * @property array<string, mixed> $meta
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['jivo_chat_id', 'jivo_client_id', 'client_id', 'assigned_user_id', 'department_id', 'channel_id', 'channel_type', 'url', 'status', 'accepted_at', 'finished_at', 'meta'])]
class JivoChat extends Model
{
    /** @use HasFactory<JivoChatFactory> */
    use HasFactory;

    /**
     * Приведение значений атрибутов к определённым типам.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'jivo_chat_id' => 'integer',
        'client_id' => 'integer',
        'assigned_user_id' => 'integer',
        'department_id' => 'integer',
        'meta' => 'array',
        'accepted_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    /**
     * Возвращает клиента, которому принадлежит чат.
     *
     * @return BelongsTo<JivoClient, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(JivoClient::class, 'client_id', 'id');
    }

    /**
     * Возвращает назначенного менеджера.
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    /**
     * Возвращает отдел, которому принадлежит чат.
     *
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Возвращает все сообщения, связанные с чатом.
     *
     * @return HasMany<JivoMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(JivoMessage::class, 'chat_id');
    }

    /**
     * Возвращает оценки, оставленные для чата.
     *
     * @return HasMany<JivoChatRating, $this>
     */
    public function ratings(): HasMany
    {
        return $this->hasMany(JivoChatRating::class, 'jivo_chat_id', 'jivo_chat_id');
    }

    /**
     * Возвращает обращения CRM, созданные для чата.
     *
     * @return HasMany<CrmRequest, $this>
     */
    public function crmRequests(): HasMany
    {
        return $this->hasMany(CrmRequest::class, 'chat_id');
    }

    /**
     * Возвращает состояние автоматического бота для чата.
     *
     * @return HasOne<BotSession, $this>
     */
    public function botSession(): HasOne
    {
        return $this->hasOne(BotSession::class, 'chat_id');
    }

    /**
     * Определяет, должен ли бот продолжать диалог в этом чате.
     *
     * Бот отвечает, пока у чата есть его сессия, чат не закрыт и менеджер не назначен.
     */
    public function isHandledByBot(): bool
    {
        return $this->assigned_user_id === null
            && $this->status !== JivoChatStatus::Closed->value
            && $this->botSession()->exists();
    }

    /**
     * Ограничивает список чатов переданными фильтрами.
     *
     * @param  Builder<JivoChat>  $query  Построитель запроса чатов.
     * @param  array{status?: string, channel?: string, period?: string, search?: string}  $filters  Фильтры списка.
     * @return Builder<JivoChat> Запрос с применёнными фильтрами.
     */
    public function scopeFilterForList(Builder $query, array $filters): Builder
    {
        $status = JivoChatStatus::tryFrom($filters['status'] ?? '');

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        if (isset($filters['channel']) && $filters['channel'] !== '') {
            $query->where('channel_type', $filters['channel']);
        }

        $query->forPeriod(
            ChatListPeriod::tryFrom($filters['period'] ?? '') ?? ChatListPeriod::All,
        );

        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $escapedSearch = str_replace(
                ['\\', '%', '_'],
                ['\\\\', '\\%', '\\_'],
                $search,
            );
            $pattern = '%'.$escapedSearch.'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereHas('client', function (Builder $clientQuery) use ($pattern): void {
                    $clientQuery
                        ->where('name', 'like', $pattern)
                        ->orWhere('phone', 'like', $pattern);
                })->orWhereHas('messages', function (Builder $messageQuery) use ($pattern): void {
                    $messageQuery->where('text', 'like', $pattern);
                });
            });
        }

        return $query;
    }

    /**
     * Ограничивает выборку чатов выбранным периодом.
     *
     * @param  Builder<JivoChat>  $query  Построитель запроса чатов.
     * @param  ChatListPeriod  $period  Период выборки.
     * @return Builder<JivoChat> Запрос с ограничением по периоду.
     */
    public function scopeForPeriod(Builder $query, ChatListPeriod $period): Builder
    {
        $today = now()->startOfDay();

        match ($period) {
            ChatListPeriod::Today => $query->whereBetween('created_at', [
                $today,
                $today->copy()->endOfDay(),
            ]),
            ChatListPeriod::Yesterday => $query->whereBetween('created_at', [
                $today->copy()->subDay(),
                $today->copy()->subDay()->endOfDay(),
            ]),
            ChatListPeriod::ThreeDays => $query->where('created_at', '>=', $today->copy()->subDays(2)),
            ChatListPeriod::Week => $query->where('created_at', '>=', $today->copy()->subDays(6)),
            ChatListPeriod::Month => $query->where('created_at', '>=', $today->copy()->subMonth()),
            ChatListPeriod::ThreeMonths => $query->where('created_at', '>=', $today->copy()->subMonths(3)),
            ChatListPeriod::SixMonths => $query->where('created_at', '>=', $today->copy()->subMonths(6)),
            ChatListPeriod::Year => $query->where('created_at', '>=', $today->copy()->subYear()),
            ChatListPeriod::All => null,
        };

        return $query;
    }
}
