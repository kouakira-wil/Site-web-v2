<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Les textes du site emploient le tiret court du clavier. Les tirets longs
 * enregistrés dans les en-têtes de page et les sections sont remplacés.
 */
return new class extends Migration
{
    private const COLONNES = ['label', 'eyebrow', 'title', 'title_accent', 'intro', 'cta_label'];

    public function up(): void
    {
        foreach (DB::table('page_headers')->get(['id', ...self::COLONNES]) as $ligne) {
            $avant = array_filter(
                array_intersect_key((array) $ligne, array_flip(self::COLONNES)),
                is_string(...),
            );
            $apres = str_replace(['—', '–'], '-', $avant);

            if ($apres !== $avant) {
                DB::table('page_headers')->where('id', $ligne->id)->update($apres);
            }
        }
    }

    public function down(): void
    {
        // Rien à rétablir : on ne sait plus quels tirets étaient longs.
    }
};
