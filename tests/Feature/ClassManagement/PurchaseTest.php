<?php

use App\Models\ClassManagement;
use App\Models\ClassStudent;
use App\Models\ClassTypeSetting;
use App\Models\Course;
use App\Models\PurchaseSetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;

function purchasingStudent(): User
{
    $user = User::factory()->create(['role' => 'student']);
    $user->student()->create(['name' => $user->name]);

    return $user;
}

function uploadPayment(int $amount = 125000): array
{
    return ['amount' => $amount, 'proof' => UploadedFile::fake()->create('bukti.pdf', 8, 'application/pdf')];
}

beforeEach(function () {
    Storage::fake('local');
    $this->student = purchasingStudent();
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->teacher = User::factory()->create(['role' => 'teacher']);
    $teacher = $this->teacher->teacher()->create(['first_name' => 'Guru', 'performance' => 80]);
    $course = Course::factory()->create(['subject' => 'EQD']);
    foreach (['trial', 'private', 'regular', 'trial'] as $i => $type) {
        $class = ClassManagement::factory()->create([
            'type' => $type, 'teacher_id' => $teacher->id, 'course_id' => $course->id,
            'period' => 1, 'order' => $i + 1, 'student' => ClassTypeSetting::maxStudentFor($type),
            'status' => 'active', 'meeting_url' => 'https://example.org/class',
        ]);
        foreach (range(1, 5) as $number) {
            $class->schedules()->create(['meeting_number' => $number, 'schedule_at' => now()->addWeeks($number)]);
        }
    }
    $this->settings = ['private_price' => 125000, 'regular_price' => 85000, 'bank' => 'Test', 'account_number' => '001234', 'account_name' => 'Portal', 'trial_sessions' => 3];
    PurchaseSetting::current()->update($this->settings);
});

it('enrolls a trial immediately and closes access after the third meeting', function () {
    $this->actingAs($this->student)->get('/classoffering')->assertRedirect('/purchases');
    $this->get('/purchases')->assertInertia(fn (Page $p) => $p->component('Purchases/Index')
        ->has('classes', 4)->missing('classes.0.meeting_url'));
    $this->post('/purchases/EQD-1.1')->assertRedirect('/classmanagement/EQD-1.1');
    $this->assertDatabaseHas('class_students', ['status' => 'enrolled', 'amount' => null, 'proof_path' => null]);
    $this->get('/classmanagement/EQD-1.1')->assertInertia(fn (Page $p) => $p->component('Purchases/Classroom')
        ->has('classData.sessions', 3)->where('classData.meeting_url', 'https://example.org/class')->missing('classData.students'));
    $this->get('/dashboard')->assertInertia(fn (Page $p) => $p->has('studentData.enrolled_classes', 1)
        ->where('studentData.stats.next_schedule.meeting_number', 1));
    $this->post('/purchases/EQD-1.4')->assertSessionHasErrors('order');
    $this->travel(22)->days();
    $this->get('/classmanagement/EQD-1.1')->assertForbidden();
    $this->get('/dashboard')->assertInertia(fn (Page $p) => $p->has('studentData.expired_trials', 1)
        ->has('studentData.enrolled_classes', 0)->where('studentData.stats.next_schedule', null));
    $this->get('/classmanagement')->assertInertia(fn (Page $p) => $p->where('classes.0.accessible', false));
});

it('requires admin verification, allows a corrected proof and prevents stale decisions', function () {
    $this->actingAs($this->student)->post('/purchases/EQD-1.2', uploadPayment())->assertRedirect('/purchases');
    $order = ClassStudent::sole();
    $original = $order->proof_path;
    Storage::disk('local')->assertExists($original);
    $this->get('/dashboard')->assertInertia(fn (Page $p) => $p->where('studentData.stats.pending_count', 1));
    $this->get('/classmanagement/EQD-1.2')->assertForbidden();
    $this->get('/classmanagement/EQD-1.2/schedule')->assertForbidden();
    $this->get("/payments/$order->id/proof")->assertForbidden();
    $this->post("/payments/$order->id/review", ['decision' => 'approve', 'attempt' => 1])->assertForbidden();
    $this->actingAs($this->admin)->get('/payments')->assertInertia(fn (Page $p) => $p->has('payments', 1)->missing('payments.0.proof_path'));
    $this->get("/payments/$order->id/proof")->assertOk();
    $this->post("/payments/$order->id/review", ['decision' => 'reject', 'attempt' => 1])->assertSessionHasErrors('reason');
    $this->post("/payments/$order->id/review", ['decision' => 'reject', 'attempt' => 1, 'reason' => 'Buram'])->assertSessionHasNoErrors();
    $this->actingAs($this->student)->get('/classmanagement/EQD-1.2')->assertForbidden();
    $this->get('/purchases')->assertInertia(fn (Page $p) => $p->where('orders.0.reason', 'Buram'));
    $this->post('/purchases/EQD-1.2', uploadPayment())->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($original);
    $this->actingAs($this->admin)->post("/payments/$order->id/review", ['decision' => 'approve', 'attempt' => 1])->assertSessionHasErrors('decision');
    $this->post("/payments/$order->id/review", ['decision' => 'approve', 'attempt' => 2])->assertSessionHasNoErrors();
    $this->post("/payments/$order->id/review", ['decision' => 'reject', 'reason' => 'Ulang', 'attempt' => 2])->assertSessionHasErrors('decision');
    $this->assertDatabaseCount('class_students', 1);
    $this->assertDatabaseCount('notifications', 2);
    $this->actingAs($this->student)->get('/classmanagement/EQD-1.2')->assertOk();
    $this->actingAs(purchasingStudent())->get('/classmanagement/EQD-1.2')->assertForbidden();
    $this->actingAs($this->teacher)->get('/classmanagement/EQD-1.2')->assertInertia(fn (Page $p) => $p->has('classData.students', 1));
});

