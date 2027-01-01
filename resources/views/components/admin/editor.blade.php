@props(['model', 'label', 'placeholder' => 'Écrivez ici…'])

@php
    $outils = [
        ['cle' => 'titre', 'nom' => 'Titre', 'texte' => 'Titre', 'action' => "agir('toggleHeading', { level: 2 })"],
        ['cle' => 'sousTitre', 'nom' => 'Sous-titre', 'texte' => 'Sous-titre', 'action' => "agir('toggleHeading', { level: 3 })"],
        null,
        ['cle' => 'gras', 'nom' => 'Gras', 'icone' => 'bold', 'action' => "agir('toggleBold')"],
        ['cle' => 'italique', 'nom' => 'Italique', 'icone' => 'italic', 'action' => "agir('toggleItalic')"],
        ['cle' => 'lien', 'nom' => 'Lien', 'icone' => 'link', 'action' => 'ouvrirLien()'],
        null,
        ['cle' => 'puces', 'nom' => 'Liste à puces', 'icone' => 'list', 'action' => "agir('toggleBulletList')"],
        ['cle' => 'numeros', 'nom' => 'Liste numérotée', 'icone' => 'list-ordered', 'action' => "agir('toggleOrderedList')"],
        ['cle' => 'citation', 'nom' => 'Citation', 'icone' => 'quote', 'action' => "agir('toggleBlockquote')"],
    ];
    $bouton = 'grid h-9 min-w-9 place-items-center rounded-lg px-2 text-sm font-medium transition-colors disabled:opacity-30';
@endphp

{{-- Éditeur avec mise en forme ; il lit et écrit le champ Livewire en Markdown. Voir resources/js/editeur.js. --}}
<div wire:ignore x-data="editeurTexte({{ Js::from(['champ' => $model, 'libelle' => $label, 'invite' => $placeholder]) }})"
     class="rounded-2xl bg-app-field focus-within:ring-1 focus-within:ring-brand">
    <div class="sticky top-[5.25rem] z-10 rounded-t-2xl border-b border-app-line bg-app-field px-2 py-2 lg:top-[5.75rem]">
        <div role="toolbar" aria-label="Mise en forme" class="flex flex-wrap items-center gap-0.5">
            @foreach ($outils as $outil)
                @if ($outil === null)
                    <span class="mx-1 h-5 w-px bg-neutral-200" aria-hidden="true"></span>
                @else
                    <button type="button" x-on:click="{{ $outil['action'] }}" title="{{ $outil['nom'] }}" aria-label="{{ $outil['nom'] }}"
                            x-bind:disabled="! pret" x-bind:aria-pressed="Boolean(actif.{{ $outil['cle'] }})"
                            x-bind:class="actif.{{ $outil['cle'] }} ? 'bg-brand text-white' : 'hover:bg-white'" class="{{ $bouton }}">
                        @isset($outil['texte']) {{ $outil['texte'] }} @else <x-admin.icon :name="$outil['icone']" class="h-[18px] w-[18px]" /> @endisset
                    </button>
                @endif
            @endforeach

            <span class="mx-1 h-5 w-px bg-neutral-200" aria-hidden="true"></span>
            <button type="button" x-on:click="effacer()" x-bind:disabled="! pret" title="Effacer la mise en forme" aria-label="Effacer la mise en forme" class="{{ $bouton }} hover:bg-white"><x-admin.icon name="eraser" class="h-[18px] w-[18px]" /></button>
            <button type="button" x-on:click="agir('undo')" x-bind:disabled="! actif.annuler" title="Annuler" aria-label="Annuler" class="{{ $bouton }} hover:bg-white"><x-admin.icon name="undo" class="h-[18px] w-[18px]" /></button>
            <button type="button" x-on:click="agir('redo')" x-bind:disabled="! actif.retablir" title="Rétablir" aria-label="Rétablir" class="{{ $bouton }} hover:bg-white"><x-admin.icon name="redo" class="h-[18px] w-[18px]" /></button>
        </div>

        <div x-cloak x-show="lienOuvert" class="mt-2 rounded-xl bg-white p-3" x-on:keydown.escape.stop="lienOuvert = false">
            <div class="flex flex-wrap items-center gap-2">
                <input x-ref="lien" x-model="lien" type="text" inputmode="url" placeholder="https://…" aria-label="Adresse du lien"
                       x-on:keydown.enter.prevent="poserLien()"
                       class="min-w-0 flex-1 basis-56 rounded-lg border-transparent bg-app-field px-3 py-2 text-sm focus:border-brand focus:ring-0">
                <button type="button" x-on:click="poserLien()" class="rounded-full bg-brand px-4 py-2 text-sm font-medium text-white hover:bg-brand-dark">Ajouter</button>
                <button type="button" x-show="actif.lien" x-on:click="retirerLien()" class="rounded-full px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Retirer</button>
                <button type="button" x-on:click="lienOuvert = false" class="rounded-full px-3 py-2 text-sm font-medium text-ink-muted hover:bg-app-field">Fermer</button>
            </div>
            <p x-show="erreurLien" x-text="erreurLien" role="alert" class="mt-2 text-[13px] text-red-600"></p>
        </div>
    </div>

    <p x-cloak x-show="echec" role="alert" class="px-5 py-5 text-sm text-red-600">L’éditeur n’a pas pu se charger. Rechargez la page ; le texte déjà enregistré est conservé.</p>
    <div x-ref="zone"></div>
</div>
