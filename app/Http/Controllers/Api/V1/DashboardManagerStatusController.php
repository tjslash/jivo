<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\UpdateDashboardManagerStatusRequest;
use App\Logging\AuditLogger;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class DashboardManagerStatusController extends Controller
{
    /**
     * Изменяет статус доступности менеджера с учётом его отдела и прав.
     *
     * @param  UpdateDashboardManagerStatusRequest  $request  Запрос с новой информацией о статусе менеджера.
     * @param  User  $user  Менеджер, статус которого изменяется.
     * @param  AuditLogger  $auditLogger  Логгер для записи изменений статуса.
     */
    public function update(
        UpdateDashboardManagerStatusRequest $request,
        User $user,
        AuditLogger $auditLogger,
    ): JsonResponse {
        $actor = $request->user();
        abort_unless($actor instanceof User, 401);

        $previousStatus = $user->status->value;
        $newStatus = (string) $request->validated('status');

        if ($previousStatus !== $newStatus) {
            $user->update(['status' => $newStatus]);
            $departmentId = $user->departments()
                ->orderBy('departments.id')
                ->value('departments.id');

            $auditLogger->record(
                'user.status_changed',
                $user,
                [
                    'old' => $previousStatus,
                    'new' => $newStatus,
                ],
                $actor,
                $departmentId === null ? null : (int) $departmentId,
            );
        }

        $user->refresh();

        return response()->json([
            'manager' => [
                'id' => $user->id,
                'status' => $user->status->value,
            ],
        ]);
    }
}
