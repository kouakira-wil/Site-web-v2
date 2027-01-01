@php
    $replis = ['img-12.jpg', 'img-13.jpg', 'img-14.jpg'];
    $nombre = $posts->count();
@endphp

@extends('layouts.site')

@section('title', $tag->name.' : actualités — '.config('app.name'))
@section('meta_description', 'Les actualités de l’ESCAT sur le thème « '.$tag->name.' ».')
@section('smooth_class', 'z-index-3')
@section('main_class', 'bg-neutral-0 sd3-page')

@section('header')
    @include('site.partials.header-inner')
@endsection

@section('content')
    <x-site.page-header page="journal" eyebrow="Actualités" :title="$tag->name"
                        :intro="$nombre > 1 ? $nombre.' articles portent cette étiquette.' : 'Un article porte cette étiquette.'"
                        :tags="[]" :crumb-label="$tag->name"
                        crumb-parent="Actualités" :crumb-parent-url="route('posts.index')" />

    <section class="etiquette-page">
        <div class="container">
            <div class="actualites-grille">
                @foreach ($posts as $post)
                    <x-site.blog-card :post="$post" :fallback="asset('assets/imgs/pages/'.$replis[$loop->index % count($replis)])" />
                @endforeach
            </div>

            <a class="etiquette-page__retour" href="{{ route('posts.index') }}">Voir toutes les actualités</a>
        </div>
    </section>
@endsection

@section('footer')
    @include('site.partials.footer-inner')
@endsection
