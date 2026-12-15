@extends('layouts.app')
@section('title', 'Privacidad')
@section('content')
<x-topbar :profile="$profile" />

<div class="edit-layout">
    <x-sidebar :profile="$profile" />

    <main class="main-content" id="main-content">
        <h1 class="page-title">Privacidad</h1>
        <p class="page-subtitle">Gestiona la privacidad y protección de tu cuenta</p>

        <form action="{{ route('privacy.update') }}" method="POST" id="privacyForm">
            @csrf
            @method('PATCH')

            <div class="toggle-group">

                <div class="toggle-row">
                    <div class="toggle-info">
                        <span class="toggle-label">Perfil privado</span>
                        <span class="toggle-desc">Oculta tu perfil y tus proyectos: solo tú podrás verlos.</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="visibility" value="private"
                            {{ old('visibility', $profile->visibility ?? 'public') === 'private' ? 'checked' : '' }}>
                        <span class="toggle-track">
                            <span class="toggle-thumb"></span>
                        </span>
                    </label>
                </div>

                <div class="toggle-row">
                    <div class="toggle-info">
                        <span class="toggle-label">Aceptar mensajes directos</span>
                        <span class="toggle-desc">Permitir que otros usuarios te envíen mensajes directos.</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="accept_messages" value="1"
                            {{ old('accept_messages', $profile->accept_messages ?? true) ? 'checked' : '' }}>
                        <span class="toggle-track">
                            <span class="toggle-thumb"></span>
                        </span>
                    </label>
                </div>

                <div class="toggle-row">
                    <div class="toggle-info">
                        <span class="toggle-label">Mostrar el correo electrónico en el perfil</span>
                        <span class="toggle-desc">Permitir que tu dirección de correo electrónico sea visible en tu perfil. También se usa como valor por defecto en tu CV.</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="show_email" value="1"
                            {{ old('show_email', $profile->show_email ?? false) ? 'checked' : '' }}>
                        <span class="toggle-track">
                            <span class="toggle-thumb"></span>
                        </span>
                    </label>
                </div>

                <div class="toggle-row">
                    <div class="toggle-info">
                        <span class="toggle-label">Mostrar proyectos favoritos</span>
                        <span class="toggle-desc">Permitir que otros desarrolladores vean tus proyectos favoritos en tu perfil.</span>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" name="show_favorites" value="1"
                            {{ old('show_favorites', $profile->show_favorites ?? false) ? 'checked' : '' }}>
                        <span class="toggle-track">
                            <span class="toggle-thumb"></span>
                        </span>
                    </label>
                </div>

                <div class="toggle-row">
                    <div class="toggle-info">
                        <span class="toggle-label">Usuarios bloqueados</span>
                        <span class="toggle-desc">Gestiona las personas que bloqueaste y que no pueden interactuar contigo.</span>
                    </div>
                    <a href="{{ route('blocked.index') }}" class="btn btn-secondary">Gestionar</a>
                </div>

            </div>

            <div class="form-actions">
                <x-btn-cancel href="{{ route('profile.index') }}" />
                <x-btn-submit>Guardar cambios</x-btn-submit>
            </div>

        </form>
    </main>
</div>

@endsection

@push('styles')
@vite('resources/css/profile/shared.css')
@vite('resources/css/profile/sidebar.css')
@vite('resources/css/settings/privacy.css')
@endpush

@push('scripts')
@vite('resources/js/profile/avatar.js')
@endpush