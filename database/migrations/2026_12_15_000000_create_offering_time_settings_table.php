<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('offering_time_settings', function (Blueprint $table) {
            $table->id();
            $table->string('period')->unique(); // 'Morning', 'Afternoon', 'Evening', 'Night'
            $table->json('times');
            $table->timestamps();
        });

        $now = now();
        DB::table('offering_time_settings')->insert([
            ['period' => 'Morning', 'times' => json_encode(['08:00', '09:00', '10:00']), 'created_at' => $now, 'updated_at' => $now],
            ['period' => 'Afternoon', 'times' => json_encode(['12:00', '13:00', '14:00']), 'created_at' => $now, 'updated_at' => $now],
            ['period' => 'Evening', 'times' => json_encode(['15:00', '16:00', '17:00']), 'created_at' => $now, 'updated_at' => $now],
            ['period' => 'Night', 'times' => json_encode(['19:00', '20:00']), 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('offering_time_settings');
    }
};
