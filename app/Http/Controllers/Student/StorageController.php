<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\StorageQuotaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorageController extends Controller
{
    public function __invoke(Request $request, StorageQuotaService $quotaService): View
    {
        return view('student.storage.index', $quotaService->getStorageBreakdown($request->user()));
    }
}
