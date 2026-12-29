import { showToast } from '../shared/toast.js';

async function compartirPerfil(username, name) {
    const shareUrl = new URL(`/profile/${username}`, window.location.origin);
    shareUrl.searchParams.set('utm_source', 'fluxa');
    shareUrl.searchParams.set('utm_medium', 'share');
    shareUrl.searchParams.set('utm_campaign', 'profile_shared');

    const url = shareUrl.toString();
    const title = `${name} en Fluxa`;
    const text = `Mira el perfil de ${name} en Fluxa: builder construyendo en público.`;

    // Web Share API → solo en móvil (falla silenciosamente en desktop sin HTTPS)
    const isMobile = /Mobi|Android/i.test(navigator.userAgent);
    if (navigator.share && isMobile) {
        try {
            await navigator.share({ title, text, url });
        } catch (err) {
            if (err.name !== 'AbortError') console.error(err);
        }
        return;
    }

    // Fallback → copiar al portapapeles
    try {
        await navigator.clipboard.writeText(url);
        showToast('¡Enlace copiado al portapapeles!', 'success');
    } catch {
        // Fallback legacy para HTTP o navegadores sin clipboard API
        const input = document.createElement('input');
        input.value = url;
        document.body.appendChild(input);
        input.select();
        document.execCommand('copy');
        document.body.removeChild(input);
        showToast('¡Enlace copiado al portapapeles!', 'success');
    }
}

document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-share-profile]');
    if (!button) return;

    compartirPerfil(button.dataset.username, button.dataset.name);
});
