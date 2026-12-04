<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {

            $table->foreignId('customer_id')
                ->constrained('users');

            $table->foreignId('family_member_id')
                ->nullable()
                ->constrained('family_members')
                ->nullOnDelete();

            $table->foreignId('pharmacist_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('delivery_agent_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('prescription_id')
                ->nullable()
                ->constrained('prescriptions')
                ->nullOnDelete();

            $table->foreignId('address_id')
                ->constrained('addresses');

            $table->dateTime('order_date');
            $table->decimal('total_amount', 10, 2);
            $table->string('status');
            $table->string('delivery_otp', 6)->nullable();
            $table->string('recipient_name', 120);
            $table->dateTime('delivered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['family_member_id']);
            $table->dropForeign(['pharmacist_id']);
            $table->dropForeign(['delivery_agent_id']);
            $table->dropForeign(['prescription_id']);
            $table->dropForeign(['address_id']);

            $table->dropColumn([
                'customer_id',
                'family_member_id',
                'pharmacist_id',
                'delivery_agent_id',
                'prescription_id',
                'address_id',
                'order_date',
                'total_amount',
                'status',
                'delivery_otp',
                'recipient_name',
                'delivered_at',
            ]);
        });
    }
};