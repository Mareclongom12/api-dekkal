<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('types_billets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('evenement_id')->constrained('evenements')->cascadeOnDelete();
            $table->string('nom', 50);
            $table->decimal('prix', 10, 2)->default(0);
            $table->unsignedInteger('quantite');
            $table->timestamps();

            $table->unique(['evenement_id', 'nom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('types_billets');
    }
};