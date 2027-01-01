@extends('layouts.site')

@php
    // Aperçu affiché quand on partage le lien : la couverture, sinon la première photo.
    $apercu = App\Support\ShareImage::url($post->cover_image ?? $post->images->first()?->path);
    $resume = $post->excerpt ?: Str::limit(App\Support\Markdown::toPlainText($post->body), 160);
@endphp

@section('title', $post->title.' — '.config('app.name'))
@section('meta_description', $resume ?: 'Actualité de l’ESCAT.')
@section('og_type', 'article')
@if ($apercu)
    @section('og_image', $apercu)
@endif
@section('smooth_class', 'z-index-3')
@section('main_class', 'bg-neutral-0')

@section('header')
    @include('site.partials.header-inner')
@endsection

@section('content')
    @include('site.pages.post-show')
@endsection

@section('footer')
    @include('site.partials.footer-inner')
@endsection
