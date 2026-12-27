(function () {
    'use strict';

    const backdrop = document.getElementById('stackModal');
    const saveBtn = document.getElementById('stackModalSave');
    const searchInput = document.getElementById('stackModalSearch');
    const grid = document.getElementById('stackModalGrid');

    if (!backdrop) return;

    function openStack() {
        window.openModal('stackModal');
    }

    function closeStack() {
        window.closeModal('stackModal');
        if (searchInput) searchInput.value = '';
        filterItems('');
    }

    function filterItems(query) {
        if (!grid) return;
        const items = grid.querySelectorAll('.stack-modal-item');
        const q = query.toLowerCase();
        items.forEach(function (item) {
            const name = item.getAttribute('data-name') || '';
            item.style.display = name.includes(q) ? '' : 'none';
        });
    }

    function saveTechnologies() {
        if (!grid) return;
        const checked = grid.querySelectorAll('input[type="checkbox"]:checked');
        const ids = Array.from(checked).map(function (cb) {
            return cb.value;
        });

        saveBtn.disabled = true;
        saveBtn.textContent = 'Guardando...';

        fetch('/profile/technologies', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ technologies: ids }),
        })
        .then(function (res) {
            if (!res.ok) throw new Error('Error al guardar');
            return res.json();
        })
        .then(function () {
            closeStack();
            window.location.href = '/profile?tab=stack';
        })
        .catch(function () {
            if (typeof window.showToast === 'function') {
                window.showToast('No se pudieron guardar las tecnologías', 'error');
            }
        })
        .finally(function () {
            saveBtn.disabled = false;
            saveBtn.textContent = 'Guardar cambios';
        });
    }

    function markSuggestedAsAdded(ids) {
        ids.forEach(function (id) {
            const checkbox = grid?.querySelector('#st_' + id);
            if (checkbox) checkbox.checked = true;

            const chip = document.querySelector('.stack-suggested-chip[data-suggested-tech-id="' + id + '"]');
            if (chip) chip.remove();
        });

        const container = document.getElementById('stackSuggested');
        if (container && !container.querySelector('.stack-suggested-chip')) {
            container.remove();
        }
    }

    async function addSuggested(ids, button) {
        if (!ids.length || button.disabled) return;

        button.disabled = true;

        try {
            const res = await fetch('/profile/technologies/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ technologies: ids }),
            });

            if (!res.ok) throw new Error('Error al añadir tecnologías');

            markSuggestedAsAdded(ids);

            if (typeof window.showToast === 'function') {
                window.showToast('Tecnologías añadidas a tu stack', 'success');
            }
        } catch {
            button.disabled = false;
            if (typeof window.showToast === 'function') {
                window.showToast('No se pudieron añadir las tecnologías', 'error');
            }
        }
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-open-stack-modal]')) {
            openStack();
            return;
        }

        const addButton = e.target.closest('[data-add-suggested]');
        if (addButton) {
            addSuggested([addButton.getAttribute('data-add-suggested')], addButton);
            return;
        }

        const addAllButton = e.target.closest('#stackSuggestedAll');
        if (addAllButton) {
            const ids = Array.from(document.querySelectorAll('.stack-suggested-chip[data-suggested-tech-id]'))
                .map(function (chip) {
                    return chip.getAttribute('data-suggested-tech-id');
                });

            addSuggested(ids, addAllButton);
        }
    });

    if (saveBtn) saveBtn.addEventListener('click', saveTechnologies);

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            filterItems(this.value);
        });
    }

    window.openStackModal = openStack;
})();
