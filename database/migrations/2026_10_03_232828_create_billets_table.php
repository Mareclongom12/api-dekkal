<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('evenement_id')->constrained()->onDelete('cascade');
            $table->string('qr_code')->unique();
            $table->decimal('prix', 10, 2);
            $table->string('type_billet')->default('standard');
            $table->enum('statut', ['en_attente', 'paye', 'confirme', 'utilise', 'annule'])->default('en_attente');
            $table->timestamp('date_achat')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billets');
    }
};
