/**
 * explore/projectMenu.js — Dropdown de acciones por proyecto
 */

import { showToast } from '../../shared/toast.js';

// ── Abrir / cerrar dropdown ────────────────────────────────────────────────
document.addEventListener('click', (e) => {
    const menuBtn = e.target.closest('.post-menu-btn, .msn-card-menu');
    const dropItem = e.target.closest('.drop-item');

    if (menuBtn) {
        e.preventDefault();
        e.stopPropagation();

        const projectId = menuBtn.dataset.projectId;
        const dropdown = menuBtn.closest('.drop-wrap')?.querySelector('.drop-menu')
            || document.querySelector(`.drop-menu[data-project-id="${projectId}"]`);

        // Cerrar otros dropdowns abiertos
        document.querySelectorAll('.drop-menu').forEach(d => {
            if (d !== dropdown) d.classList.remove('open');
        });
        document.querySelectorAll('.post-menu-btn, .msn-card-menu').forEach(b => {
            if (b !== menuBtn) {
                b.classList.remove('is-open');
                b.setAttribute('aria-expanded', 'false');
            }
        });

        const isOpen = dropdown?.classList.toggle('open');
        menuBtn.classList.toggle('is-open', isOpen);
        menuBtn.setAttribute('aria-expanded', String(Boolean(isOpen)));
        return;
    }

    if (dropItem) {
        const { action, projectId } = dropItem.dataset;

        // Solo interceptar drop-items de proyectos con action definida
        // Los <a href> del perfil (Configuración, Descargar CV) no tienen action
        if (!action) return;

        e.preventDefault();

        handleProjectAction(action, projectId, dropItem, () => {
            dropItem.closest('.drop-menu')?.classList.remove('open');
            const trigger = dropItem.closest('.drop-wrap')?.querySelector('.post-menu-btn, .msn-card-menu')
                || document.querySelector(`.post-menu-btn[data-project-id="${projectId}"], .msn-card-menu[data-project-id="${projectId}"]`);
            trigger?.classList.remove('is-open');
            trigger?.setAttribute('aria-expanded', 'false');
        });
        return;
    }

    // Click fuera → cerrar todos
    closeAllProjectMenus();
});

// Cerrar con Escape
document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    closeAllProjectMenus();
});

function closeAllProjectMenus() {
    document.querySelectorAll('.drop-menu.open').forEach(d => d.classList.remove('open'));
    document.querySelectorAll('.post-menu-btn.is-open, .msn-card-menu.is-open').forEach(b => {
        b.classList.remove('is-open');
        b.setAttribute('aria-expanded', 'false');
    });
}

// ── Lógica de acciones ────────────────────────────────────────────────────
function recordShare(projectSlug) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    if (!csrfToken || !projectSlug) return;

    fetch(`/projects/${projectSlug}/share`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
        },
        credentials: 'same-origin',
    }).catch(() => {
        // El compartir ya ocurrió; el contador no debe bloquear la acción.
    });
}

