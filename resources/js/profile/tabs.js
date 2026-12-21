(function () {
    const tabsBar = document.querySelector('.tabs-bar');
    const tabsScroll = document.querySelector('.tabs-scroll');
    const tabs = Array.from(document.querySelectorAll('.tab'));
    const panels = Array.from(document.querySelectorAll('[data-panel]'));

    if (!tabs.length || !panels.length) {
        return;
    }

    function updateTabsOverflow() {
        if (!tabsBar || !tabsScroll) {
            return;
        }

        const maxScroll = tabsScroll.scrollWidth - tabsScroll.clientWidth;
        const hasOverflow = maxScroll > 2;

        tabsBar.classList.toggle('has-scroll-left', hasOverflow && tabsScroll.scrollLeft > 4);
        tabsBar.classList.toggle('has-scroll-right', hasOverflow && tabsScroll.scrollLeft < maxScroll - 4);
    }

    function activateTab(tab, { focus = false, scrollIntoView = false } = {}) {
        tabs.forEach(function (candidate) {
            const isActive = candidate === tab;

            candidate.classList.toggle('active', isActive);
            candidate.setAttribute('aria-selected', isActive ? 'true' : 'false');
            candidate.tabIndex = isActive ? 0 : -1;
        });

        panels.forEach(function (panel) {
            panel.hidden = panel.dataset.panel !== tab.dataset.tab;
        });

        if (focus) {
            tab.focus();
        }

        if (scrollIntoView) {
            tab.scrollIntoView({ behavior: 'smooth', inline: 'nearest', block: 'nearest' });
        }
    }

    tabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () {
            activateTab(tab, { scrollIntoView: true });
        });

        tab.addEventListener('keydown', function (event) {
            let nextIndex = null;

            switch (event.key) {
                case 'ArrowRight':
                    nextIndex = (index + 1) % tabs.length;
                    break;
                case 'ArrowLeft':
                    nextIndex = (index - 1 + tabs.length) % tabs.length;
                    break;
                case 'Home':
                    nextIndex = 0;
                    break;
                case 'End':
                    nextIndex = tabs.length - 1;
                    break;
                default:
                    return;
            }

            event.preventDefault();
            activateTab(tabs[nextIndex], { focus: true, scrollIntoView: true });
        });
    });

    if (tabsScroll) {
        tabsScroll.addEventListener('scroll', updateTabsOverflow, { passive: true });
        window.addEventListener('resize', updateTabsOverflow, { passive: true });
    }

    const params = new URLSearchParams(window.location.search);
    const tabParam = params.get('tab');
    const requestedTab = tabParam ? tabs.find(function (tab) { return tab.dataset.tab === tabParam; }) : null;
    const initialTab = requestedTab
        || tabs.find(function (tab) { return tab.classList.contains('active'); })
        || tabs[0];

    activateTab(initialTab, { scrollIntoView: Boolean(requestedTab) });
    updateTabsOverflow();

    if (tabParam) {
        history.replaceState(null, '', window.location.pathname);
    }
})();
