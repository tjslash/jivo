<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    /**
     * Возвращает показатели дашборда и доступные статусы менеджеров.
     */
    public function index(Request $request, DashboardService $dashboardService): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json($dashboardService->getDashboardData($user));
    }
}
