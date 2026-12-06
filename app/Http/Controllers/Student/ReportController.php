<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\DuplicateReportException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreReportRequest;
use App\Models\Archive;
use App\Services\ModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public function store(
        StoreReportRequest $request,
        Archive $archive,
        ModerationService $moderationService,
    ): RedirectResponse {
        Gate::authorize('report', $archive);

        try {
            $moderationService->submitReport(
                reporter: $request->user(),
                archive: $archive,
                data: $request->validated(),
                request: $request,
            );
        } catch (DuplicateReportException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Laporan Anda berhasil dikirim dan arsip sedang menunggu peninjauan Administrator.');
    }
}
