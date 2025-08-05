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
        Schema::table('tenant_projects', function (Blueprint $table) {
            // Ajout de la colonne tenant_id
            $table->unsignedBigInteger('tenant_id')->after('id');

            // Ajout de la clé étrangère
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenant_projects', function (Blueprint $table) {
            // Suppression de la clé étrangère et de la colonne
            $table->dropForeign(['tenant_id']);
            $table->dropColumn('tenant_id');
        });
    }
};
