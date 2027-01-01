@php
    // Bande d'images du bas : des photos de l'école, pas de visuels de gabarit.
    $bande = ['img-3.jpeg', 'img-11.jpg', 'img-12.jpg', 'img-13.jpg', 'img-14.jpg', 'img-21.jpg', 'img-5.jpg'];

    $champs = [
        ['nom' => 'name', 'id' => 'nom', 'libelle' => 'Nom et prénom', 'type' => 'text', 'max' => 120, 'auto' => 'name', 'requis' => true],
        ['nom' => 'phone', 'id' => 'telephone', 'libelle' => 'Téléphone', 'type' => 'tel', 'max' => 40, 'auto' => 'tel', 'requis' => false],
        ['nom' => 'email', 'id' => 'email', 'libelle' => 'Adresse e-mail', 'type' => 'email', 'max' => 180, 'auto' => 'email', 'requis' => true],
        ['nom' => 'subject', 'id' => 'sujet', 'libelle' => 'Sujet', 'type' => 'text', 'max' => 180, 'auto' => 'off', 'requis' => false],
    ];
@endphp

<section class="sec-1-contact contact-page">
    <div class="container">
        @if (session('status'))
            {{-- Le formulaire renvoie ici après envoi : la confirmation
                 est annoncée aux lecteurs d'écran dès son apparition. --}}
            <div class="contact-avis" role="status">{{ session('status') }}</div>
        @endif

        <div class="contact-grille">
            {{-- Coordonnées : appeler ou écrire sans passer par le formulaire. --}}
            <div class="contact-panneau">
                <h2 class="contact-panneau__titre">Parlez-nous directement</h2>
                <p class="contact-panneau__intro">Le service des admissions reçoit sans rendez-vous.</p>

                <dl class="contact-infos">
                    <div>
                        <dt>Téléphone</dt>
                        <dd><a href="tel:{{ config('ecole.telephone_lien') }}">{{ config('ecole.telephone') }}</a></dd>
                    </div>
                    <div>
                        <dt>E-mail</dt>
                        <dd><a href="mailto:{{ config('ecole.email') }}">{{ config('ecole.email') }}</a></dd>
                    </div>
                    <div>
                        <dt>Adresse</dt>
                        <dd>{{ config('ecole.ville') }}, {{ config('ecole.pays') }}</dd>
                    </div>
                    <div>
                        <dt>Horaires d’accueil</dt>
                        <dd>{{ config('ecole.jours') }}, {{ config('ecole.horaires') }}</dd>
                    </div>
                </dl>

                @if (filled(config('ecole.whatsapp')))
                    <a class="contact-whatsapp" href="https://wa.me/{{ config('ecole.whatsapp') }}"
                       target="_blank" rel="noopener noreferrer">
                        <x-site.reseau-icone nom="whatsapp" />
                        Écrire sur WhatsApp
                    </a>
                @endif
            </div>

            <div class="contact-carte">
                <h2 class="contact-carte__titre">Écrivez-nous</h2>
                <p class="contact-carte__intro">
                    Décrivez votre projet d’études en quelques lignes.
                    Nous vous répondons sous {{ config('ecole.delai_reponse') }}.
                </p>

                {{--
                    `novalidate` coupe les bulles du navigateur, en anglais et
                    hors de la charte. `initValidationContact()` prend le relais
                    et reprend mot pour mot les règles du serveur, qui reste
                    seul juge : le script peut ne pas tourner.
                --}}
                <form class="sec-4-about-form contact-form" action="{{ route('contact.store') }}" method="post"
                      data-contact novalidate>
                    @csrf

                    <p class="contact-resume" data-contact-resume role="alert" hidden></p>

                    <div class="contact-form__rangee">
                        @foreach ($champs as $champ)
                            <div class="sec-4-about-form__field">
                                <label class="contact-form__label" for="contact-{{ $champ['id'] }}">
                                    {{ $champ['libelle'] }}
                                    @unless ($champ['requis'])<span>(facultatif)</span>@endunless
                                </label>
                                <input type="{{ $champ['type'] }}" id="contact-{{ $champ['id'] }}" class="contact-form__champ"
                                       name="{{ $champ['nom'] }}" value="{{ old($champ['nom']) }}"
                                       maxlength="{{ $champ['max'] }}" autocomplete="{{ $champ['auto'] }}"
                                       aria-describedby="erreur-{{ $champ['id'] }}"
                                       @required($champ['requis'])
                                       @if ($errors->has($champ['nom'])) aria-invalid="true" @endif>
                                <p class="contact-erreur" id="erreur-{{ $champ['id'] }}" data-erreur="{{ $champ['nom'] }}"
                                   @unless ($errors->has($champ['nom'])) hidden @endunless>{{ $errors->first($champ['nom']) }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="sec-4-about-form__field">
                        <label class="contact-form__label" for="contact-message">Votre message</label>
                        <textarea id="contact-message" class="contact-form__champ contact-form__champ--long"
                                  name="message" rows="6" required minlength="20" maxlength="5000"
                                  aria-describedby="aide-message erreur-message"
                                  @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>

                        {{-- Le minimum est annoncé avant la saisie, pas après :
                             c'est la règle qui bloque le plus souvent l'envoi. --}}
                        <p class="contact-aide" id="aide-message" data-contact-compteur>20 caractères minimum.</p>

                        <p class="contact-erreur" id="erreur-message" data-erreur="message"
                           @unless ($errors->has('message')) hidden @endunless>{{ $errors->first('message') }}</p>
                    </div>

                    {{--
                        Piège à robots : un navigateur laisse ce champ vide.
                        Masqué à l'œil comme au lecteur d'écran.

                        Il s'appelait « website » : les extensions de
                        remplissage automatique le reconnaissaient et le
                        remplissaient, ce qui faisait rejeter la demande. Le
                        nom ne dit plus rien, et les marqueurs ci-dessous
                        demandent aux gestionnaires de mots de passe de
                        passer leur chemin.
                    --}}
                    <div class="contact-piege" aria-hidden="true">
                        <label for="contact-reference">Ne rien saisir</label>
                        <input type="text" id="contact-reference" name="reference_interne"
                               tabindex="-1" autocomplete="off"
                               data-lpignore="true" data-1p-ignore data-form-type="other">
                    </div>

                    <div class="contact-form__envoi">
                        <button type="submit" class="sec-4-about-form__btn at-btn !rounded-none">
                            <span>
                                <span class="text-1">Envoyer le message</span>
                                <span class="text-2">Envoyer le message</span>
                            </span>
                            <i>
                                <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor"></path>
                                </svg>
                                <svg width="11" height="11" viewBox="0 0 11 11" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M0.21967 9.40717C-0.0732232 9.70006 -0.0732232 10.1749 0.21967 10.4678C0.512563 10.7607 0.987437 10.7607 1.28033 10.4678L0.21967 9.40717ZM10.6875 0.75C10.6875 0.335786 10.3517 2.97145e-09 9.9375 1.50485e-07L3.1875 -2.70983e-07C2.77329 -2.70983e-07 2.4375 0.335786 2.4375 0.75C2.4375 1.16421 2.77329 1.5 3.1875 1.5H9.1875V7.5C9.1875 7.91421 9.52329 8.25 9.9375 8.25C10.3517 8.25 10.6875 7.91421 10.6875 7.5L10.6875 0.75ZM0.75 9.9375L1.28033 10.4678L10.4678 1.28033L9.9375 0.75L9.40717 0.21967L0.21967 9.40717L0.75 9.9375Z" fill="currentColor"></path>
                                </svg>
                            </i>
                        </button>

                        <p class="sec-4-about-form__disclaimer">
                            En envoyant ce formulaire, vous acceptez que l’ESCAT traite vos données pour répondre à votre demande.
                        </p>
                    </div>
                </form>
            </div>
        </div>

        <div class="contact-suivre">
            <h2 class="contact-suivre__titre">Nous suivre</h2>
            <ul class="contact-suivre__liste">
                <x-site.reseaux style="detaille" />
            </ul>
        </div>
    </div>
</section>

<!-- Bande d'images -->
<div class="sec-4-about">
    <div class="moving-gallery at_fade_anim carouselTicker carouselTicker-left" data-delay=".5" data-fade-from="bottom" data-ease="bounce">
        <ul class="wrapper-gallery carouselTicker__list scroll-move-left">
            @foreach ($bande as $photo)
                <li>
                    <img decoding="async" loading="lazy" src="{{ asset('assets/imgs/pages/'.$photo) }}" alt="">
                </li>
            @endforeach
        </ul>
    </div>
</div>
