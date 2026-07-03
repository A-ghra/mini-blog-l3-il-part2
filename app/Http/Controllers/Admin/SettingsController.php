<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private SettingsService $settingsService,
        private ActivityLogService $activityLogService
    ) {}

    public function index(): View
    {
        $this->settingsService->seedDefaults();

        $settings = Setting::orderBy('group')->orderBy('key')->get()->groupBy('group');

        return view('admin.settings.index', compact('settings'));
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $this->settingsService->setMany($request->validated('settings'));

        $this->activityLogService->log(
            'settings_updated',
            'Paramètres système mis à jour',
            $request->user(),
            'info'
        );

        return back()->with('success', 'Paramètres enregistrés.');
    }
}
