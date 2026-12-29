<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClassStudent extends Model
{
    use HasFactory;

    protected $table = 'class_students';

    protected $fillable = [
        'class_management_id',
        'student_id',
        'status', // 'pending', 'enrolled', 'rejected'
        'notes',
        'trial_course_id', 'trial_until', 'amount', 'proof_path', 'submitted_at',
        'reviewed_by', 'reviewed_at', 'attempt',
    ];

    protected $hidden = ['proof_path'];

    protected $casts = ['submitted_at' => 'datetime'];

    public function scopeReserved($query)
    {
        return $query->whereIn('status', ['pending', 'enrolled']);
    }

    public function hasAccess(): bool
    {
        return $this->status === 'enrolled'
            && $this->classManagement->status === 'active'
            && (! $this->trial_until || $this->trial_until >= now('Asia/Jakarta')->toDateString());
    }

    public function sessions()
    {
        return $this->classManagement->schedules
            ->filter(fn ($s) => ! $this->trial_until || $s->schedule_at->toDateString() <= $this->trial_until)
            ->sortBy('schedule_at')->values();
    }

    public function classManagement()
    {
        return $this->belongsTo(ClassManagement::class, 'class_management_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }
}
