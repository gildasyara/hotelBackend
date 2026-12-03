<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base HOTEL - CategorieChambre (Standard, Suite, VIP...).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categoriechambre', function (Blueprint $table) {
            $table->id('idCategorieChambre');
            $table->string('designation', 100)->unique();
            $table->timestamp('dateCreation')->nullable();
            $table->timestamp('dateModification')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categoriechambre');
    }
};
