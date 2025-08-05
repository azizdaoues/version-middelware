<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Vérifier si l'index unique existe avant suppression
        $indexExists = DB::table('information_schema.STATISTICS')
            ->where('TABLE_SCHEMA', env('DB_DATABASE'))
            ->where('TABLE_NAME', 'tenant_projects')
            ->where('INDEX_NAME', 'unique_tenant_projet')
            ->exists();

        if ($indexExists) {
            DB::statement('ALTER TABLE tenant_projects DROP INDEX `unique_tenant_projet`');
        }

        Schema::table('tenant_projects', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_projects', 'tenant_id')) {
                $table->dropColumn('tenant_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_projects', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('projet_id')->change();

            // Ici on ne remet pas de clé étrangère sur tenant_id car elle n’existait pas
            // mais on recrée la clé unique
            $table->unique(['tenant_id', 'projet_id'], 'unique_tenant_projet');
        });
    }
};
