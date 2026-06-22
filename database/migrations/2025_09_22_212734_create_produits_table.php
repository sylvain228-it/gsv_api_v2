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
        Schema::create('produits', function (Blueprint $table) {
            $table->id();
            // Relations
            $table->foreignId('famille_id')
                ->default(1)
                ->constrained('familles')
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->default(1)
                ->constrained('categories')
                ->cascadeOnDelete();

            $table->foreignId('supplyer_id')
                ->default(1)
                ->constrained('supplyers')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('code')->nullable()->unique();
            $table->string('saved_code')->unique();
            // Informations produit
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('cover')->nullable();
            $table->integer('price');
            $table->integer('purchase_price')->default(0);
            $table->bigInteger('stock')->default(0);
            $table->string('unit')->nullable();
            $table->integer('seuil')->default(0);
            $table->string('barcode')->unique()->nullable();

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
        Schema::dropIfExists('produits');
    }
};
