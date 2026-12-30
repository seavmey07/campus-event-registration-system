<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create the registrations table.
     * status values: registered, checked_in, cancelled
     */
    public function up(): void
    {
        Schema::create('registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ticket_code', 64)->unique();
            $table->string('status')->default('registered');
            $table->dateTime('checked_in_at')->nullable();
            $table->timestamps();

            // One student can register only once for the same event.
            $table->unique(['event_id', 'user_id']);
        });
    }

    /**
     * Drop the registrations table.
     */
    public function down(): void
    {
        Schema::dropIfExists('registrations');
    }
};