function handleProjectAction(action, projectId, dropItem, closeMenu) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
    const projectSlug = dropItem.closest('.drop-menu')?.dataset.projectSlug || projectId;
    const shareUrl = new URL(`/projects/${projectSlug}`, window.location.origin);
    shareUrl.searchParams.set('utm_source', 'fluxa');
    shareUrl.searchParams.set('utm_medium', 'share');
    shareUrl.searchParams.set('utm_campaign', 'project_shared');
    const url = shareUrl.toString();

    switch (action) {
        case 'bookmark': {
            const span = dropItem.querySelector('span');
            const isBookmarked = span.textContent.includes('Quitar');
            span.textContent = isBookmarked ? 'Agregar a favoritos' : 'Quitar de favoritos';
            closeMenu?.();

            dropItem.style.pointerEvents = 'none';
            dropItem.style.opacity = '0.5';

            fetch(`/projects/${projectId}/bookmark`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                credentials: 'same-origin',
            })
                .then(res => {
                    if (!res.ok) throw new Error('Network response was not ok');
                    return res.json();
                })
                .then(data => {
                    span.textContent = data.is_bookmarked ? 'Quitar de favoritos' : 'Agregar a favoritos';
                })
                .catch(() => {
                    span.textContent = isBookmarked ? 'Quitar de favoritos' : 'Agregar a favoritos';
                    showToast('No se pudo actualizar el favorito', 'error');
                })
                .finally(() => {
                    dropItem.style.pointerEvents = '';
                    dropItem.style.opacity = '';
                });
            break;
        }

        case 'share':
        case 'copy-link':
            closeMenu?.();
            if (navigator.share) {
                navigator.share({ url })
                    .then(() => recordShare(projectSlug))
                    .catch(() => {});
            } else {
                navigator.clipboard.writeText(url);
                showToast('Enlace copiado');
                recordShare(projectSlug);
            }
            break;

        case 'edit':
            closeMenu?.();
            if (typeof window.abrirEditModal === 'function') {
                window.abrirEditModal(projectId);
            }
            break;

        case 'delete':
            const card = dropItem.closest('.post-card, .msn-card');
            const title = card?.querySelector('.project-title, .msn-card-title')?.textContent?.trim() ?? 'este proyecto';
            closeMenu?.();

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: '¿Eliminar proyecto?',
                    text: 'Se eliminará "' + title + '" permanentemente.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                }).then(function (result) {
                    if (!result.isConfirmed) return;
                    deleteProject(projectId, card);
                });
            } else {
                if (confirm('¿Eliminar "' + title + '" permanentemente?')) {
                    deleteProject(projectId, card);
                }
            }
            break;

        case 'report':
            closeMenu?.();
            const reportForm = document.getElementById('reportForm');
            const reportTitle = document.getElementById('reportModal-title');
            const reportDesc = document.getElementById('reportModalDesc');
            if (reportTitle) reportTitle.textContent = 'Reportar proyecto';
            if (reportDesc) reportDesc.textContent = '¿Por qué quieres reportar este proyecto?';
            if (reportForm) {
                reportForm.dataset.projectId = projectId;
                reportForm.removeAttribute('data-user-id');
                reportForm.dataset.type = 'project';
            }
            const reasonField = document.getElementById('reportReason');
            if (reasonField) reasonField.value = '';
            window.openModal('reportModal');
            break;
    }
}

// ── Eliminar proyecto ──────────────────────────────────────────────────────
function deleteProject(projectId, card) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    fetch('/projects/' + projectId, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: '_method=DELETE',
    })
        .then(function (res) {
            if (!res.ok) throw new Error();
            return res.json();
        })
        .then(function (data) {
            showToast(data.message || 'Proyecto eliminado', 'success');
            card.style.transition = 'opacity 0.3s, transform 0.3s';
            card.style.opacity = '0';
            card.style.transform = 'translateX(20px)';
            setTimeout(function () { card.remove(); }, 300);
        })
        .catch(function () {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Error', 'No se pudo eliminar el proyecto.', 'error');
            } else {
                alert('No se pudo eliminar el proyecto.');
            }
        });
}

// ── Submit de reporte ─────────────────────────────────────────────────────
document.getElementById('reportForm')?.addEventListener('submit', async function (e) {
    e.preventDefault();

    const reason = document.getElementById('reportReason').value.trim();

    if (reason.length < 10) {
        showToast('El motivo debe tener al menos 10 caracteres', 'error');
        return;
    }

    const type = this.dataset.type || 'project';
    let url;
    if (type === 'user' && this.dataset.userId) {
        url = `/users/${this.dataset.userId}/report`;
    } else {
        url = `/projects/${this.dataset.projectId}/report`;
    }

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ reason }),
        });

        const data = await res.json().catch(() => ({}));

        if (res.status === 403) {
            showToast('No puedes reportar este contenido', 'error');
            return;
        }

        if (!res.ok) {
            showToast(data.message || data.errors?.reason?.[0] || 'No se pudo enviar el reporte', 'error');
            return;
        }

        window.closeModal('reportModal');
        showToast(data.message || 'Reporte enviado');
    } catch {
        showToast('No se pudo enviar el reporte. Intenta de nuevo.', 'error');
    }
});
