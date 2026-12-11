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
        Schema::create('achats', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_id')->nullable();
            $table->string('nom_pack')->nullable();
            $table->integer('montant')->default(0);
            $table->integer('etat')->default(0);
            $table->string('pack')->index();
            $table->timestamp('date_paiement')->nullable();
            $table->string('moyen_paiement')->nullable();
            $table->text('payment_token')->nullable();
            $table->string('id_externe')->nullable();
            $table->string('ip_adress')->index()->nullable();
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('achats');
    }
};