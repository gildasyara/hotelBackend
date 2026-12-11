<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base HOTEL - M3 : une meme piece d'identite (type + numero) n'appartient qu'a un seul client.
 * La validation l'explique a l'utilisateur ; l'index le garantit meme en cas de saisies simultanees.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client', function (Blueprint $table) {
            $table->unique(['typePiece', 'numeroPiece'], 'client_piece_unique');
        });
    }

    public function down(): void
    {
        Schema::table('client', function (Blueprint $table) {
            $table->dropUnique('client_piece_unique');
        });
    }
};
