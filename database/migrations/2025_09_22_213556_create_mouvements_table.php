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
        Schema::create('mouvements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Relation avec produits
            $table->foreignId('produit_id')
                ->constrained('produits')
                ->cascadeOnDelete();
            $table->string('ref')->nullable();
            $table->string('saved_code')->unique();
            // Données du mouvement
            $table->enum('type', ['in', 'out', 'ajust', 'initial', 'inventory']);
            $table->integer('quantity');
            $table->string('unit')->nullable();
            $table->decimal('unit_price', 15, 0);
            $table->integer('old_stock')->default(0);
            $table->integer('new_stock')->default(0);
            $table->text('motif')->nullable();
            $table->dateTime('date');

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
        Schema::dropIfExists('mouvements');
    }
};
