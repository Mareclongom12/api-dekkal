<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('evenements', function (Blueprint $table) {
            $table->boolean('plan_actif')->default(false);
            $table->unsignedSmallInteger('nb_rangees')->nullable();
            $table->unsignedSmallInteger('places_par_rangee')->nullable();
            $table->unsignedSmallInteger('nb_rangees_vip')->default(0);
            $table->decimal('prix_vip', 10, 2)->nullable();
        });

        Schema::table('billets', function (Blueprint $table) {
            $table->unsignedSmallInteger('rangee')->nullable();
            $table->unsignedSmallInteger('numero')->nullable();
            $table->string('zone', 20)->nullable();
            $table->decimal('montant_rembourse', 10, 2)->nullable();
            $table->timestamp('date_annulation')->nullable();
        });

        // Une place ne peut être détenue que par un seul billet actif
        DB::statement("
            CREATE UNIQUE INDEX billets_place_unique
            ON billets (evenement_id, rangee, numero)
            WHERE rangee IS NOT NULL
              AND statut IN ('en_attente', 'paye', 'confirme', 'utilise')
        ");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS billets_place_unique');

        Schema::table('billets', function (Blueprint $table) {
            $table->dropColumn(['rangee', 'numero', 'zone', 'montant_rembourse', 'date_annulation']);
        });

        Schema::table('evenements', function (Blueprint $table) {
            $table->dropColumn(['plan_actif', 'nb_rangees', 'places_par_rangee', 'nb_rangees_vip', 'prix_vip']);
        });
    }
};
