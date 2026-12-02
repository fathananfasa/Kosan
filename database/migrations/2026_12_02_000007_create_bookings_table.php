<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained('users')->cascadeOnDelete();
            $table->string('status')->default('pending')->index();
            $table->unsignedBigInteger('price_monthly');
            $table->date('start_date');
            $table->date('next_billing_date')->nullable()->index();
            $table->timestamp('cancel_requested_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        DB::statement(
            "CREATE UNIQUE INDEX bookings_one_live_per_room ON bookings (room_id) WHERE status IN ('pending','active')"
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
