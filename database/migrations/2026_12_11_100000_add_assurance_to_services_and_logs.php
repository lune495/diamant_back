<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Prise en charge par une assurance : nom, taux couvert (50 à 100 %)
     * et répartition des montants, sur la prestation et dans le journal de caisse.
     */
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->string('assurance_nom')->nullable();
            $table->unsignedTinyInteger('taux_assurance')->nullable();
            $table->integer('montant_brut')->nullable();
            $table->integer('montant_assurance')->default(0);
            $table->integer('montant_patient')->nullable();
        });
        Schema::table('logs', function (Blueprint $table) {
            $table->string('assurance_nom')->nullable();
            $table->unsignedTinyInteger('taux_assurance')->nullable();
            $table->integer('montant_assurance')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['assurance_nom', 'taux_assurance', 'montant_brut', 'montant_assurance', 'montant_patient']);
        });
        Schema::table('logs', function (Blueprint $table) {
            $table->dropColumn(['assurance_nom', 'taux_assurance', 'montant_assurance']);
        });
    }
};
