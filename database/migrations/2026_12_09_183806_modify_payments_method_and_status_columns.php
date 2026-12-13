<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('method', [
                'cash',
                'card',
                'online'
            ])->change();

            $table->enum('status', [
                'pending',
                'paid',
                'failed'
            ])->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('method')->change();
            $table->string('status')->change();
        });
    }
};
