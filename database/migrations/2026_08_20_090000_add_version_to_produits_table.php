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
        Schema::table('produits', function (Blueprint $table) {
            // Verrou optimiste pour la mise à jour hors-ligne : incrémenté à
            // chaque update, comparé au `base_version` envoyé par le client
            // pour détecter une modification concurrente (voir
            // ProduitApiController::update()). Un timestamp updated_at seul
            // n'a pas la granularité suffisante pour deux écritures rapprochées.
            $table->unsignedInteger('version')->default(1)->after('is_force_deleted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('produits', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
