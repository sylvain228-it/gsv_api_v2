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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            // Relations
            $table->foreignId('sale_id')
                ->nullable()
                ->constrained('sales')
                ->nullOnDelete();

            $table->foreignId('client_id')
                ->nullable()->default(1)
                ->constrained('clients')
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('saved_code')->unique();
            // Infos facture
            $table->string('invoice_number')->unique();
            $table->dateTime('date');
            $table->dateTime('due_date')->nullable();
            $table->string('pay_mod')->nullable();
            $table->string('requirement')->nullable();
            $table->string('delev_add')->nullable();
            $table->dateTime('delev_date')->nullable();

            // Montants financiers
            $table->integer('subtotal');
            $table->integer('tax')->default(0);
            $table->integer('discount')->default(0);
            $table->integer('other_fees')->default(0);
            $table->string('other_fees_description')->nullable();
            $table->integer('total');
            $table->integer('paid')->default(0);
            $table->integer('total_paid')->default(0);
            $table->integer('balance');

            // Type et statut
            $table->enum('pay_type', ['credit', 'partial', 'cash', 'proforma'])->default('credit'); // (cash, credit, etc.)
            $table->enum('type', ['direct', 'proforma', 'sale', 'empty'])->default('sale'); // (direct, proforma, etc.)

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
        Schema::dropIfExists('invoices');
    }
};
