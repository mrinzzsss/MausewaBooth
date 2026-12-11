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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('code', 20)->unique();
            $table->string('event_name', 150);
            $table->date('start_date');
            $table->date('end_date');
            $table->date('setup_date');
            $table->date('teardown_date');
            $table->text('location_address');
            $table->unsignedBigInteger('total_price');
            $table->string('status', 20)->default('pending_confirmation');
            $table->text('rejection_reason')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('validated_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'start_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
