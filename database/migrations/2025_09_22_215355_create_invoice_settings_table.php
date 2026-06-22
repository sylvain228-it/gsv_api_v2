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
        Schema::create('invoice_settings', function (Blueprint $table) {
            $table->id();
            // Informations de branding sur la facture
            $table->text('brand_info')->nullable();
            $table->string('brand_info_post')->default('left');

            // Informations sur le client
            $table->text('client_info')->nullable();

            // Paramètres de facturation
            $table->boolean('tva_applied')->default(false);
            $table->string('currency')->default('FCFA');

            // Pied de page et conditions
            $table->text('footer_note')->nullable();
            $table->text('terms_conditions')->nullable();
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
        Schema::dropIfExists('invoice_settings');
    }
};
