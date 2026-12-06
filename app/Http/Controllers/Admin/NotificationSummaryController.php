<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\NotificationSummaryService;
use Illuminate\Http\JsonResponse;

class NotificationSummaryController extends Controller
{
    public function __invoke(NotificationSummaryService $notifications): JsonResponse
    {
        return response()
            ->json($notifications->forAdmin())
            ->header('Cache-Control', 'no-store, private');
    }
}
