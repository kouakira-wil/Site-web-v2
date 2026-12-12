<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La colonne `role` valait `editor` par défaut.
 *
 * Or `editor` ouvre le back-office, et CreateNewUser ne renseigne pas ce
 * champ : tout compte créé sans rôle explicite naissait rédacteur. Combiné à
 * l'inscription publique de Fortify, n'importe qui pouvait entrer.
 *
 * La valeur par défaut devient un rôle sans droits. Les comptes existants
 * gardent le leur : les réattribuer d'office fermerait la porte au nez des
 * administrateurs en place.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default(User::ROLE_NONE)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default(User::ROLE_EDITOR)->change();
        });
    }
};
