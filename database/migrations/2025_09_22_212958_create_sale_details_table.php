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
        Schema::create('sale_details', function (Blueprint $table) {
            $table->id();
            // Relations
            $table->foreignId('sale_id')
                ->constrained('sales')
                ->cascadeOnDelete();
            $table->string('saved_code')->unique();
            $table->foreignId('produit_id')
                ->constrained('produits')
                ->cascadeOnDelete();

            // Données de la ligne de vente
            $table->integer('quantity');
            $table->decimal('unit_price', 15, 2);
            $table->string('unit')->nullable();
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('total_price', 15, 2);

            // Synchronisation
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
        Schema::dropIfExists('sale_details');
    }
};
