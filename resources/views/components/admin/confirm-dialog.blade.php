{{-- Remplace la fenêtre du navigateur pour tous les `wire:confirm` ; voir resources/js/app.js. --}}
<dialog id="fenetre-confirmation" aria-labelledby="confirmation-question" aria-describedby="confirmation-precision"
        onclick="if (event.target === this) this.close()"
        class="fenetre w-[calc(100%-2rem)] max-w-[400px] rounded-panel bg-white p-0 text-ink shadow-2xl">
    <form method="dialog" class="px-7 pb-7 pt-8 text-center">
        <span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-red-50 text-red-600">
            <x-admin.icon name="trash" class="h-7 w-7" />
        </span>

        <h2 id="confirmation-question" data-question class="mt-5 text-balance break-words text-xl font-semibold leading-snug"></h2>
        <p id="confirmation-precision" data-precision class="mt-2 text-pretty text-[15px] leading-relaxed text-ink-muted"></p>

        <div class="mt-7 grid grid-cols-2 gap-3">
            <button value="" autofocus class="at-btn-base bg-app-field !py-3 text-ink hover:bg-neutral-100">Annuler</button>
            <button value="oui" data-accepter class="at-btn-base bg-red-600 !py-3 text-white hover:bg-red-700">Supprimer</button>
        </div>
    </form>
</dialog>
