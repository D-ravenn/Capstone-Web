(() => {
    const DEBOUNCE_MS = 300;
    const MIN_CHARS = 2;

    function escapeHtml(value) {
        return String(value ?? '')
            .replaceAll('&', '&amp;')
            .replaceAll('<', '&lt;')
            .replaceAll('>', '&gt;')
            .replaceAll('"', '&quot;')
            .replaceAll("'", '&#39;');
    }

    function initSearchForm(form) {
        const input = form.querySelector('[data-global-search-input]');
        const list = form.querySelector('[data-global-search-suggestions]');
        const suggestUrl = form.dataset.suggestUrl;

        if (!input || !list || !suggestUrl) {
            return;
        }

        let timer = null;
        let activeIndex = -1;
        let requestId = 0;
        let items = [];

        const hide = () => {
            list.hidden = true;
            list.innerHTML = '';
            items = [];
            activeIndex = -1;
            input.setAttribute('aria-expanded', 'false');
        };

        const setActive = (index) => {
            const options = list.querySelectorAll('[data-suggestion-index]');
            options.forEach((option) => option.classList.remove('is-active'));
            activeIndex = index;
            if (activeIndex >= 0 && options[activeIndex]) {
                options[activeIndex].classList.add('is-active');
                options[activeIndex].scrollIntoView({ block: 'nearest' });
            }
        };

        const render = (suggestions, query) => {
            items = suggestions;
            if (!suggestions.length) {
                list.innerHTML = `<li class="global-search-suggestions__empty">No matching records for “${escapeHtml(query)}”</li>`;
                list.hidden = false;
                input.setAttribute('aria-expanded', 'true');
                activeIndex = -1;
                return;
            }

            list.innerHTML = suggestions.map((item, index) => `
                <li role="option">
                    <a
                        href="${escapeHtml(item.url)}"
                        class="global-search-suggestions__item"
                        data-suggestion-index="${index}"
                    >
                        <span class="global-search-suggestions__meta">${escapeHtml(item.label)}</span>
                        <strong>${escapeHtml(item.title)}</strong>
                        ${item.subtitle ? `<span class="global-search-suggestions__sub">${escapeHtml(item.subtitle)}</span>` : ''}
                    </a>
                </li>
            `).join('');

            list.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            activeIndex = -1;
        };

        const fetchSuggestions = async (query) => {
            const currentId = ++requestId;
            try {
                const url = new URL(suggestUrl, window.location.origin);
                url.searchParams.set('q', query);
                const response = await fetch(url.toString(), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    if (currentId === requestId) {
                        hide();
                    }
                    return;
                }

                const data = await response.json();
                if (currentId !== requestId) {
                    return;
                }

                if (input.value.trim() !== query) {
                    return;
                }

                render(Array.isArray(data.suggestions) ? data.suggestions : [], query);
            } catch (_) {
                if (currentId === requestId) {
                    hide();
                }
            }
        };

        input.addEventListener('input', () => {
            const query = input.value.trim();
            window.clearTimeout(timer);

            if (query.length < MIN_CHARS) {
                hide();
                return;
            }

            timer = window.setTimeout(() => fetchSuggestions(query), DEBOUNCE_MS);
        });

        input.addEventListener('keydown', (event) => {
            if (list.hidden || !items.length) {
                return;
            }

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                setActive(Math.min(activeIndex + 1, items.length - 1));
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                setActive(Math.max(activeIndex - 1, 0));
            } else if (event.key === 'Enter' && activeIndex >= 0 && items[activeIndex]?.url) {
                event.preventDefault();
                window.location.href = items[activeIndex].url;
            } else if (event.key === 'Escape') {
                hide();
            }
        });

        input.addEventListener('blur', () => {
            window.setTimeout(hide, 150);
        });

        form.addEventListener('submit', () => {
            hide();
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-global-search]').forEach(initSearchForm);
    });
})();
