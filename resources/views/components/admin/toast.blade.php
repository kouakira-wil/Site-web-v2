{{--
    Notification brève : événement « notify » envoyé par un écran, ou message
    gardé en session quand l'enregistrement change de page.
--}}
<div x-data="{
        texte: '', visible: false, minuteur: null,
        montrer(message) {
            this.texte = message;
            this.visible = true;
            this.reprendre();
        },
        reprendre() {
            clearTimeout(this.minuteur);
            this.minuteur = setTimeout(() => this.visible = false, 4500);
        },
     }"
     {{-- Retiré une fois lu : un retour en arrière ne le rejoue pas. --}}
     data-message="{{ is_string(session('notify')) ? session('notify') : '' }}"
     x-init="if ($el.dataset.message) { montrer($el.dataset.message); $el.removeAttribute('data-message') }"
     x-on:notify.window="montrer($event.detail.message)"
     class="pointer-events-none fixed inset-x-4 bottom-5 z-50 flex justify-center sm:inset-x-auto sm:bottom-8 sm:right-8"
     role="status" aria-live="polite">
    <div x-cloak x-show="visible"
         x-on:mouseenter="clearTimeout(minuteur)" x-on:mouseleave="reprendre()"
         x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-3 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
         x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0"
         class="pointer-events-auto flex w-full max-w-sm items-center gap-3 rounded-full bg-white py-2.5 pl-2.5 pr-3 shadow-[0_12px_40px_-8px_rgba(14,31,102,0.28)] sm:w-auto">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-lime text-lime-ink">
            <x-admin.icon name="check" class="h-5 w-5" />
        </span>
        <p x-text="texte" class="min-w-0 flex-1 text-[15px] font-medium"></p>
        <button type="button" x-on:click="visible = false" aria-label="Fermer la notification"
                class="ml-2 grid h-9 w-9 shrink-0 place-items-center rounded-full text-ink-muted transition-colors hover:bg-app-field hover:text-ink">
            <x-admin.icon name="close" class="h-4 w-4" />
        </button>
    </div>
</div>
