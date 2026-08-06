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
        $syncedTables = [
            'users',
            'produits',
            'clients',
            'familles',
            'categories',
            'supplyers',
            'sales',
            'sale_details',
            'invoices',
            'invoice_details',
            'mouvements',
            'inventaires',
            'inventaire_details',
            'carts',
            'audit_logs',
            'failed_audit_logs',
            'synchrons',
            'branding_infos',
            'branding_colors',
            'invoice_settings',
        ];

        foreach ($syncedTables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'synced')) {
                try {
                    Schema::table($table, function (Blueprint $blueprint) use ($table) {
                        $blueprint->index('synced', $table.'_synced_index');
                    });
                } catch (\Throwable $e) {
                    // index may already exist
                }
            }
        }

        if (Schema::hasTable('mouvements')) {
            try {
                Schema::table('mouvements', function (Blueprint $table) {
                    $table->index(['produit_id', 'date'], 'mouvements_produit_id_date_index');
                    $table->index(['type', 'date'], 'mouvements_type_date_index');
                    $table->index('ref', 'mouvements_ref_index');
                });
            } catch (\Throwable $e) {
                // indexes may already exist
            }
        }

        if (Schema::hasTable('inventaire_details')) {
            try {
                Schema::table('inventaire_details', function (Blueprint $table) {
                    $table->index(['inventaire_id', 'produit_id'], 'inventaire_details_inventaire_produit_index');
                    $table->index(['produit_code', 'inventaire_id'], 'inventaire_details_code_inventaire_index');
                });
            } catch (\Throwable $e) {
                // indexes may already exist
            }
        }

        if (Schema::hasTable('produits')) {
            try {
                Schema::table('produits', function (Blueprint $table) {
                    $table->index(['is_deleted', 'stock'], 'produits_is_deleted_stock_index');
                });
            } catch (\Throwable $e) {
                // index may already exist
            }
        }

        if (Schema::hasTable('sales')) {
            try {
                Schema::table('sales', function (Blueprint $table) {
                    $table->index(['is_deleted', 'date'], 'sales_is_deleted_date_index');
                });
            } catch (\Throwable $e) {
                // index may already exist
            }
        }

        if (Schema::hasTable('invoices')) {
            try {
                Schema::table('invoices', function (Blueprint $table) {
                    $table->index(['is_deleted', 'date'], 'invoices_is_deleted_date_index');
                });
            } catch (\Throwable $e) {
                // index may already exist
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $drop = function (string $table, string $index) {
            if (! Schema::hasTable($table)) {
                return;
            }
            try {
                Schema::table($table, function (Blueprint $blueprint) use ($index) {
                    $blueprint->dropIndex($index);
                });
            } catch (\Throwable $e) {
                // ignore
            }
        };

        foreach ([
            'users', 'produits', 'clients', 'familles', 'categories', 'supplyers',
            'sales', 'sale_details', 'invoices', 'invoice_details', 'mouvements',
            'inventaires', 'inventaire_details', 'carts', 'audit_logs',
            'failed_audit_logs', 'synchrons', 'branding_infos', 'branding_colors',
            'invoice_settings',
        ] as $table) {
            $drop($table, $table.'_synced_index');
        }

        $drop('mouvements', 'mouvements_produit_id_date_index');
        $drop('mouvements', 'mouvements_type_date_index');
        $drop('mouvements', 'mouvements_ref_index');
        $drop('inventaire_details', 'inventaire_details_inventaire_produit_index');
        $drop('inventaire_details', 'inventaire_details_code_inventaire_index');
        $drop('produits', 'produits_is_deleted_stock_index');
        $drop('sales', 'sales_is_deleted_date_index');
        $drop('invoices', 'invoices_is_deleted_date_index');
    }
};
