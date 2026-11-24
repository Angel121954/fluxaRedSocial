@props([
    'people',
    'title' => 'Personas para seguir',
    'subtitle' => 'Comparten tu stack y están activas en Fluxa.',
])

@if($people->isNotEmpty())
<section class="suggested-people" aria-labelledby="suggested-people-title">
    <div class="suggested-people__head">
        <div>
            <h2 class="suggested-people__title" id="suggested-people-title">{{ $title }}</h2>
            <p class="suggested-people__subtitle">{{ $subtitle }}</p>
        </div>
        <a href="{{ route('explore.people') }}" class="suggested-people__all">Ver todos</a>
    </div>

    <div class="suggested-people__list">
        @foreach($people as $person)
        @php
            $personProfile = $person->profile;
        @endphp

        <article class="suggested-person" data-suggested-person="{{ $person->id }}">
            <a href="{{ route('profile.show', $person->username) }}" class="suggested-person__avatar-link">
                <img
                    src="{{ $person->avatar_url }}"
                    alt="Avatar de {{ $person->name }}"
                    class="suggested-person__avatar"
                    loading="lazy">
            </a>

            <div class="suggested-person__body">
                <a href="{{ route('profile.show', $person->username) }}" class="suggested-person__name">
                    {{ $person->name }}
                </a>
                <span class="suggested-person__handle">&#64;{{ $person->username }}</span>

                @if($personProfile?->specialty)
                <span class="suggested-person__specialty">
                    {{ \App\Models\Profile::SPECIALTY_LABELS[$personProfile->specialty] ?? ucfirst($personProfile->specialty) }}
                </span>
                @endif

                @if($person->technologies->isNotEmpty())
                <div class="suggested-person__techs">
                    @foreach($person->technologies->take(3) as $technology)
                    <span class="suggested-person__tech">{{ $technology->name }}</span>
                    @endforeach
                </div>
                @endif
            </div>

            @auth
            @if(auth()->user()->role !== 'guest')
            <button
                type="button"
                class="suggested-person__follow"
                data-url="{{ route('users.follow', $person) }}"
                aria-pressed="false">
                Seguir
            </button>
            @endif
            @endauth
        </article>
        @endforeach
    </div>
</section>
@endif
