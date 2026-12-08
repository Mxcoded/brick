<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_cancellations', function (Blueprint $table) {
            $table->id();
            $table->morphs('cancellable');
            $table->foreignId('booking_id')->nullable()->constrained('bookings')->nullOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained('registrations')->nullOnDelete();

            $table->timestamp('cancelled_at');
            $table->string('timezone', 64)->default('Africa/Lagos');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('channel', 30);
            $table->string('reason_type', 40)->default('cancellation');
            $table->text('reason')->nullable();

            $table->string('cancellation_type', 30)->default('standard');
            $table->string('charge_rule', 30)->default('standard');
            $table->string('charge_type', 30)->default('none');
            $table->decimal('charge_amount', 12, 2)->default(0);

            $table->boolean('is_exception')->default(false);
            $table->text('exception_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();

            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['booking_id', 'cancelled_at']);
            $table->index(['registration_id', 'cancelled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_cancellations');
    }
};
