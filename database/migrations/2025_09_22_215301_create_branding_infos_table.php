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
        Schema::create('branding_infos', function (Blueprint $table) {
            $table->id();
            // Informations principales
            $table->string('name');
            $table->string('activity')->nullable();
            $table->string('email')->nullable();
            $table->string('nif')->nullable();
            $table->string('agr')->nullable();
            $table->string('rccm')->nullable();
            $table->string('phone');
            $table->string('s_phone')->nullable();
            $table->string('t_phone')->nullable();
            $table->string('fix')->nullable();
            $table->string('saved_code')->unique();
            // Adresses
            $table->text('adresse')->nullable();
            $table->text('s_adresse')->nullable();
            $table->string('bp')->nullable();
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
        Schema::dropIfExists('branding_infos');
    }
};
