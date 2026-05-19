<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('channel', 16);
            $table->text('message');
            $table->string('priority', 16);
            $table->string('status', 32)->default('queued');
            $table->string('idempotency_key')->unique();
            $table->uuid('correlation_id');
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('correlation_id');
            $table->index('created_at');
        });

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->string('recipient_id');
            $table->string('status', 32)->default('queued');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('failure_reason')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['recipient_id', 'status']);
            $table->index(['notification_id', 'status']);
        });

        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->foreignUuid('notification_id')->constrained('notifications')->cascadeOnDelete();
            $table->timestamp('expires_at');
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
        Schema::dropIfExists('notification_recipients');
        Schema::dropIfExists('notifications');
    }
};
