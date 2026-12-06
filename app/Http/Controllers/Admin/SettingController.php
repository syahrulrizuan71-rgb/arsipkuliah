<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSystemSettingsRequest;
use App\Services\SystemSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(SystemSettingService $settingService): View
    {
        return view('admin.settings.index', $settingService->getEditableSettings());
    }

    public function update(
        UpdateSystemSettingsRequest $request,
        SystemSettingService $settingService,
    ): RedirectResponse {
        $settingService->updateSettings(
            data: [
                'default_quota_mb' => (int) $request->validated('default_quota_mb'),
                'max_file_size_mb' => (int) $request->validated('max_file_size_mb'),
                'trash_retention_days' => (int) $request->validated('trash_retention_days'),
                'allowed_extensions' => $request->parsedAllowedExtensions(),
            ],
            admin: $request->user(),
            request: $request,
        );

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Pengaturan sistem berhasil diperbarui.');
    }
}
