import { escapeHtml } from './escapeHtml.js';

/**
 * Escapa el texto y convierte @usuario en enlaces internos al perfil.
 */
export function linkifyMentions(text) {
    return escapeHtml(String(text ?? '')).replace(
        /(?<![\w])@([A-Za-z0-9_]{3,30})/g,
        (match, username) => `<a class="mention-link" href="/profile/${encodeURIComponent(username)}">@${username}</a>`
    );
}
