@extends('layouts.app')
@section('title', $user->name ?? 'Perfil')
@section('meta_description', Str::limit(strip_tags($profile->bio ?? ''), 155))
@section('og_title', $user->name.($profile->specialty ? ' · '.ucfirst($profile->specialty) : ''))
@section('og_description', Str::limit(strip_tags($profile->bio ?? ''), 155))
@section('og_image', $user->avatar_url)
@section('og_type', 'profile')
@section('og_url', route('profile.show', $user->username))
@section('canonical', route('profile.show', $user->username))

@push('meta')
<script type="application/ld+json">
    {!! json_encode([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $user->name,
        'url' => route('profile.show', $user->username),
        'image' => $user->avatar_url,
        'jobTitle' => $profile->specialty ? ucfirst($profile->specialty) : null,
        'description' => Str::limit(strip_tags($profile->bio ?? ''), 200),
        'sameAs' => array_values(array_filter([
            $profile->github_url,
            $profile->linkedin_url,
            $profile->twitter_url,
            $profile->website_url,
        ])),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@endpush

@section('content')
<x-topbar :profile="$user->profile" />

@section('body-attributes')
    data-user-avatar="{{ $user->avatar_url }}"
    data-user-name="{{ $user->name }}"
    data-user-handle="{{ $user->username }}"
@endsection
    <!-- ══════════════════════════════════════════
     PROFILE HEADER
══════════════════════════════════════════ -->
    <div class="profile-band">
        <div class="profile-inner">
            <div class="profile-row">
                <!-- Avatar -->
                <div class="avatar-wrap{{ (isset($isOwner) && $isOwner) ? ' is-owner' : '' }}" id="avatarWrap">
                    <img
                        src="{{ str_replace('type=normal', 'type=large', $user->avatar_url) }}"
                        alt="{{ $user->username }}"
                        class="avatar-img"
                        id="avatarImg" />

                    <div class="avatar-overlay">
                        @if(isset($isOwner) && $isOwner)
                        <button
                            class="av-btn btnCam"
                            aria-label="Cambiar foto"
                            title="Cambiar foto">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </button>
                        @endif
                        <button
                            class="av-btn btnView"
                            aria-label="Ver foto"
                            title="Ver foto completa">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>

                </div>

                <!-- Meta -->
                <div class="profile-meta">
                    <div class="meta-top">
                        <div class="meta-left">
                            <div class="name-row">
                                <h1 class="profile-name">{{ $user->name }}</h1>
                                @if(!empty($specialtyLabel))
                                <span class="profile-role-badge">{{ $specialtyLabel }}</span>
                                @endif
                            </div>

                            <div class="handle-row">
                                <p class="handle">&#64;{{ $user->username }}</p>
                                @if(!empty($intentLabel))
                                <span class="profile-intent">
                                    <span class="profile-intent__dot" aria-hidden="true"></span>
                                    {{ $intentLabel }}
                                </span>
                                @endif
                            </div>

                            @if(filled($profile->bio))
                            <p class="bio">{{ $profile->bio }}</p>
                            @endif

                            @if(!empty($hasProfileDetails))
                            <div class="profile-details">
                                @if(!empty($locationLabel))
                                <span class="profile-detail-item">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>{{ $locationLabel }}</span>
                                </span>
                                @endif

                                @if(!empty($websiteUrl))
                                <a
                                    href="{{ $websiteUrl }}"
                                    class="profile-url"
                                    target="_blank"
                                    rel="noopener noreferrer">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                    <span>{{ $websiteLabel }}</span>
                                </a>
                                @endif

                                @if(!empty($publicEmail))
                                <a href="mailto:{{ $publicEmail }}" class="profile-url">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    <span>{{ $publicEmail }}</span>
                                </a>
                                @endif

                                @if(!empty($socialLinks))
                                <div class="profile-socials">
                                    @foreach($socialLinks as $social)
                                    <a
                                        href="{{ $social['url'] }}"
                                        class="profile-social-link"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        aria-label="{{ $social['label'] }}"
                                        title="{{ $social['label'] }}">
                                        @if($social['key'] === 'github')
                                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844a9.59 9.59 0 012.504.338c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.02 10.02 0 0022 12.017C22 6.484 17.522 2 12 2z" />
                                        </svg>
                                        @elseif($social['key'] === 'linkedin')
                                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M19 3a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h14m-.5 15.5v-5.3a3.26 3.26 0 00-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 011.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 001.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 00-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z" />
                                        </svg>
                                        @elseif($social['key'] === 'twitter')
                                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z" />
                                        </svg>
                                        @endif
                                    </a>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            @endif
                        </div>

                        <!-- Actions -->
                        <div class="meta-actions" data-is-owner="{{ json_encode($isOwner) }}" data-is-following="{{ json_encode($isFollowing ?? false) }}" data-is-followed-by="{{ json_encode($isFollowedBy ?? false) }}" data-profile-user-id="{{ $user->id }}">
                            @if(isset($isOwner) && $isOwner)
                            <div class="drop-wrap" data-is-owner="true">
                                <button class="btn-icon" id="btnMore" aria-label="Más opciones">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01" />
                                    </svg>
                                </button>
                                <div class="drop-menu" id="dropMenu">
                                    <div id="ownOpts">
                                        <a href="{{ route('configuration.index') }}" class="drop-item">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z" />
                                            </svg>
                                            Editar perfil
                                        </a>
                                        <button class="drop-item" data-share-profile data-username="{{ $user->username }}" data-name="{{ $user->name }}">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                            </svg>
                                            Compartir perfil
                                        </button>
                                        <a href="{{ route('cv.download.public') }}" title="¡Recuerda llenar toda la información correspondiente del perfil para mejorar el CV! :)" class="drop-item">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                            Descargar CV
                                        </a>
                                        <div class="drop-sep"></div>
                                        <button class="drop-item" id="btnImportGitHub"
                                            data-has-token="{{ $user->github_token ? 'true' : 'false' }}"
                                            data-api-repos-url="{{ route('github.repos.list') }}"
                                            data-api-import-url="{{ route('github.repos.import') }}"
                                            data-connect-url="{{ route('github.connect') }}">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2C6.477 2 2 6.484 2 12.017c0 4.425 2.865 8.18 6.839 9.504.5.092.682-.217.682-.483 0-.237-.008-.868-.013-1.703-2.782.605-3.369-1.343-3.369-1.343-.454-1.158-1.11-1.466-1.11-1.466-.908-.62.069-.608.069-.608 1.003.07 1.531 1.032 1.531 1.032.892 1.53 2.341 1.088 2.91.832.092-.647.35-1.088.636-1.338-2.22-.253-4.555-1.113-4.555-4.951 0-1.093.39-1.988 1.029-2.688-.103-.253-.446-1.272.098-2.65 0 0 .84-.27 2.75 1.026A9.564 9.564 0 0112 6.844a9.59 9.59 0 012.504.338c1.909-1.296 2.747-1.027 2.747-1.027.546 1.379.202 2.398.1 2.651.64.7 1.028 1.595 1.028 2.688 0 3.848-2.339 4.695-4.566 4.943.359.309.678.92.678 1.855 0 1.338-.012 2.419-.012 2.747 0 .268.18.58.688.482A10.02 10.02 0 0022 12.017C22 6.484 17.522 2 12 2z" />
                                            </svg>
                                            <span>Importar desde GitHub</span>
                                        </button>
                                        <div id="share-toast" class="share-toast hidden">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span id="share-toast-msg">¡Enlace copiado!</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @else
                            @php
                            $btnText = $isFollowing ? 'Siguiendo' : ($isFollowedBy ? 'Seguir también' : 'Seguir');
                            @endphp

                            @auth
                            <button class="btn-follow{{ $isFollowing ? ' is-following' : '' }}" id="btnFollow" data-user-id="{{ $user->id }}">
                                <span id="btnFollowText">{{ $btnText }}</span>
                            </button>
                            @else
                            <a href="{{ route('login') }}" class="btn-follow">
                                <span>Seguir</span>
                            </a>
                            @endauth

                            @auth
                            @if($profile->accept_messages)
                            <a href="{{ isset($conversation) ? route('messages.index', ['conv' => $conversation->id]) : route('messages.chat', $user->username) }}" class="btn-message">
                                Mensaje
                            </a>
                            @endif
                            @endauth

                            <div class="drop-wrap" data-is-owner="false">
                                <button class="btn-icon" id="btnMore" aria-label="Más opciones">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01" />
                                    </svg>
                                </button>
                                <div class="drop-menu" id="dropMenu">
                                    <div id="otherOpts">
                                        <button class="drop-item" data-share-profile data-username="{{ $user->username }}" data-name="{{ $user->name }}">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                                            </svg>
                                            Compartir perfil
                                        </button>
                                        @auth
                                        @if(data_get($profile->cv_settings, 'allow_download', true))
                                        <a href="{{ route('cv.download.public', ['username' => $user->username]) }}" class="drop-item" target="_blank">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                            Descargar CV
                                        </a>
                                        @endif
                                        <div class="drop-sep"></div>
                                        <button class="drop-item danger">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                            </svg>
                                            Reportar
                                        </button>
                                        <button class="drop-item" id="btnBlockUser"
                                            data-user-id="{{ $user->id }}"
                                            data-blocked="{{ $isBlocked ? 'true' : 'false' }}"
                                            data-block-url="{{ route('users.block', $user) }}"
                                            data-unblock-url="{{ route('users.unblock', $user) }}">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                            </svg>
                                            <span id="btnBlockUserText">{{ $isBlocked ? 'Desbloquear' : 'Bloquear' }}</span>
                                        </button>
                                        @endauth
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                    </div>

                    <!-- Stats -->
                    <div class="stats-row">
                        <button type="button" class="stat {{ Auth::check() ? 'stat-clickable' : '' }}"
                            @auth data-stat-action="projects" data-user-id="{{ $user->id }}" title="Ver proyectos" @endauth
                            @guest disabled @endguest>
                            <span class="stat-n">{{ $projectsCount ?? $projects->count() }}</span><span class="stat-l">Proyectos</span>
                        </button>
                        <button type="button" class="stat {{ Auth::check() ? 'stat-clickable' : '' }}"
                            @auth data-stat-action="following" data-user-id="{{ $user->id }}" title="Ver usuarios que sigue" @endauth
                            @guest disabled @endguest>
                            <span class="stat-n">{{ $user->follows_count }}</span><span class="stat-l">Siguiendo</span>
                        </button>
                        <button type="button" class="stat {{ Auth::check() ? 'stat-clickable' : '' }}"
                            @auth data-stat-action="followers" data-user-id="{{ $user->id }}" title="Ver seguidores" @endauth
                            @guest disabled @endguest>
                            <span class="stat-n">{{ $user->followers_count }}</span><span class="stat-l">Seguidores</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
     TABS
══════════════════════════════════════════ -->
    <div class="tabs-bar">
        <div class="tabs-inner" role="tablist" aria-label="Secciones del perfil">
            <button type="button" class="tab active" id="tab-progress" data-tab="progress" role="tab" aria-selected="true" aria-controls="panel-progress" tabindex="0">Progreso</button>
            @if($isOwner || $hasCareerData)
            <button type="button" class="tab" id="tab-career" data-tab="career" role="tab" aria-selected="false" aria-controls="panel-career" tabindex="-1">Trayectoria</button>
            @endif
            <button type="button" class="tab" id="tab-projects" data-tab="projects" role="tab" aria-selected="false" aria-controls="panel-projects" tabindex="-1">Proyectos</button>
            <button type="button" class="tab" id="tab-stack" data-tab="stack" role="tab" aria-selected="false" aria-controls="panel-stack" tabindex="-1">Stack</button>
            <button type="button" class="tab" id="tab-badges" data-tab="badges" role="tab" aria-selected="false" aria-controls="panel-badges" tabindex="-1">Logros</button>
            @if($isOwner || $profile->show_favorites)
            <button type="button" class="tab" id="tab-favorites" data-tab="favorites" role="tab" aria-selected="false" aria-controls="panel-favorites" tabindex="-1">Favoritos</button>
            @endif
        </div>
    </div>

    <!-- ══════════════════════════════════════════
     CONTENT
══════════════════════════════════════════ -->

    {{-- Panel: Progreso --}}
    <div class="content" id="panel-progress" data-panel="progress" role="tabpanel" aria-labelledby="tab-progress">
        @php $typeLabels = [
        'project' => 'Proyecto',
        'work' => 'Experiencia',
        'education' => 'Educación',
        'badge' => 'Insignia',
        ]; @endphp

        <div class="activity-feed">
            @forelse ($timeline as $entry)
            @php $type = $entry['type']; $data = $entry['data']; @endphp
            <div class="act-card">
                <div class="act-head">
                    <span class="act-tag">{{ $typeLabels[$type] }}</span>
                    <span class="act-time">{{ $entry['date']->diffForHumans() }}</span>
                </div>

                @switch($type)
                @case('project')
                @if($data->privacy === 'public' || $isOwner || (Auth::check() && Auth::user()->can('view', $data)))
                <a href="{{ route('projects.show', $data) }}" class="act-title act-title--link">{{ $data->title }}</a>
                @else
                <strong class="act-title">{{ $data->title }}</strong>
                @endif
                @if($data->content)
                <p class="act-desc">{{ Str::limit($data->content, 120) }}</p>
                @endif
                @break

                @case('work')
                <strong class="act-title">{{ $data->position }}</strong>
                <span class="act-sub">{{ $data->company }}</span>
                @if(isset($data->type) && $data->type !== 'formal')
                <span class="act-tag act-tag--sm">{{ \App\Models\WorkExperience::TYPES[$data->type] ?? $data->type }}</span>
                @endif
                @break

                @case('education')
                <strong class="act-title">{{ $data->degree ?: 'Estudios' }}</strong>
                <span class="act-sub">{{ $data->institution }}</span>
                @break

                @case('badge')
                <strong class="act-title">{{ $data->name }}</strong>
                <span class="act-sub">{{ $data->description }}</span>
                @break
                @endswitch
            </div>
            @empty
            @if($isOwner)
            <div class="empty-state-wrap">
                <p class="empty-state">Aún no tienes actividad registrada. Publica tu primer proyecto para empezar.</p>
                <button type="button" class="empty-state-cta" data-create-project>Crear proyecto</button>
            </div>
            @else
            <p class="empty-state">Este usuario aún no tiene actividad registrada.</p>
            @endif
            @endforelse
        </div>
    </div>

    {{-- Panel: Trayectoria — experiencia, educación y certificaciones --}}
    @if($isOwner || $hasCareerData)
    <div class="content" id="panel-career" data-panel="career" role="tabpanel" aria-labelledby="tab-career" hidden>
        @include('profile.partials.career')
    </div>
    @endif

    {{-- Panel: Proyectos — Grid 2 columnas --}}
    <div class="content" id="panel-projects" data-panel="projects" role="tabpanel" aria-labelledby="tab-projects" hidden>
        <div class="projects-grid">
            @forelse ($projects as $project)
            <x-project-card-masonry :project="$project" />
            @empty
            @if($isOwner)
            <div class="empty-state-wrap">
                <p class="empty-state">Aún no has publicado proyectos.</p>
                <button type="button" class="empty-state-cta" data-create-project>Crear tu primer proyecto</button>
            </div>
            @else
            <p class="empty-state">Este usuario aún no tiene proyectos.</p>
            @endif
            @endforelse
        </div>
    </div>

    {{-- Panel: Stack --}}
    <div class="content" id="panel-stack" data-panel="stack" role="tabpanel" aria-labelledby="tab-stack" hidden>
        <x-stack-tab
            :technologies="$technologies"
            :isOwner="$isOwner"
            :groupedTechnologies="$groupedTechnologies"
            :categoryLabels="$categoryLabels"
            :categoryOrder="$categoryOrder"
            :favoriteTechIds="$favoriteTechIds" />
    </div>

    {{-- Panel: Logros --}}
    <div class="content" id="panel-badges" data-panel="badges" role="tabpanel" aria-labelledby="tab-badges" hidden>
        <x-badge-grid :badges="$badges ?? collect()" :all-badges="$allBadges ?? collect()" :is-owner="$isOwner" />
        @if($isOwner)
        <x-badges-modal
            :badges="$badges ?? collect()"
            :all-badges="$allBadges ?? collect()"
            :badgeCategories="$badgeCategories"
            :tierLabels="$tierLabels" />
        @endif
    </div>

    {{-- Panel: Favoritos --}}
    @if($isOwner || $profile->show_favorites)
    <div class="content" id="panel-favorites" data-panel="favorites" role="tabpanel" aria-labelledby="tab-favorites" hidden>
        @if(isset($favoriteProjects) && $favoriteProjects->count() > 0)
        @foreach($favoriteProjects as $project)
        <a href="{{ route('projects.show', $project) }}">
            <div class="p-card">
                <div class="card-head">
                    <h3 class="card-title">{{ $project->title }}</h3>
                </div>
                @if($project->content)
                <p class="card-desc">{{ $project->content }}</p>
                @endif
                @if($project->technologies->isNotEmpty())
                <div class="tech-row">
                    @foreach($project->technologies as $tech)
                    <span class="t-tag">{{ $tech->name }}</span>
                    @endforeach
                </div>
                @endif
            </div>
        </a>
        @endforeach
        @else
        @if($isOwner)
        <div class="empty-state-wrap">
            <p class="empty-state">No has guardado proyectos favoritos aún.</p>
            <a href="{{ route('explore.trending') }}" class="empty-state-cta">Explorar proyectos</a>
        </div>
        @else
        <p class="empty-state">Este usuario aún no tiene proyectos favoritos.</p>
        @endif
        @endif
    </div>
    @endif
    <!-- end content -->
    <x-modal-image :profile="$profile" />
    @if($isOwner)
    @include('profile.partials.stack-modal')
    @endif
    <input type="file" id="fileIn" accept="image/*" style="display: none" />
    <x-modal-comments />
    <x-modal-report />
    <x-followers-modal />
    <x-projects-modal />
    @include('profile.partials.github-import-modal')
@endsection

@push('styles')
@vite('resources/css/shared/modal.css')
@vite('resources/css/core/explore.css')
@vite('resources/css/profile/band.css')
@vite('resources/css/profile/actions.css')
@vite('resources/css/profile/stats.css')
@vite('resources/css/profile/tabs.css')
@vite('resources/css/profile/content.css')
@vite('resources/css/profile/career.css')
@vite('resources/css/profile/stack.css')
@vite('resources/css/profile/responsive.css')
@vite('resources/css/profile/modalImage.css')
@vite('resources/css/profile/badges.css')
@vite('resources/css/profile/followersModal.css')
@vite('resources/css/profile/projectsModal.css')
@vite('resources/css/profile/githubImport.css')
@endpush

@push('scripts')
@vite('resources/js/projects/modalComment.js')
@vite('resources/js/profile/index.js')
@vite('resources/js/profile/stackModal.js')
@vite('resources/js/profile/stackFavorite.js')
@vite('resources/js/profile/badgesModal.js')
@vite('resources/js/profile/followersModal.js')
@vite('resources/js/profile/projectsModal.js')
@vite('resources/js/profile/githubImport.js')
@endpush