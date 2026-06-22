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
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            // Dates et référence
            $table->dateTime('date');
            $table->dateTime('due_date')->nullable();
            $table->string('ref')->unique();

            // Relations
            $table->foreignId('client_id')
                ->nullable()->default(1)
                ->constrained('clients')
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('saved_code')->unique();
            // Statuts
            $table->enum('status', ['pending', 'cancelled', 'completed'])->default('pending');   // statut de la vente
            $table->enum('pay_type', ['credit', 'partial', 'cash'])->default('credit');  // type de paiement (cash, credit, etc.)
            $table->enum('pay_status', ['pending', 'in progress', 'completed'])->default('pending'); // statut du paiement

            // Montants financiers
            $table->integer('subtotal');
            $table->integer('tax')->default(0);
            $table->integer('discount')->default(0);
            $table->integer('total_amount');
            $table->integer('other_fees')->default(0);
            $table->string('other_fees_description')->nullable();
            $table->integer('paid')->default(0);
            $table->integer('balance');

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
        Schema::dropIfExists('sales');
    }
};
