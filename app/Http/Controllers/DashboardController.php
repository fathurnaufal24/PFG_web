<?php

namespace App\Http\Controllers;

use App\Models\ClassManagement;
use App\Models\Teacher;
use App\Models\Student;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $role = $user->role;
        $teacherData = null;
        $studentData = null;
        $isAdmin = false;
        $stats = [];

        if ($role === 'admin') {
            $isAdmin = true;
            $teacherData = null;
            $stats = [
                'totalClasses' => ClassManagement::count(),
                'totalTeachers' => Teacher::count(),
                'totalStudents' => Student::count(),
            ];
        } else if ($role === 'teacher') {
            $user->load('teacher');
            $teacherData = $user->teacher;
        } else if ($role === 'student') {
            $user->load('student');
            $student = $user->student;

            if ($student) {
                $orders = $student->registrations();
                $active = $orders->filter->hasAccess();
                $pending = $orders->where('status', 'pending');
                $continued = $orders->filter(fn ($o) => ! $o->trial_until && in_array($o->status, ['pending', 'enrolled']))
                    ->pluck('classManagement.course_id');
                $next = $active->flatMap(fn ($order) => $order->sessions()->map(fn ($session) => [
                    'subject' => $order->classManagement->course->subject,
                    'meeting_number' => $session->meeting_number,
                    'date' => $session->schedule_at,
                ]))->filter(fn ($s) => $s['date']->toDateTimeString() >= now('Asia/Jakarta')->toDateTimeString())
                    ->sortBy('date')->first();
                if ($next) {
                    $next['date'] = $next['date']->locale('id')->translatedFormat('l, d F Y - H.i').' WIB';
                }

                $studentData = [
                    'id' => $student->id,
                    'name' => $student->name,
                    'enrolled_classes' => $active->map(fn ($o) => $o->classManagement->classroomSummary())->values(),
                    'pending_classes' => $pending->map(fn ($o) => $o->classManagement->classroomSummary())->values(),
                    'expired_trials' => $orders->filter(fn ($o) => $o->trial_until && ! $o->hasAccess() && ! $continued->contains($o->trial_course_id))
                        ->map(fn ($o) => $o->classManagement->classroomSummary())->values(),
                    'rejected_count' => $orders->where('status', 'rejected')->count(),
                    'stats' => [
                        'enrolled_count' => $active->count(),
                        'pending_count' => $pending->count(),
                        'next_schedule' => $next,
                    ],
                ];
            }
        }

        return Inertia::render('Dashboard', [
            'teacherData' => $teacherData,
            'studentData' => $studentData,
            'stats' => $stats,
            'isAdmin' => $isAdmin,
            'userRole' => $role,
            'userName' => $user->name,
        ]);
    }
}