it('reserves remaining seats including pending reviews without duplicate orders', function () {
    expect(ClassTypeSetting::maxStudentFor('private'))->toBe(2)
        ->and(ClassTypeSetting::maxStudentFor('regular'))->toBe(10);
    $this->actingAs($this->student)->post('/purchases/EQD-1.2', uploadPayment())->assertSessionHasNoErrors();
    $this->post('/purchases/EQD-1.2', uploadPayment())->assertSessionHasErrors('order');
    $this->actingAs(purchasingStudent())->post('/purchases/EQD-1.2', uploadPayment())->assertSessionHasNoErrors();
    $this->actingAs(purchasingStudent())->post('/purchases/EQD-1.2', uploadPayment())->assertSessionHasErrors('order');
    $this->assertDatabaseCount('class_students', 2);
    expect(Storage::disk('local')->allFiles())->toHaveCount(2);
});

it('validates prices, uploads, availability and permissions', function () {
    $this->actingAs($this->teacher)->get('/purchases')->assertForbidden();
    $this->actingAs($this->student)->get('/payments')->assertForbidden();
    $this->put('/settings/purchases', $this->settings)->assertForbidden();
    $this->post('/purchases/EQD-1.3')->assertSessionHasErrors('proof');
    $this->post('/purchases/EQD-1.3', ['amount' => 85000, 'proof' => UploadedFile::fake()->create('hello.txt', 1, 'text/plain')])->assertSessionHasErrors('proof');
    $this->post('/purchases/EQD-1.3', ['amount' => 85000, 'proof' => UploadedFile::fake()->create('large.pdf', 2049, 'application/pdf')])->assertSessionHasErrors('proof');
    $this->post('/purchases/EQD-1.3', uploadPayment(1))->assertSessionHasErrors('order');
    PurchaseSetting::current()->update(['bank' => null]);
    $this->post('/purchases/EQD-1.3', uploadPayment(85000))->assertSessionHasErrors('order');
    ClassManagement::whereKey('EQD-1.1')->update(['status' => 'inactive']);
    $this->post('/purchases/EQD-1.1')->assertSessionHasErrors('order');
    $this->travel(8)->days();
    $this->post('/purchases/EQD-1.4')->assertSessionHasErrors('order');
    $this->assertDatabaseCount('class_students', 0);
});

it('uses admin settings for subsequent trials, meeting links and prices', function () {
    $this->actingAs($this->admin)->get('/settings')->assertOk();
    $this->put('/settings/class-types', ['settings' => [['type' => 'regular', 'max_student' => 11]]])->assertSessionHasErrors('settings');
    $this->put('/settings/purchases', ['trial_sessions' => 2] + $this->settings)->assertSessionHasNoErrors();
    $this->put('/classmanagement/EQD-1.1/meeting', ['meeting_url' => 'https://example.org/new'])->assertSessionHasNoErrors();
    $this->actingAs($this->student)->post('/purchases/EQD-1.1')->assertSessionHasNoErrors();
    $this->get('/classmanagement/EQD-1.1')->assertInertia(fn (Page $p) => $p->has('classData.sessions', 2)->where('classData.meeting_url', 'https://example.org/new'));
    $this->post('/purchases/EQD-1.3', uploadPayment(85000))->assertSessionHasNoErrors();
    $this->actingAs($this->admin)->post('/classmanagement/EQD-1.3/set-time', [
        'start_date' => now()->addDays(2)->toDateString(), 'start_time' => '09:00',
    ])->assertSessionHasErrors('error');
    $this->delete('/classmanagement/EQD-1.3')->assertSessionHasErrors('error');
});
