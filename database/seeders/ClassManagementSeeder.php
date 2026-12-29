<?php

namespace Database\Seeders;

use App\Models\ClassManagement;
use App\Models\ClassSchedule;
use App\Models\ClassTypeSetting;
use App\Models\Course;
use App\Models\LessonPlan;
use App\Models\OfferingTimeSetting;
use App\Models\Teacher;
use Illuminate\Database\Seeder;

class ClassManagementSeeder extends Seeder
{
    public function run(): void
    {
        $courses = Course::all();
        $teachers = Teacher::all();

        if ($courses->isEmpty() || $teachers->isEmpty()) {
            return;
        }

        // Ensure default ClassTypeSetting rows exist
        foreach (['trial' => 5, 'regular' => 8, 'private' => 1] as $type => $maxStudent) {
            ClassTypeSetting::firstOrCreate(
                ['type' => $type],
                ['max_student' => $maxStudent]
            );
        }

        $timeOptions = OfferingTimeSetting::optionsByPeriod();
        $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $periods = OfferingTimeSetting::PERIODS;
        $statuses = ['inactive', 'active', 'report', 'pm', 'ended'];
        $types = ['trial', 'regular', 'private'];

        // Track next free order per (course_id, period) so IDs never collide
        $nextOrder = [];

        for ($i = 0; $i < 20; $i++) {
            $course = $courses[$i % $courses->count()];
            $teacher = $teachers[$i % $teachers->count()];
            $periodNum = ($i % 4) + 1;
            $key = "{$course->id}-{$periodNum}";
            $order = $nextOrder[$key] ?? 1;

            while (ClassManagement::whereKey("{$course->subject}-{$periodNum}.{$order}")->exists()) {
                $order++;
            }
            $nextOrder[$key] = $order + 1;

            $type = $types[$i % count($types)];
            $status = $statuses[$i % count($statuses)];
            $day = $days[$i % count($days)];
            $timePeriod = $periods[$i % count($periods)];
            $hours = $timeOptions[$timePeriod] ?? [];
            $hour = !empty($hours) ? $hours[0] : '09:00';
            $preferredTime = "{$timePeriod} ({$hour})";

            [$hourInt, $minInt] = array_map('intval', explode(':', $hour));

            if ($status === 'inactive' && $i % 2 === 0) {
                // Inactive awaiting Admin Set Time
                $sessionCount = 0;
                $scheduleAt = null;
            } else {
                $sessionCount = ($i % 5) + 6; // 6-10 sessions
                $scheduleAt = now()->next($day)->setTime($hourInt, $minInt);
            }

            $class = ClassManagement::create([
                'course_id' => $course->id,
                'teacher_id' => $teacher->id,
                'level' => ($i % 5) + 1,
                'period' => $periodNum,
                'order' => $order,
                'type' => $type,
                'session' => $sessionCount,
                'student' => ClassTypeSetting::maxStudentFor($type),
                'schedule_at' => $scheduleAt,
                'preferred_day' => $day,
                'preferred_time' => $preferredTime,
                'note' => "Sample class {$course->subject} periode {$periodNum}.{$order}",
                'status' => $status,
            ]);

            if ($scheduleAt !== null) {
                for ($m = 1; $m <= $sessionCount; $m++) {
                    ClassSchedule::create([
                        'class_management_id' => $class->id,
                        'meeting_number' => $m,
                        'schedule_at' => $scheduleAt->copy()->addWeeks($m - 1),
                    ]);
                }
            }

            if ($status !== 'inactive') {
                LessonPlan::create([
                    'class_management_id' => $class->id,
                    'cdev' => ['c1', 'c2', 'c3'],
                    'model' => 'Project Based Learning',
                    'method' => 'Discussion & Practice',
                    'purpose' => "Membangun pemahaman materi {$course->subject} level {$class->level}.",
                    'output' => 'Tugas proyek dan latihan mingguan.',
                    'outcome' => 'Siswa mampu mengaplikasikan konsep yang dipelajari.',
                ]);
            }
        }
    }
}
