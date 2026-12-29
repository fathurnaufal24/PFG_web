<?php

namespace App\Http\Controllers;

use App\Models\ClassTypeSetting;
<<<<<<< HEAD
use App\Models\PurchaseSetting;
use Illuminate\Validation\ValidationException;
=======
use App\Models\OfferingTimeSetting;
>>>>>>> 2e9315733b12b6a1daef0c7493d7364617687664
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
<<<<<<< HEAD
            'purchaseSettings' => PurchaseSetting::current()->except(['id']),
=======
            'offeringTimes' => $offeringTimes,
>>>>>>> 2e9315733b12b6a1daef0c7493d7364617687664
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
            $limit = ClassTypeSetting::LIMITS[$setting['type']];
            if ($setting['max_student'] > $limit) {
                throw ValidationException::withMessages(['settings' => "Kapasitas {$setting['type']} maksimal {$limit} siswa."]);
            }
        }

        foreach ($validated['settings'] as $setting) {
            ClassTypeSetting::updateOrCreate(
                ['type' => $setting['type']],
                ['max_student' => $setting['max_student']]
            );
        }

        return back()->with('success', 'Settings saved. New classes will use these limits.');
    }

<<<<<<< HEAD
    public function updatePurchases(Request $request)
    {
        $this->authorizeAdmin();
        PurchaseSetting::current()->update($request->validate([
            'trial_sessions' => 'required|integer|min:1|max:20',
            'private_price' => 'nullable|integer|min:1|max:1000000000',
            'regular_price' => 'nullable|integer|min:1|max:1000000000',
            'bank' => 'nullable|required_with:private_price,regular_price|string|max:100',
            'account_number' => 'nullable|required_with:private_price,regular_price|digits_between:4,30',
            'account_name' => 'nullable|required_with:private_price,regular_price|string|max:150',
        ]));

        return back()->with('success', 'Pengaturan pembelian disimpan.');
=======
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
>>>>>>> 2e9315733b12b6a1daef0c7493d7364617687664
    }

    private function authorizeAdmin(): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }
    }
}
