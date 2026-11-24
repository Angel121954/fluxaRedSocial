@props(['diary'])

@if($diary)
@php
    $responsesCount = (int) ($diary->responses_count ?? 0);
    $closesAt = $diary->closes_at;
@endphp

<section class="diary-feed-card" aria-labelledby="diary-feed-question">
    <div class="diary-feed-card__head">
        <span class="diary-feed-card__badge">
            Diario de hoy
            <span aria-hidden="true">·</span>
            #{{ $diary->question_number }}
        </span>

        @if($closesAt)
        <span class="diary-feed-card__countdown">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <polyline points="12 6 12 12 16 14" />
            </svg>
            Cierra {{ $closesAt->diffForHumans() }}
        </span>
        @endif
    </div>

    <h2 class="diary-feed-card__question" id="diary-feed-question">
        {{ $diary->content }}
        @if($diary->emoji)
        <span class="diary-feed-card__emoji" aria-hidden="true">{{ $diary->emoji }}</span>
        @endif
    </h2>

    <div class="diary-feed-card__footer">
        <span class="diary-feed-card__responses">
            <strong>{{ number_format($responsesCount, 0, ',', '.') }}</strong>
            {{ $responsesCount === 1 ? 'respuesta' : 'respuestas' }}
        </span>

        <a href="{{ route('diary.index') }}" class="diary-feed-card__cta">
            {{ $responsesCount === 0 ? 'Sé el primero en responder' : 'Ver respuestas' }}
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M5 12h14" />
                <path d="m12 5 7 7-7 7" />
            </svg>
        </a>
    </div>
</section>
@endif
