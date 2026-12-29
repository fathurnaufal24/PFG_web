<?php

use App\Models\OfferingTimeSetting;

test('offering time setting defines the four expected periods', function () {
    expect(OfferingTimeSetting::PERIODS)->toBe([
        'Morning',
        'Afternoon',
        'Evening',
        'Night',
    ]);
});

test('offering time setting defaults contain valid 24-hour times for every period', function () {
    foreach (OfferingTimeSetting::PERIODS as $period) {
        $defaults = OfferingTimeSetting::DEFAULTS[$period] ?? [];
        expect($defaults)->not->toBeEmpty();

        foreach ($defaults as $time) {
            expect($time)->toMatch('/^([01]\d|2[0-3]):[0-5]\d$/');
        }
    }
});

test('normalizeTimes deduplicates and sorts 24-hour times ascending', function () {
    $normalized = OfferingTimeSetting::normalizeTimes([
        '10:00',
        '08:00',
        '09:30',
        '08:00',
        '09:00',
    ]);

    expect($normalized)->toBe(['08:00', '09:00', '09:30', '10:00']);
});
