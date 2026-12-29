<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Older MySQL installs used auto-increment IDs before class_students was introduced.
    public function up(): void
    {
        if (! in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'])) {
            return;
        }

        $children = ['class_schedules', 'lesson_plans'];
        if (Schema::getColumnType('class_management', 'id') === 'bigint') {
            foreach ($children as $child) {
                if (Schema::getForeignKeys($child)) {
                    Schema::table($child, fn (Blueprint $table) => $table->dropForeign(['class_management_id']));
                }
            }

            Schema::table('class_management', fn (Blueprint $table) => $table->string('id')->change());
        }

        foreach ($children as $child) {
            if (Schema::getColumnType($child, 'class_management_id') === 'bigint') {
                Schema::table($child, fn (Blueprint $table) => $table->string('class_management_id')->change());
            }
            if (! Schema::getForeignKeys($child)) {
                Schema::table($child, fn (Blueprint $table) => $table->foreign('class_management_id')
                    ->references('id')->on('class_management')->cascadeOnDelete());
            }
        }
    }

    public function down(): void
    {
        // The base migrations already require strings. New alphanumeric IDs cannot be cast back.
    }
};
