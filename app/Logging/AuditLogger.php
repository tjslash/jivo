<?php

namespace App\Logging;

use App\Models\Department;
use App\Models\DistributionRule;
use App\Models\JivoChat;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AuditLogger
{
    /**
     * Передаёт событие в специальный канал аудита.
     *
     * @param  string  $action  Действие, которое нужно зафиксировать.
     * @param  Model|null  $entity  Сущность, к которой относится действие.
     * @param  array<string, mixed>  $payload  Дополнительные сведения о действии.
     * @param  User|null  $actor  Пользователь, совершивший действие.
     * @param  int|null  $departmentId  Идентификатор отдела, к которому относится действие.
     */
    public function record(
        string $action,
        ?Model $entity = null,
        array $payload = [],
        ?User $actor = null,
        ?int $departmentId = null,
    ): void {
        $actor ??= Auth::user() instanceof User ? Auth::user() : null;
        $departmentId ??= $this->departmentId($entity);
        $request = app()->bound('request') ? app('request') : null;

        if ($request instanceof Request) {
            $payload = array_merge($payload, array_filter([
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent() === null
                    ? null
                    : Str::limit($request->userAgent(), 1024, ''),
                'url' => $request->url(),
            ], static fn (mixed $value): bool => $value !== null));
        }

        Log::channel('audit')->info($action, [
            'user_id' => $actor?->getKey(),
            'department_id' => $departmentId,
            'entity_type' => $entity?->getMorphClass(),
            'entity_id' => $entity?->getKey(),
            'payload' => $payload,
        ]);
    }

    /**
     * Определяет идентификатор отдела для переданной сущности.
     *
     * @param  Model|null  $entity  Сущность, для которой нужно определить отдел.
     * @return int|null Идентификатор отдела или null, если не удалось определить.
     */
    private function departmentId(?Model $entity): ?int
    {
        if ($entity instanceof Department) {
            return (int) $entity->getKey();
        }

        if ($entity instanceof JivoChat) {
            return $entity->department_id;
        }

        if ($entity instanceof DistributionRule) {
            return $entity->department_id;
        }

        $departmentId = $entity?->getAttribute('department_id');

        return is_numeric($departmentId) ? (int) $departmentId : null;
    }
}
