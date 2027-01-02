{{-- Demande d'accord pour la mesure des visites. Voir resources/js/mesure.js. --}}
@if (filled(config('services.google_analytics.id')))
    <section class="escat-mesure" data-mesure-bandeau="{{ config('services.google_analytics.id') }}" aria-label="Cookies de mesure des visites" hidden>
        <p>Nous aimerions compter les visites avec Google Analytics, qui utilise des cookies. Acceptez-vous ?</p>
        <div class="escat-mesure-actions">
            <button type="button" data-mesure-reponse="non">Refuser</button>
            <button type="button" data-mesure-reponse="oui">Accepter</button>
        </div>
    </section>
@endif
