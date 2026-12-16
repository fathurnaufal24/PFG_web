<?php

namespace Database\Seeders;

use App\Models\ClassOffering;
use App\Models\ClassOfferingTeacher;
use App\Models\ClassTypeSetting;
use App\Models\Course;
use App\Models\Curriculum;
use App\Models\Notification;
use App\Models\OfferingTimeSetting;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

class ClassOfferingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $curriculum = Curriculum::first();
        if (!$curriculum) {
            return;
        }

        // Ensure default ClassTypeSetting rows exist
        foreach (['trial' => 5, 'regular' => 8, 'private' => 1] as $type => $maxStudent) {
            ClassTypeSetting::firstOrCreate(
                ['type' => $type],
                ['max_student' => $maxStudent]
            );
        }

        // Ensure default OfferingTimeSetting rows exist
        foreach (OfferingTimeSetting::DEFAULTS as $period => $times) {
            OfferingTimeSetting::firstOrCreate(
                ['period' => $period],
                ['times' => $times]
            );
        }
        $timeOptions = OfferingTimeSetting::optionsByPeriod();

        $courseEqd = Course::where('subject', 'EQD')->first();
        $courseQv = Course::where('subject', 'QV')->first();
        $courseIf = Course::where('subject', 'IF')->first();

        $teachers = Teacher::orderBy('id')->get();
        $teacher1 = $teachers->get(0);
        $teacher2 = $teachers->get(1);

        // 1. Open offering with deadline + 1 pending application from teacher1
        if ($courseEqd) {
            $eqdOffering = ClassOffering::firstOrCreate(
                [
                    'course_id' => $courseEqd->id,
                    'period' => 1,
                    'order' => 1,
                    'type' => 'regular',
                ],
                [
                    'curriculum_id' => $curriculum->id,
                    'level' => 1,
                    'student' => ClassTypeSetting::maxStudentFor('regular'),
                    'schedule_at' => now()->addDays(14)->setTime(9, 0),
                    'close_offering' => now()->addDays(10)->setTime(17, 0),
                    'note' => 'Penawaran kelas reguler EQD untuk periode 1.',
                    'preferences' => [
                        ['day' => 'Monday', 'time' => 'Morning', 'hour' => $timeOptions['Morning'][0] ?? '09:00'],
                        ['day' => 'Wednesday', 'time' => 'Afternoon', 'hour' => $timeOptions['Afternoon'][0] ?? '13:00'],
                    ],
                    'is_archived' => false,
                ]
            );

            if ($teacher1) {
                ClassOfferingTeacher::firstOrCreate(
                    [
                        'class_offering_id' => $eqdOffering->id,
                        'teacher_id' => $teacher1->id,
                    ],
                    [
                        'status' => 'pending',
                        'selected_preference' => 0,
                        'approved_at' => null,
                    ]
                );
            }
        }

        // 2. Open offering without deadline
        if ($courseQv) {
            ClassOffering::firstOrCreate(
                [
                    'course_id' => $courseQv->id,
                    'period' => 1,
                    'order' => 1,
                    'type' => 'trial',
                ],
                [
                    'curriculum_id' => $curriculum->id,
                    'level' => 2,
                    'student' => ClassTypeSetting::maxStudentFor('trial'),
                    'schedule_at' => null,
                    'close_offering' => null,
                    'note' => 'Penawaran kelas trial Quranic Vibrance tanpa batas waktu lamaran.',
                    'preferences' => [
                        ['day' => 'Tuesday', 'time' => 'Evening', 'hour' => $timeOptions['Evening'][0] ?? '16:00'],
                        ['day' => 'Thursday', 'time' => 'Night', 'hour' => $timeOptions['Night'][0] ?? '19:00'],
                    ],
                    'is_archived' => false,
                ]
            );
        }

        // 3. Archived offering accepted by teacher2 (matching IF-3.3)
        if ($courseIf && $teacher2) {
            $ifOffering = ClassOffering::firstOrCreate(
                [
                    'course_id' => $courseIf->id,
                    'period' => 3,
                    'order' => 3,
                    'type' => 'regular',
                ],
                [
                    'curriculum_id' => $curriculum->id,
                    'level' => 1,
                    'student' => ClassTypeSetting::maxStudentFor('regular'),
                    'schedule_at' => now()->next('Wednesday')->setTime(13, 0),
                    'close_offering' => now()->subDays(2)->setTime(17, 0),
                    'note' => 'Penawaran kelas Islamic Finance yang telah diterima guru.',
                    'preferences' => [
                        ['day' => 'Wednesday', 'time' => 'Afternoon', 'hour' => '13:00'],
                    ],
                    'is_archived' => true,
                ]
            );

            ClassOfferingTeacher::firstOrCreate(
                [
                    'class_offering_id' => $ifOffering->id,
                    'teacher_id' => $teacher2->id,
                ],
                [
                    'status' => 'accepted',
                    'selected_preference' => 0,
                    'approved_at' => now()->subDay(),
                ]
            );

            Notification::firstOrCreate(
                [
                    'user_id' => $teacher2->user_id,
                    'type' => 'class_offering_accepted',
                    'title' => 'Selamat anda diterima!',
                ],
                [
                    'text' => 'Selamat, anda telah diterima untuk offering IF (Lvl. 1). Silakan cek Class Management untuk detailnya.',
                    'href' => '/classmanagement',
                    'read' => false,
                ]
            );
        }
    }
}
