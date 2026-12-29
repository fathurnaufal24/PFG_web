<?php

namespace Database\Seeders;

use App\Models\Course;
use Illuminate\Database\Seeder;

class CourseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $courses = [
            ['subject' => 'EQD', 'description' => 'Emotional Quotient Development'],
            ['subject' => 'QV', 'description' => 'Quranic Vibrance'],
            ['subject' => 'LP', 'description' => 'Language Project'],
            ['subject' => 'CPF', 'description' => 'Coaching Positive Future'],
            ['subject' => 'STEM', 'description' => 'STEM Creativity'],
            ['subject' => 'IF', 'description' => 'Islamic Finance'],
            ['subject' => 'ILC', 'description' => 'Islamic Leadership and Collaboration'],
        ];

        foreach ($courses as $course) {
            Course::firstOrCreate(
                ['subject' => $course['subject']],
                ['description' => $course['description']]
            );
        }
    }
}
