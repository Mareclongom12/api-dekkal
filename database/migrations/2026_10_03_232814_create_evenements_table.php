<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('evenements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('categorie_id')->constrained()->onDelete('cascade');
            $table->string('titre');
            $table->text('description')->nullable();
            $table->datetime('date_debut');
            $table->datetime('date_fin');
            $table->string('lieu');
            $table->integer('capacite');
            $table->decimal('prix_billet', 10, 2)->default(0);
            $table->string('affiche')->nullable();
            $table->enum('statut', ['brouillon', 'publie', 'termine', 'annule'])->default('brouillon');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evenements');
    }
};
