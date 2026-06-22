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
        Schema::create('branding_colors', function (Blueprint $table) {
            $table->id();
            // Couleurs de branding
            $table->string('primary_color')->nullable();
            $table->string('secondary_color')->nullable();
            $table->string('success_color')->nullable();
            $table->string('error_color')->nullable();
            $table->string('btn_color')->nullable();
            $table->string('table_row_color')->nullable();
            $table->string('saved_code')->unique();
            // Synchronisation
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
        Schema::dropIfExists('branding_colors');
    }
};
