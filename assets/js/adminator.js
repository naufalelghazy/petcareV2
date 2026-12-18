/**
 * Adminator Dashboard Micro-Interactions & Sidebar Controller
 * Implements: Collapsible sidebar, LocalStorage state persistence, mobile drawer
 */

document.addEventListener('DOMContentLoaded', function () {
    const html = document.documentElement;
    const body = document.body;
    const sidebar = document.querySelector('.sidebar');
    const toggleBtns = document.querySelectorAll('.sidebar-toggler, #sidebarToggle');
    const backdrop = document.createElement('div');
    backdrop.className = 'sidebar-backdrop';
    document.body.appendChild(backdrop);

    function applyCollapsed(collapsed) {
        html.classList.toggle('sidebar-collapsed', collapsed);
        body.classList.toggle('sidebar-collapsed', collapsed);
    }

    // 1. Restore Sidebar State from localStorage (Desktop only, synced with pre-paint head script)
    if (window.innerWidth >= 992) {
        applyCollapsed(localStorage.getItem('petcare_sidebar_collapsed') === 'true');
    } else {
        applyCollapsed(false);
    }

    // Re-enable smooth transition only after initial paint completes
    requestAnimationFrame(() => {
        requestAnimationFrame(() => {
            html.classList.remove('sidebar-no-anim');
        });
    });

    // 2. Toggle Handler
    toggleBtns.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            if (window.innerWidth < 992) {
                body.classList.toggle('sidebar-mobile-open');
            } else {
                const next = !html.classList.contains('sidebar-collapsed');
                applyCollapsed(next);
                localStorage.setItem('petcare_sidebar_collapsed', next);
            }
        });
    });

    // 3. Close on backdrop click (Mobile)
    backdrop.addEventListener('click', function () {
        body.classList.remove('sidebar-mobile-open');
    });

    // 4. Close mobile sidebar on navigation link click
    if (sidebar) {
        sidebar.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) {
                    body.classList.remove('sidebar-mobile-open');
                }
            });
        });
    }

    // 5. Window resize listener
    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) {
            body.classList.remove('sidebar-mobile-open');
            applyCollapsed(localStorage.getItem('petcare_sidebar_collapsed') === 'true');
        } else {
            applyCollapsed(false);
        }
    });

    // 6. Global Topbar Quick Search
    const searchInput = document.getElementById('globalQuickSearch');
    const searchWrap = document.querySelector('.topbar-search-wrap');
    const searchBox = document.querySelector('.topbar-search');
    const searchDropdown = document.getElementById('globalSearchResults');
    const searchClearBtn = document.getElementById('globalSearchClear');

    if (searchInput && searchWrap && searchDropdown) {
        let searchTimer = null;
        let activeController = null;
        let currentItems = [];
        let activeIdx = -1;

        function setDropdownOpen(open) {
            searchDropdown.hidden = !open;
            if (searchBox) {
                searchBox.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
        }

        function escapeHtml(str) {
            const div = document.createElement('div');
            div.textContent = str == null ? '' : String(str);
            return div.innerHTML;
        }

        function updateActiveItem(nextIdx) {
            const items = searchDropdown.querySelectorAll('.search-result-item');
            if (!items.length) {
                activeIdx = -1;
                return;
            }
            if (nextIdx < 0) nextIdx = items.length - 1;
            if (nextIdx >= items.length) nextIdx = 0;
            activeIdx = nextIdx;
            items.forEach((el, idx) => {
                const isActive = idx === activeIdx;
                el.classList.toggle('is-active', isActive);
                el.setAttribute('aria-selected', isActive ? 'true' : 'false');
                if (isActive) {
                    el.scrollIntoView({ block: 'nearest' });
                }
            });
        }

        function renderState(msg, isError) {
            currentItems = [];
            activeIdx = -1;
            searchDropdown.innerHTML =
                '<div class="search-dropdown-state' + (isError ? ' is-error' : '') + '">' +
                escapeHtml(msg) +
                '</div>';
            setDropdownOpen(true);
        }

        function renderResults(query, items) {
            currentItems = items || [];
            activeIdx = -1;
            if (!currentItems.length) {
                renderState('Tidak ada hasil untuk "' + query + '".', false);
                return;
            }

            let html = '';
            let lastGroup = '';
            currentItems.forEach((item, idx) => {
                if (item.group !== lastGroup) {
                    lastGroup = item.group;
                    html += '<div class="search-group-label">' + escapeHtml(lastGroup) + '</div>';
                }
                html +=
                    '<a class="search-result-item" role="option" aria-selected="false" data-idx="' + idx + '" href="' + escapeHtml(item.url) + '">' +
                    '<span class="search-result-title">' + escapeHtml(item.title) + '</span>' +
                    (item.subtitle ? '<span class="search-result-sub">' + escapeHtml(item.subtitle) + '</span>' : '') +
                    '</a>';
            });

            searchDropdown.innerHTML = html;
            setDropdownOpen(true);
        }

        async function runSearch(query) {
            if (activeController) {
                activeController.abort();
            }
            activeController = new AbortController();
            renderState('Mencari...', false);

            try {
                const res = await fetch('api_global_search.php?q=' + encodeURIComponent(query), {
                    signal: activeController.signal,
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }
                const data = await res.json();
                renderResults(query, data.results || []);
            } catch (err) {
                if (err.name === 'AbortError') return;
                renderState('Gagal memuat hasil pencarian.', true);
            }
        }

        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim();
            if (searchClearBtn) {
                searchClearBtn.hidden = q.length === 0;
            }
            clearTimeout(searchTimer);
            if (!q) {
                if (activeController) activeController.abort();
                setDropdownOpen(false);
                searchDropdown.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(() => runSearch(q), 200);
        });

        searchInput.addEventListener('focus', function () {
            if (searchInput.value.trim() && searchDropdown.innerHTML.trim() !== '') {
                setDropdownOpen(true);
            }
        });

        searchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                setDropdownOpen(false);
                searchInput.blur();
                return;
            }
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                updateActiveItem(activeIdx + 1);
                return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                updateActiveItem(activeIdx - 1);
                return;
            }
            if (e.key === 'Enter') {
                const items = searchDropdown.querySelectorAll('.search-result-item');
                const target = activeIdx >= 0 ? items[activeIdx] : items[0];
                if (target) {
                    e.preventDefault();
                    window.location.href = target.getAttribute('href');
                }
            }
        });

        if (searchClearBtn) {
            searchClearBtn.addEventListener('click', function () {
                searchInput.value = '';
                searchClearBtn.hidden = true;
                setDropdownOpen(false);
                searchDropdown.innerHTML = '';
                searchInput.focus();
            });
        }

        document.addEventListener('click', function (e) {
            if (!searchWrap.contains(e.target)) {
                setDropdownOpen(false);
            }
        });
    }
});
