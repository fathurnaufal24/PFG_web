<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('trial_sessions')->default(3);
            $table->unsignedInteger('private_price')->nullable();
            $table->unsignedInteger('regular_price')->nullable();
            $table->string('bank')->nullable();
            $table->string('account_number')->nullable();
            $table->string('account_name')->nullable();
        });
        DB::table('purchase_settings')->insert(['id' => 1]);

        Schema::table('class_management', function (Blueprint $table) {
            $table->string('meeting_url', 2048)->nullable();
        });

        Schema::table('class_students', function (Blueprint $table) {
            $table->unsignedBigInteger('trial_course_id')->nullable();
            $table->unique(['student_id', 'trial_course_id']);
            $table->date('trial_until')->nullable();
            $table->unsignedInteger('amount')->nullable();
            $table->string('proof_path')->nullable();
            $table->unsignedInteger('attempt')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
        });

        foreach (['trial' => 5, 'regular' => 10, 'private' => 2] as $type => $limit) {
            $old = ['trial' => 5, 'regular' => 8, 'private' => 1][$type];
            $settings = DB::table('class_type_settings')->where('type', $type);
            $current = $settings->value('max_student');
            if ($current == $old || ($type !== 'trial' && $current > $limit)) {
                $settings->update(['max_student' => $limit]);
            }
            foreach (['class_management', 'class_offerings'] as $name) {
                DB::table($name)->where('type', $type)->where(function ($query) use ($type, $old, $limit) {
                    $query->where('student', 0);
                    if ($type !== 'trial') {
                        $query->orWhere('student', $old)->orWhere('student', '>', $limit);
                    }
                })->update(['student' => $settings->value('max_student')]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('class_students', function (Blueprint $table) {
            $table->dropUnique(['student_id', 'trial_course_id']);
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['trial_course_id', 'trial_until', 'amount', 'attempt', 'proof_path', 'submitted_at', 'reviewed_at']);
        });
        Schema::table('class_management', fn (Blueprint $table) => $table->dropColumn('meeting_url'));
        Schema::dropIfExists('purchase_settings');
    }
};
