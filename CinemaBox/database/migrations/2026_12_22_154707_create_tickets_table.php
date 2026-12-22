<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('screening_id')->constrained('screenings');
            $table->string('booking_reference', 36)->index();
            $table->string('first_name', 50);
            $table->string('last_name', 50);
            $table->string('country_code', 5)->default('+356');
            $table->string('mobile_number', 20);
            $table->string('seat_number', 3);
            $table->decimal('ticket_price', 6, 2)->default(8.00);
            $table->string('status', 20)->default('Reserved');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
