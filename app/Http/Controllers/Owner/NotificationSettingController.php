<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\UpdateNotificationSettingRequest;
use App\Models\NotificationSetting;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class NotificationSettingController extends Controller
{
    public function index(): Response
    {
        $settings = NotificationSetting::current();

        return Inertia::render('Owner/Notifications/Settings', [
            'settings' => [
                'triggers' => $settings->triggers,
                'priority_mode' => $settings->priority_mode,
                'recipient_roles' => $settings->recipient_roles,
                'due_soon_hours' => $settings->due_soon_hours,
            ],
            'availableTriggers' => NotificationSetting::TRIGGERS,
            'priorityModes' => NotificationSetting::PRIORITY_MODES,
            'recipientRoles' => NotificationSetting::RECIPIENT_ROLES,
        ]);
    }

    public function update(UpdateNotificationSettingRequest $request): RedirectResponse
    {
        $settings = NotificationSetting::current();
        $settings->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Pengaturan notifikasi berhasil disimpan.');
    }
}
