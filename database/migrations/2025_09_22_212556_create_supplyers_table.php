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
        Schema::create('supplyers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('saved_code')->unique();
            $table->string('phone')->unique();
            $table->string('email')->unique()->nullable();
            $table->string('adresse')->nullable();

            // Champs de synchronisation
            $table->boolean('synced')->default(0);
            $table->boolean('is_deleted')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('supplyers');
    }
};
