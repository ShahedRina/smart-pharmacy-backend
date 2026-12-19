
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medication_schedules', function (Blueprint $table) {
            $table->dropColumn('days_of_week');
        });

        Schema::table('medication_schedules', function (Blueprint $table) {
            $table->json('days_of_week');
        });
    }

    public function down(): void
    {
        Schema::table('medication_schedules', function (Blueprint $table) {
            $table->dropColumn('days_of_week');
        });

        Schema::table('medication_schedules', function (Blueprint $table) {
            $table->set('days_of_week', [
                'saturday',
                'sunday',
                'monday',
                'tuesday',
                'wednesday',
                'thursday',
                'friday',
            ]);
        });
    }
};
