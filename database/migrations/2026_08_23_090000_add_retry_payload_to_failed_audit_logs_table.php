<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('failed_audit_logs', function (Blueprint $table) {
            $table->string('table_class')->nullable()->after('method');
            $table->string('record_id')->nullable()->after('table_class');
            $table->text('old_values')->nullable()->after('record_id');
            $table->text('new_values')->nullable()->after('old_values');
        });
    }

    public function down(): void
    {
        Schema::table('failed_audit_logs', function (Blueprint $table) {
            $table->dropColumn(['table_class', 'record_id', 'old_values', 'new_values']);
        });
    }
};
