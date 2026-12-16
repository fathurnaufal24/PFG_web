<?php

namespace App\Http\Controllers;

use App\Models\ClassTypeSetting;
use App\Models\OfferingTimeSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SettingController extends Controller
{
    public function index()
    {
        $this->authorizeAdmin();

        $settings = collect(ClassTypeSetting::TYPES)->map(fn ($type) => [
            'type' => $type,
            'max_student' => ClassTypeSetting::maxStudentFor($type),
        ]);

        $optionsByPeriod = OfferingTimeSetting::optionsByPeriod();
        $offeringTimes = collect(OfferingTimeSetting::PERIODS)->map(fn ($period) => [
            'period' => $period,
            'times' => $optionsByPeriod[$period] ?? [],
        ])->values();

        return Inertia::render('Setting/Index', [
            'classTypes' => $settings,
            'offeringTimes' => $offeringTimes,
        ]);
    }

    public function updateClassTypes(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*.type' => 'required|string|in:' . implode(',', ClassTypeSetting::TYPES),
            'settings.*.max_student' => 'required|integer|min:1|max:100',
        ]);

        foreach ($validated['settings'] as $setting) {
            ClassTypeSetting::updateOrCreate(
                ['type' => $setting['type']],
                ['max_student' => $setting['max_student']]
            );
        }

        return back()->with('success', 'Settings saved. New classes will use these limits.');
    }

    public function updateOfferingTimes(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'periods' => 'required|array',
            'periods.*.period' => 'required|string|in:' . implode(',', OfferingTimeSetting::PERIODS),
            'periods.*.times' => 'present|array',
            'periods.*.times.*' => ['required', 'string', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
        ]);

        foreach ($validated['periods'] as $item) {
            OfferingTimeSetting::updateOrCreate(
                ['period' => $item['period']],
                ['times' => OfferingTimeSetting::normalizeTimes($item['times'])]
            );
        }

        return back()->with('success', 'Offering time options saved.');
    }

    private function authorizeAdmin(): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }
    }
}
