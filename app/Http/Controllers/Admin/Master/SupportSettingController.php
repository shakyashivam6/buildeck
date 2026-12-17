<?php

namespace App\Http\Controllers\Admin\Master;

use App\Http\Controllers\Controller;
use App\Models\SupportSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SupportSettingController extends Controller
{
    /**
     * Display the customer support contact settings page.
     */
    public function index(): Response
    {
        $setting = SupportSetting::current()->load('updatedBy:id,name');

        return Inertia::render('Admin/Master/SupportSetting/index', [
            'supportSetting' => [
                'id' => $setting->id,
                'title' => $setting->title,
                'subtitle' => $setting->subtitle,
                'phone' => $setting->phone,
                'whatsapp' => $setting->whatsapp,
                'email' => $setting->email,
                'updated_at' => $setting->updated_at?->toDateTimeString(),
                'updated_by_name' => $setting->updatedBy?->name,
            ],
        ]);
    }

    /**
     * Update the customer support contact settings.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
        ]);

        $setting = SupportSetting::current();
        $setting->update([
            'title' => trim($validated['title']),
            'subtitle' => trim($validated['subtitle']),
            'phone' => trim($validated['phone']),
            'whatsapp' => trim($validated['whatsapp']),
            'email' => trim($validated['email']),
            'updated_by' => $request->user()?->id,
        ]);

        return back()->with('success', 'Support contact settings updated successfully!');
    }
}
