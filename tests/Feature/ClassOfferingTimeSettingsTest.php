<?php

use App\Models\ClassManagement;
use App\Models\ClassOffering;
use App\Models\ClassOfferingTeacher;
use App\Models\Course;
use App\Models\OfferingTimeSetting;
use App\Models\Teacher;
use App\Models\User;

it('allows admin to view and update offering time settings', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get('/settings')
        ->assertOk();

    $response = $this->actingAs($admin)->put('/settings/offering-times', [
        'periods' => [
            ['period' => 'Morning', 'times' => ['10:00', '09:00', '09:00']],
            ['period' => 'Afternoon', 'times' => ['13:00', '12:00']],
            ['period' => 'Evening', 'times' => ['16:00']],
            ['period' => 'Night', 'times' => []],
        ],
    ]);

    $response->assertRedirect();
    expect(OfferingTimeSetting::timesFor('Morning'))->toBe(['09:00', '10:00']);
    expect(OfferingTimeSetting::timesFor('Afternoon'))->toBe(['12:00', '13:00']);
    expect(OfferingTimeSetting::timesFor('Night'))->toBe([]);
});

it('forbids non-admin from updating offering time settings and rejects invalid time formats', function () {
    $teacher = User::factory()->create(['role' => 'teacher']);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($teacher)
        ->put('/settings/offering-times', [
            'periods' => [['period' => 'Morning', 'times' => ['09:00']]],
        ])
        ->assertForbidden();

    $this->actingAs($admin)
        ->put('/settings/offering-times', [
            'periods' => [
                ['period' => 'Morning', 'times' => ['25:00']],
            ],
        ])
        ->assertSessionHasErrors(['periods.0.times.0']);

    $this->actingAs($admin)
        ->put('/settings/offering-times', [
            'periods' => [
                ['period' => 'Morning', 'times' => ['1:00 PM']],
            ],
        ])
        ->assertSessionHasErrors(['periods.0.times.0']);
});

it('validates preference hour against configured settings on store and update', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $course = Course::factory()->create();

    OfferingTimeSetting::updateOrCreate(['period' => 'Morning'], ['times' => ['09:00', '10:00']]);
    OfferingTimeSetting::updateOrCreate(['period' => 'Night'], ['times' => []]);

    // Missing hour when period has configured options
    $this->actingAs($admin)
        ->post('/classoffering', [
            'course_id' => $course->id,
            'level' => 1,
            'period' => '2026-Q4',
            'order' => 1,
            'type' => 'regular',
            'preferences' => [
                ['day' => 'Monday', 'time' => 'Morning', 'hour' => null],
            ],
            'has_deadline' => false,
        ])
        ->assertSessionHasErrors(['preferences.0.hour']);

    // Unconfigured hour
    $this->actingAs($admin)
        ->post('/classoffering', [
            'course_id' => $course->id,
            'level' => 1,
            'period' => '2026-Q4',
            'order' => 1,
            'type' => 'regular',
            'preferences' => [
                ['day' => 'Monday', 'time' => 'Morning', 'hour' => '07:00'],
            ],
            'has_deadline' => false,
        ])
        ->assertSessionHasErrors(['preferences.0.hour']);

    // Valid store with configured hour & empty-configured Night
    $this->actingAs($admin)
        ->post('/classoffering', [
            'course_id' => $course->id,
            'level' => 1,
            'period' => '2026-Q4',
            'order' => 1,
            'type' => 'regular',
            'preferences' => [
                ['day' => 'Monday', 'time' => 'Morning', 'hour' => '09:00'],
                ['day' => 'Tuesday', 'time' => 'Night', 'hour' => null],
            ],
            'has_deadline' => false,
        ])
        ->assertRedirect('/classoffering');

    $offering = ClassOffering::firstOrFail();

    // Remove 09:00 from Settings, then update other field while keeping legacy 09:00
    OfferingTimeSetting::updateOrCreate(['period' => 'Morning'], ['times' => ['10:00']]);

    $this->actingAs($admin)
        ->put('/classoffering/' . $offering->id, [
            'course_id' => $course->id,
            'level' => 2,
            'period' => '2026-Q4',
            'order' => 1,
            'type' => 'regular',
            'preferences' => [
                ['day' => 'Monday', 'time' => 'Morning', 'hour' => '09:00'],
            ],
            'has_deadline' => false,
        ])
        ->assertRedirect('/classoffering');
});

it('stores formatted preferred_time with 24-hour time when approving teacher', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $teacherUser = User::factory()->create(['role' => 'teacher']);
    $teacher = Teacher::create([
        'user_id' => $teacherUser->id,
        'first_name' => 'Budi',
        'last_name' => 'Santoso',
        'card_number' => '11223344',
        'performance' => 90,
    ]);
    $course = Course::factory()->create(['subject' => 'TEST']);

    $offering = ClassOffering::create([
        'curriculum_id' => 1,
        'course_id' => $course->id,
        'level' => 1,
        'period' => 1,
        'order' => 1,
        'type' => 'regular',
        'student' => 8,
        'preferences' => [
            ['day' => 'Wednesday', 'time' => 'Afternoon', 'hour' => '13:00'],
        ],
        'is_archived' => false,
    ]);

    $application = ClassOfferingTeacher::create([
        'class_offering_id' => $offering->id,
        'teacher_id' => $teacher->id,
        'status' => 'pending',
        'selected_preference' => 0,
    ]);

    $this->actingAs($admin)
        ->post("/classoffering/{$offering->id}/approve/{$application->id}")
        ->assertRedirect('/classoffering');

    $class = ClassManagement::where('course_id', $course->id)->firstOrFail();
    expect($class->preferred_day)->toBe('Wednesday');
    expect($class->preferred_time)->toBe('Afternoon (13:00)');
});
