@extends('layouts.app')
@section('content')
@section('title', 'Feed')
<x-topbar :profile="$profile" />

<h1 class="sr-only">Feed de proyectos</h1>

<div class="feed-layout" id="main-content">
  <div class="feed-main">
    <div class="feed-tabs">
      <a href="{{ route('feed.index', ['tab' => 'for-you']) }}" class="feed-tab {{ $tab === 'for-you' ? 'active' : '' }}">Para ti</a>
      <a href="{{ route('feed.index', ['tab' => 'following']) }}" class="feed-tab {{ $tab === 'following' ? 'active' : '' }}">Siguiendo</a>
    </div>

    @if($isFallback)
    <div class="feed-fallback" role="status">
      <span>Aún no sigues a nadie. Esto es lo que está pasando en Fluxa.</span>
      <a href="{{ route('explore.people') }}">Descubre a quién seguir</a>
    </div>
    @endif

    <x-suggested-people :people="$suggestedPeople" />

    <x-diary-feed-card :diary="$diary" />

    @if($topTechnologies->count() > 0)
    <div class="topics-bar">
      <div class="topics-grid" id="topicsGrid">
        @foreach($topTechnologies->take(5) as $tech)
        <a href="{{ route('explore.topic', $tech->slug) }}" class="topic-pill">#{{ $tech->name }}</a>
        @endforeach
        @foreach($topTechnologies->skip(5)->take(10) as $tech)
        <a href="{{ route('explore.topic', $tech->slug) }}" class="topic-pill more-topic" style="display: none">#{{ $tech->name }}</a>
        @endforeach
        @if($topTechnologies->count() > 5)
        <button class="topic-pill topic-pill-more" id="showMoreTopics">+{{ $topTechnologies->count() - 5 }}</button>
        @endif
      </div>
    </div>
    @endif

    <div id="publications-container">
      <x-project-list :projects="$projects" empty-cta-label="Explorar proyectos" empty-cta-href="{{ route('explore.trending') }}" />
    </div>
  </div>
</div>

<x-modal-comments />
<x-modal-report />
@endsection

@push('scripts')
@vite('resources/js/projects/modalComment.js')
@vite('resources/js/core/explore/index.js')
@vite('resources/js/core/explore/people.js')
@endpush
@push('styles')
@vite('resources/css/shared/modal.css')
@vite('resources/css/shared/suggested-people.css')
@vite('resources/css/core/explore.css')
@endpush