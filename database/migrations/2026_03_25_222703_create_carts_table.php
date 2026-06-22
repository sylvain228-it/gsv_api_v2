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
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->cascadeOnDelete();
            $table->text('content');
            $table->integer('discount')->default(0);
            $table->integer('other_fees')->default(0);
            $table->string('other_fees_description')->nullable();
            $table->string('date')->nullable();
            $table->string('due_date')->nullable();
            $table->enum('pay_type', ['credit', 'partial', 'cash'])->nullable();  // type de paiement (cash, credit, etc.)
            $table->boolean('synced')->default(0);
            $table->string('saved_code')->unique();
            $table->boolean('is_deleted')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
