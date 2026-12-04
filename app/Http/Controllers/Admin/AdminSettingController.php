<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PlatformSettingsRequest;
use App\Services\AuditLogService;
use App\Services\PlatformSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminSettingController extends Controller
{
    public function __construct(
        private readonly PlatformSettingService $settingService,
        private readonly AuditLogService $auditLogService,
    ) {}

    public function edit(): View
    {
        $definitions = $this->settingService->definitions();
        $values = $this->settingService->allValues();

        return view('admin.settings.edit', compact('definitions', 'values'));
    }

    public function update(PlatformSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $before = $this->settingService->allValues();

        $this->settingService->updateMany($validated);

        $this->auditLogService->log(
            actor: $request->user(),
            action: 'settings.updated',
            subjectType: 'PlatformSettings',
            subjectId: null,
            metadata: ['before' => $before, 'after' => $validated],
            ipAddress: $request->ip(),
        );

        return redirect()->route('admin.settings.edit')->with('status', 'Platform XP reward settings updated.');
    }
}
