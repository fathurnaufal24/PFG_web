<?php

namespace App\Http\Controllers;

use App\Models\ClassTypeSetting;
use App\Models\PurchaseSetting;
use Illuminate\Validation\ValidationException;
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

        return Inertia::render('Setting/Index', [
            'classTypes' => $settings,
            'purchaseSettings' => PurchaseSetting::current()->except(['id']),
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
    }

    private function authorizeAdmin(): void
    {
        if (auth()->user()->role !== 'admin') {
            abort(403);
        }
    }
}
