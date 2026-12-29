<?php

namespace App\Http\Controllers;

use App\Models\ClassManagement;
use App\Models\ClassStudent;
use App\Models\ClassTypeSetting;
use App\Models\Course;
use App\Models\Notification;
use App\Models\PurchaseSetting;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class PurchaseController extends Controller
{
    private function student(): Student
    {
        $user = auth()->user();
        abort_unless($user->role === 'student' && $user->student, 403);

        return $user->student;
    }

    public function index()
    {
        $student = $this->student();
        $settings = PurchaseSetting::current();
        $orders = $student->registrations();
        $byClass = $orders->keyBy('class_management_id');

        $classes = ClassManagement::where('status', 'active')->whereNotNull('teacher_id')
            ->whereIn('type', ClassTypeSetting::TYPES)
            ->with(['course', 'teacher', 'schedules'])
            ->withCount(['classStudents as reserved' => fn ($q) => $q->reserved()])
            ->orderBy('schedule_at')->get()
            ->filter(fn ($c) => $this->openForRegistration($c))
            ->map(function ($class) use ($settings, $byClass) {
                $order = $byClass->get($class->id);
                $trial = $class->type === 'trial';

                return $class->classroomSummary() + [
                    'capacity' => $class->capacity(),
                    'remaining' => max(0, $class->capacity() - $class->reserved),
                    'sessions' => $trial ? min($class->schedules->count(), $settings->trial_sessions) : $class->schedules->count(),
                    'price' => $order?->amount ?? $settings->priceFor($class->type),
                    'status' => $order?->status,
                ];
            })->values();

        return Inertia::render('Purchases/Index', [
            'courses' => Course::orderBy('subject')->get(['id', 'subject']),
            'classes' => $classes,
            'destination' => $settings->destination(),
            'orders' => $orders->map(fn ($order) => $order->classManagement->classroomSummary() + [
                'status' => $order->status,
                'amount' => $order->amount,
                'reason' => $order->status === 'rejected' ? $order->notes : null,
                'accessible' => $order->hasAccess(),
                'trial_until' => $order->trial_until,
            ]),
        ]);
    }

    private function openForRegistration(ClassManagement $class): bool
    {
        // Set Time stores local WIB wall time in a DATETIME column.
        $first = $class->schedules->min('schedule_at');

        return $class->status === 'active' && $class->teacher_id && $first
            && $first->toDateTimeString() > now('Asia/Jakarta')->toDateTimeString();
    }

    public function store(Request $request, ClassManagement $classmanagement)
    {
        $student = $this->student();
        $trial = $classmanagement->type === 'trial';
        $validated = $request->validate([
            'proof' => $trial ? 'prohibited' : 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'amount' => $trial ? 'prohibited' : 'required|integer|min:1',
        ], [
            'proof.mimes' => 'Gunakan bukti transfer JPG, PNG atau PDF.',
            'proof.uploaded' => 'Bukti gagal diunggah. Ukuran maksimal 2 MB.',
            'proof.max' => 'Ukuran bukti transfer maksimal 2 MB.',
        ]);

        $path = null;
        $oldPath = null;
        try {
            DB::transaction(function () use ($student, $classmanagement, $trial, $validated, &$path, &$oldPath) {
                Student::lockForUpdate()->findOrFail($student->id);
                $class = ClassManagement::lockForUpdate()->findOrFail($classmanagement->id);
                $settings = PurchaseSetting::current();
                $order = $student->classStudents()->firstOrNew(['class_management_id' => $class->id]);

                if ($class->type !== $classmanagement->type || ! $this->openForRegistration($class)) {
                    throw ValidationException::withMessages(['order' => 'Pendaftaran kelas ini sudah ditutup.']);
                }
                if ($order->exists && $order->status !== 'rejected') {
                    throw ValidationException::withMessages(['order' => 'Kamu sudah mendaftar kelas ini.']);
                }
                if ($class->classStudents()->reserved()->count() >= $class->capacity()) {
                    throw ValidationException::withMessages(['order' => 'Kuota kelas sudah penuh.']);
                }

                if ($trial) {
                    if ($student->classStudents()->where('trial_course_id', $class->course_id)->exists()) {
                        throw ValidationException::withMessages(['order' => 'Trial hanya sekali untuk setiap mata pelajaran.']);
                    }

                    $last = $class->schedules->sortBy('schedule_at')->take($settings->trial_sessions)->last();
                    $order->fill([
                        'trial_course_id' => $class->course_id,
                        'trial_until' => $last->schedule_at->toDateString(),
                        'status' => 'enrolled',
                    ]);
                } else {
                    $amount = $order->amount ?? $settings->priceFor($class->type);
                    if (! $settings->destination() || ! $amount || (int) $validated['amount'] !== $amount) {
                        throw ValidationException::withMessages(['order' => 'Periksa kembali nominal dan rekening pembayaran terbaru.']);
                    }

                    $oldPath = $order->proof_path;
                    $path = $validated['proof']->store('payment-proofs', 'local');
                    if (! $path) {
                        throw ValidationException::withMessages(['proof' => 'Bukti gagal disimpan. Coba unggah kembali.']);
                    }
                    $order->fill([
                        'status' => 'pending', 'amount' => $amount, 'proof_path' => $path,
                        'submitted_at' => now(), 'attempt' => $order->attempt + 1,
                        'reviewed_by' => null, 'reviewed_at' => null, 'notes' => null,
                    ]);
                }
                $order->save();
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }
        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return $trial
            ? redirect()->route('classmanagement.show', $classmanagement)->with('success', 'Trial gratis dimulai. Selamat belajar!')
            : redirect()->route('purchases')->with('success', 'Bukti terkirim. Tunggu verifikasi admin di riwayat pembelian.');
    }

    public function payments()
    {
        abort_unless(auth()->user()->role === 'admin', 403);

        $payments = ClassStudent::whereNotNull('proof_path')->with(['student.user', 'classManagement.course'])
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest('submitted_at')
            ->get()->map(fn ($order) => [
                'id' => $order->id, 'name' => $order->student->name, 'email' => $order->student->user->email,
                'classId' => $order->class_management_id, 'subject' => $order->classManagement->course->subject,
                'type' => $order->classManagement->type, 'level' => $order->classManagement->level,
                'amount' => $order->amount, 'status' => $order->status, 'reason' => $order->status === 'rejected' ? $order->notes : null,
                'attempt' => $order->attempt, 'submitted' => $order->submitted_at->timezone('Asia/Jakarta')->format('d M Y, H:i'),
            ]);

        return Inertia::render('Purchases/Payments', ['payments' => $payments]);
    }

    public function proof(ClassStudent $order)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        abort_unless($order->proof_path && Storage::disk('local')->exists($order->proof_path), 404);

        return Storage::disk('local')->response($order->proof_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function review(Request $request, ClassStudent $order)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'attempt' => 'required|integer|min:1',
            'reason' => 'required_if:decision,reject|nullable|string|max:500',
        ]);
        $approve = $data['decision'] === 'approve';

        DB::transaction(function () use ($order, $data, $approve) {
            $class = ClassManagement::lockForUpdate()->findOrFail($order->class_management_id);
            $order = ClassStudent::lockForUpdate()->findOrFail($order->id);
            if ($order->status !== 'pending' || ! $order->proof_path || $order->attempt !== (int) $data['attempt']) {
                throw ValidationException::withMessages(['decision' => 'Bukti sudah diproses atau berubah. Muat ulang halaman.']);
            }
            if ($approve && ($class->status !== 'active' || $class->classStudents()->reserved()->count() > $class->capacity()
                || ! Storage::disk('local')->exists($order->proof_path))) {
                throw ValidationException::withMessages(['decision' => 'Periksa status kelas, kuota, dan file bukti sebelum menyetujui.']);
            }

            $order->update([
                'status' => $approve ? 'enrolled' : 'rejected',
                'notes' => $approve ? null : $data['reason'],
                'reviewed_at' => now(), 'reviewed_by' => auth()->id(),
            ]);
            Notification::create([
                'user_id' => $order->student->user_id,
                'type' => 'payment',
                'title' => $approve ? 'Pembayaran disetujui' : 'Pembayaran ditolak',
                'text' => $approve ? "Kelas {$class->id} sudah bisa kamu buka." : "Kelas {$class->id} — {$order->notes}",
                'href' => $approve ? route('classmanagement.show', $class, false) : '/purchases',
                'read' => false,
            ]);
        });

        return back()->with('success', $approve ? 'Pembayaran disetujui. Akses kelas dibuka.' : 'Pembayaran ditolak. Alasan sudah dikirim ke siswa.');
    }
}
