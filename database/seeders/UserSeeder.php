<?php

namespace Database\Seeders;

use App\Models\ClassManagement;
use App\Models\ClassSchedule;
use App\Models\ClassStudent;
use App\Models\ClassTypeSetting;
use App\Models\Course;
use App\Models\LessonPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Ensure default ClassTypeSetting rows exist
        foreach (['trial' => 5, 'regular' => 8, 'private' => 1] as $type => $maxStudent) {
            ClassTypeSetting::firstOrCreate(
                ['type' => $type],
                ['max_student' => $maxStudent]
            );
        }

        // Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@localhost.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );
        $admin->curriculum()->firstOrCreate(
            ['user_id' => $admin->id],
            [
                'first_name' => 'Admin',
                'last_name' => 'Kurikulum',
            ]
        );

        // Courses (safe fallback if UserSeeder is run standalone)
        $courseStem = Course::firstOrCreate(
            ['subject' => 'STEM'],
            ['description' => 'STEM Creativity']
        );
        $courseIf = Course::firstOrCreate(
            ['subject' => 'IF'],
            ['description' => 'Islamic Finance']
        );
        $courseIlc = Course::firstOrCreate(
            ['subject' => 'ILC'],
            ['description' => 'Islamic Leadership and Collaboration']
        );

        // Teacher 1
        $teacherUser1 = User::firstOrCreate(
            ['email' => 'teacher1@localhost.com'],
            [
                'name' => 'Guru Besar',
                'password' => Hash::make('teacher123'),
                'role' => 'teacher',
                'email_verified_at' => now(),
            ]
        );
        $teacher1 = $teacherUser1->teacher()->firstOrCreate(
            ['user_id' => $teacherUser1->id],
            [
                'first_name' => 'Guru Besar',
                'pob' => 'Jakarta',
                'dob' => '1988-05-12',
                'domicile' => 'Jakarta Selatan',
                'card_number' => '1234567890',
                'performance' => 67.67,
            ]
        );

        // Teacher 2
        $teacherUser2 = User::firstOrCreate(
            ['email' => 'teacher2@localhost.com'],
            [
                'name' => 'Guru Sedang',
                'password' => Hash::make('teacher123'),
                'role' => 'teacher',
                'email_verified_at' => now(),
            ]
        );
        $teacher2 = $teacherUser2->teacher()->firstOrCreate(
            ['user_id' => $teacherUser2->id],
            [
                'first_name' => 'Guru Sedang',
                'pob' => 'Bandung',
                'dob' => '1991-08-20',
                'domicile' => 'Bandung',
                'card_number' => '2345678901',
                'performance' => 82.50,
            ]
        );

        // Teacher 3
        $teacherUser3 = User::firstOrCreate(
            ['email' => 'teacher3@localhost.com'],
            [
                'name' => 'Guru Kecil',
                'password' => Hash::make('teacher123'),
                'role' => 'teacher',
                'email_verified_at' => now(),
            ]
        );
        $teacher3 = $teacherUser3->teacher()->firstOrCreate(
            ['user_id' => $teacherUser3->id],
            [
                'first_name' => 'Guru Kecil',
                'pob' => 'Surabaya',
                'dob' => '1994-11-03',
                'domicile' => 'Surabaya',
                'card_number' => '3456789012',
                'performance' => 91.25,
            ]
        );

        // Student 1
        $studentUser1 = User::firstOrCreate(
            ['email' => 'student1@localhost.com'],
            [
                'name' => 'Muhammad Al-Fatih',
                'password' => Hash::make('student123'),
                'role' => 'student',
                'email_verified_at' => now(),
            ]
        );
        $student1 = $studentUser1->student()->firstOrCreate(
            ['user_id' => $studentUser1->id],
            ['name' => 'Muhammad Al-Fatih']
        );

        // Student 2
        $studentUser2 = User::firstOrCreate(
            ['email' => 'student2@localhost.com'],
            [
                'name' => 'Reza Alfian',
                'password' => Hash::make('student123'),
                'role' => 'student',
                'email_verified_at' => now(),
            ]
        );
        $student2 = $studentUser2->student()->firstOrCreate(
            ['user_id' => $studentUser2->id],
            ['name' => 'Reza Alfian']
        );

        // Student 3
        $studentUser3 = User::firstOrCreate(
            ['email' => 'student3@localhost.com'],
            [
                'name' => 'Aisyah Putri',
                'password' => Hash::make('student123'),
                'role' => 'student',
                'email_verified_at' => now(),
            ]
        );
        $student3 = $studentUser3->student()->firstOrCreate(
            ['user_id' => $studentUser3->id],
            ['name' => 'Aisyah Putri']
        );

        // Sample Class 1: STEM-1.1 (inactive, awaiting Admin Set Time)
        $stemClassId = 'STEM-1.1';
        if (!ClassManagement::whereKey($stemClassId)->exists()) {
            ClassManagement::create([
                'course_id' => $courseStem->id,
                'teacher_id' => $teacher1->id,
                'level' => 1,
                'period' => 1,
                'order' => 1,
                'type' => 'trial',
                'session' => 0,
                'student' => ClassTypeSetting::maxStudentFor('trial'),
                'schedule_at' => null,
                'preferred_day' => 'Monday',
                'preferred_time' => 'Morning (09:00)',
                'note' => 'Kelas trial untuk pengenalan STEM Creativity.',
                'status' => 'inactive',
            ]);
        }

        // Sample Class 2: IF-3.3 (active, with 10 weekly schedules & lesson plan)
        $ifClassId = 'IF-3.3';
        $ifStart = now()->next('Wednesday')->setTime(13, 0);
        if (!ClassManagement::whereKey($ifClassId)->exists()) {
            ClassManagement::create([
                'course_id' => $courseIf->id,
                'teacher_id' => $teacher2->id,
                'level' => 1,
                'period' => 3,
                'order' => 3,
                'type' => 'regular',
                'session' => 10,
                'student' => ClassTypeSetting::maxStudentFor('regular'),
                'schedule_at' => $ifStart,
                'preferred_day' => 'Wednesday',
                'preferred_time' => 'Afternoon (13:00)',
                'note' => 'Kelas reguler Islamic Finance periode 3.',
                'status' => 'active',
            ]);
        }
        for ($m = 1; $m <= 10; $m++) {
            ClassSchedule::firstOrCreate(
                ['class_management_id' => $ifClassId, 'meeting_number' => $m],
                ['schedule_at' => $ifStart->copy()->addWeeks($m - 1)]
            );
        }
        LessonPlan::firstOrCreate(
            ['class_management_id' => $ifClassId],
            [
                'cdev' => ['c1', 'c2', 'c3'],
                'model' => 'Project Based Learning',
                'method' => 'Discussion & Case Study',
                'purpose' => 'Siswa memahami konsep dasar keuangan syariah dalam kehidupan sehari-hari.',
                'output' => 'Rencana anggaran pribadi berbasis prinsip syariah.',
                'outcome' => 'Siswa mampu membedakan transaksi halal dan ribawi secara mandiri.',
            ]
        );

        // Sample Class 3: ILC-1.2 (report, with 8 weekly schedules & lesson plan)
        $ilcClassId = 'ILC-1.2';
        $ilcStart = now()->next('Friday')->setTime(16, 0);
        if (!ClassManagement::whereKey($ilcClassId)->exists()) {
            ClassManagement::create([
                'course_id' => $courseIlc->id,
                'teacher_id' => $teacher3->id,
                'level' => 1,
                'period' => 1,
                'order' => 2,
                'type' => 'private',
                'session' => 8,
                'student' => ClassTypeSetting::maxStudentFor('private'),
                'schedule_at' => $ilcStart,
                'preferred_day' => 'Friday',
                'preferred_time' => 'Evening (16:00)',
                'note' => 'Kelas private Islamic Leadership and Collaboration.',
                'status' => 'report',
            ]);
        }
        for ($m = 1; $m <= 8; $m++) {
            ClassSchedule::firstOrCreate(
                ['class_management_id' => $ilcClassId, 'meeting_number' => $m],
                ['schedule_at' => $ilcStart->copy()->addWeeks($m - 1)]
            );
        }
        LessonPlan::firstOrCreate(
            ['class_management_id' => $ilcClassId],
            [
                'cdev' => ['c2', 'c4', 'c5'],
                'model' => 'Cooperative Learning',
                'method' => 'Simulation & Mentoring',
                'purpose' => 'Melatih kepemimpinan dan kolaborasi tim berbasis nilai Islam.',
                'output' => 'Presentasi proyek kolaborasi kepemimpinan.',
                'outcome' => 'Siswa mampu memimpin diskusi kelompok dan mengambil keputusan bersama.',
            ]
        );

        // Student Enrollments (class_students)
        ClassStudent::firstOrCreate(
            ['class_management_id' => $ifClassId, 'student_id' => $student1->id],
            ['status' => 'enrolled']
        );
        ClassStudent::firstOrCreate(
            ['class_management_id' => $stemClassId, 'student_id' => $student1->id],
            ['status' => 'pending']
        );
        ClassStudent::firstOrCreate(
            ['class_management_id' => $ifClassId, 'student_id' => $student2->id],
            ['status' => 'enrolled']
        );
        ClassStudent::firstOrCreate(
            ['class_management_id' => $ilcClassId, 'student_id' => $student3->id],
            ['status' => 'enrolled']
        );
    }
}
