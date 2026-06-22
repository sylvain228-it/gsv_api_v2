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
        Schema::create('inventaires', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('name');
            $table->text('description')->nullable();

            $table->dateTime('date');
            $table->dateTime('end_date')->nullable();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('saved_code')->unique();
            $table->enum('status', ['pending', 'in_progress', 'completed'])->default('pending');
            $table->text('observations')->nullable();

            $table->boolean('synced')->default(0);
            $table->boolean('is_deleted')->default(0);
            $table->boolean('is_force_deleted')->default(0);

            $table->softDeletes();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventaires');
    }
};
