<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\NotificationSummaryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationSummaryController extends Controller
{
    public function __invoke(Request $request, NotificationSummaryService $notifications): JsonResponse
    {
        return response()
            ->json($notifications->forStudent($request->user()))
            ->header('Cache-Control', 'no-store, private');
    }
}
