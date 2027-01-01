@php
    // Replis pour les actualités sans couverture : les visuels du gabarit
    // (.webp) ne sont pas dans le dépôt.
    $replis = ['img-12.jpg', 'img-13.jpg', 'img-14.jpg'];
@endphp
                <!-- blog-details section 1 -->
                <div class="sec-1-blog-details !overflow-hidden pt-150 pb-100">
                    <div class="container">
                        <div class="!items-center flex flex-wrap -mx-3 [&>*]:px-3">
                            <div class="article-colonne">
                                <div class="nav-menu !flex !items-center !gap-2 !pb-2">
                                    <a href="{{ route('posts.index') }}" class="nav-menu__item neutral-900">Actualités</a>
                                    <span class="nav-menu__item-separator">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="6" height="11" viewBox="0 0 6 11" fill="none">
                                            <path d="M0.666992 0.666672L5.33366 5.33334L0.666992 10" stroke="#585959" stroke-width="1.33333" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </span>
                                    <span class="nav-menu__item neutral-500">{{ $post->category?->name ?? 'Actualité' }}</span>
                                </div>
                                <h1 class="article-titre">{{ App\Support\ArticleBody::insecables($post->title) }}</h1>
                                <div class="!flex !flex-col md:!flex-row md:!items-end !gap-2 !justify-between pt-30">
                                    <div class="!flex !items-center !gap-2">
                                        <time class="nav-menu__item fz-font-sm neutral-500" datetime="{{ $post->published_at?->toDateString() }}">Publié le {{ $post->published_at?->translatedFormat('d F Y') }}</time>
                                    </div>
                                    <div class="!flex !items-center !gap-6">
                                        <span class="nav-menu__item fz-font-label fw-600 neutral-500">PARTAGER CET ARTICLE</span>
                                        <ul class="at-social-list !list-none !pl-0 !flex !flex-wrap !items-end md:!gap-6 !gap-4">
                                            {{--
                                                Chaque bouton portait le logo d'un réseau et le
                                                libellé d'un autre : l'icône X menait sur Facebook,
                                                annoncée Twitter. Seuls restent les partages qui
                                                existent vraiment. Instagram et TikTok n'offrent
                                                aucune adresse de partage web : le bouton
                                                « copier le lien » les remplace.
                                            --}}
                                            <li>
                                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}"
                                                   target="_blank" rel="noopener noreferrer"
                                                   class="at-social__link !flex !items-center !gap-2"
                                                   aria-label="Partager sur Facebook">
                                                    <x-site.reseau-icone nom="facebook" />
                                                </a>
                                            </li>

                                            <li>
                                                <a href="https://wa.me/?text={{ urlencode($post->title.' '.url()->current()) }}"
                                                   target="_blank" rel="noopener noreferrer"
                                                   class="at-social__link !flex !items-center !gap-2"
                                                   aria-label="Partager sur WhatsApp">
                                                    <x-site.reseau-icone nom="whatsapp" />
                                                </a>
                                            </li>

                                            <li>
                                                <button type="button"
                                                        class="at-social__link !flex !items-center !gap-2"
                                                        data-copier-lien="{{ url()->current() }}"
                                                        aria-label="Copier le lien de l’article">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7" />
                                                        <path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7" />
                                                    </svg>
                                                    <span class="sr-only" data-copier-etat role="status"></span>
                                                </button>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            @if ($post->coverUrl())
                                <div class="article-colonne">
                                    <img src="{{ $post->coverUrl() }}" class="article-couverture" width="1200" height="800" alt="{{ $post->title }}">
                                </div>
                            @endif
                            <div @class(['article-colonne', 'pt-40' => ! $post->coverUrl()])>
                                <div class="content article-texte">
                                    @if ($post->excerpt)
                                        <p class="article-texte__chapo">{{ App\Support\ArticleBody::insecables($post->excerpt) }}</p>
                                    @endif

                                    <div class="post-body">
                                        {{ $post->bodyHtml() }}
                                    </div>

                                    <x-site.gallery :images="$post->images" :label="'Galerie de l’actualité : '.$post->title" />

                                    @if ($post->tags->isNotEmpty())
                                        <div class="article-etiquettes">
                                            <h2 class="article-etiquettes__titre">Étiquettes</h2>
                                            <ul>
                                                @foreach ($post->tags->sortBy('name') as $etiquette)
                                                    <li><a href="{{ route('posts.tag', $etiquette) }}">{{ $etiquette->name }}</a></li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    {{--
                                        Rubriques et navigation restent dans la colonne de
                                        l'article : hors de celle-ci, ce sont des éléments
                                        flex sans largeur, qui se collent au bord gauche du
                                        conteneur au lieu de s'aligner sur le texte.
                                    --}}
                                    <div class="!flex !flex-wrap !items-center !gap-2 article-rubriques">
                                        @foreach ($categories as $categorie)
                                            <a href="{{ route('posts.index', ['categorie' => $categorie->slug]) }}" class="at-btn filter-btn btn-sm">{{ $categorie->name }}</a>
                                        @endforeach
                                    </div>

                                    <div class="flex flex-wrap -mx-3 [&>*]:px-3 pt-40">
                                        <div class="w-full md:w-5/12 !mr-auto !flex !flex-col !gap-2">
                                            @if ($previous)
                                            <a href="{{ route('posts.show', $previous) }}" aria-label="Actualité précédente">
                                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="13" viewBox="0 0 14 13" fill="none">
                                                    <path d="M3.19036 5.64852H13.3333V7.31518H3.19036L7.66033 11.7851L6.48183 12.9636L0 6.48185L6.48183 0L7.66033 1.17851L3.19036 5.64852Z" fill="currentColor" />
                                                </svg>
                                                <span class="!uppercase">Préc.</span>
                                            </a>
                                            <h3 class="h6 fw-600">
                                                <a href="{{ route('posts.show', $previous) }}">{{ $previous->title }}</a>
                                            </h3>
                                            @endif
                                        </div>
                                        <div class="w-full md:w-5/12 !ml-auto !flex !flex-col !gap-2 !text-right">
                                            @if ($next)
                                            <a href="{{ route('posts.show', $next) }}" aria-label="Actualité suivante"><span class="!uppercase">Suiv.</span>
                                                <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 22 22" fill="none">
                                                    <path d="M12.5 6.5L17.2143 11L12.5 15.5" stroke="currentColor" stroke-width="1.28571" stroke-linecap="round" stroke-linejoin="round" />
                                                    <path d="M16.9999 11H4.78564" stroke="currentColor" stroke-width="1.28571" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </a>
                                            <h3 class="h6 fw-600">
                                                <a href="{{ route('posts.show', $next) }}">{{ $next->title }}</a>
                                            </h3>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- blog-details section 2 -->
                <div class="sec-2-blog-details !overflow-hidden pt-100 pb-100 bg-neutral-50">
                    <div class="container">
                        <div class="!items-center flex flex-wrap -mx-3 [&>*]:px-3">
                            <div class="w-full">
                                <h2 class="h5 fw-600 mb-10">{{ $post->category ? 'Dans la même rubrique : '.$post->category->name : 'À lire aussi' }}</h2>
                            </div>
                        </div>
                        <div class="pt-20 actualites-grille">
                            <!-- beautify ignore:start -->
            @forelse ($related as $autre)
                                <x-site.blog-card :post="$autre"
                                    :fallback="asset('assets/imgs/pages/'.$replis[$loop->index % count($replis)])" />
                            @empty
                                <p class="col-span-full">
                                    {{ $post->category ? 'C’est pour l’instant la seule actualité de la rubrique « '.$post->category->name.' ».' : 'Aucune autre actualité à proposer pour l’instant.' }}
                                    <a href="{{ route('posts.index') }}" class="!underline">Voir toutes les actualités</a>
                                </p>
                            @endforelse
                        </div>
                    </div>
                </div>
