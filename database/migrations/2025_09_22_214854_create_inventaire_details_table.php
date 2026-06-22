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
        Schema::create('inventaire_details', function (Blueprint $table) {
            $table->id();
            // Relations
            $table->foreignId('inventaire_id')
                ->constrained('inventaires')
                ->cascadeOnDelete();

            $table->foreignId('produit_id')
                ->constrained('produits')
                ->cascadeOnDelete();
            $table->string('produit_code')->nullable();

            $table->foreignId('famille_id')->nullable(); // Pas de contrainte précisée
            $table->foreignId('category_id')->nullable(); // Idem

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('saved_code')->unique();
            // Données de stock
            $table->bigInteger('stock_initial')->nullable();
            $table->bigInteger('total_in')->nullable();
            $table->bigInteger('total_out')->nullable();
            $table->bigInteger('stock_systeme');
            $table->bigInteger('stock_physique')->nullable();
            $table->bigInteger('ecart')->nullable();
            $table->bigInteger('valeur_systeme')->nullable();
            $table->bigInteger('valeur_physique')->nullable();
            $table->bigInteger('ecart_valeur')->nullable();
            $table->text('raison')->nullable();
            $table->enum('status', ['inventory', 'inventoried'])->default('inventory');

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
        Schema::dropIfExists('inventaire_details');
    }
};
