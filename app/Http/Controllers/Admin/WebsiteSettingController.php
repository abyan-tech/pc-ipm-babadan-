<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\WebsiteSettingsRequest;
use App\Models\ActivityLog;
use App\Models\WebsiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WebsiteSettingController extends Controller
{
    public function edit(): View
    {
        $settings = WebsiteSetting::query()->first()
            ?? new WebsiteSetting(['organization_name' => config('app.name')]);

        return view('admin.website-settings.edit', compact('settings'));
    }

    public function update(WebsiteSettingsRequest $request): RedirectResponse
    {
        $settings = WebsiteSetting::query()->firstOrNew(['singleton' => 1]);
        $settings->fill($request->validated());
        $settings->updated_by = $request->user()->id;
        $settings->save();

        ActivityLog::query()->create([
            'user_id' => $request->user()->id,
            'activity' => 'website.settings_updated',
            'description' => 'Informasi profil dan kontak website diperbarui.',
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('admin.website-settings.edit')
            ->with('status', 'Informasi website berhasil diperbarui.');
    }
}
