<?php

use App\Enums\BookingStatus;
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
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index()->constrained('users')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('customer_email')->nullable();
            $table->string('sport');
            $table->date('booking_date')->index();
            $table->decimal('amount', 10, 2);
            $table->string('status')->default(BookingStatus::Pending->value)->index();
            $table->string('receipt_path')->nullable();
            $table->string('receipt_name')->nullable();
            $table->text('block_reason')->nullable();
            $table->timestamps();

            $table->index(['sport', 'booking_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
