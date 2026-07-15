(() => {
    const SKIP = 'data-native-select';

    function enhanceSelect(select) {
        if (
            select.dataset.riamelSelect === '1' ||
            select.hasAttribute(SKIP) ||
            select.multiple ||
            select.getAttribute('size')
        ) {
            return;
        }

        select.dataset.riamelSelect = '1';
        select.classList.add('riamel-select__native');

        const wrap = document.createElement('div');
        wrap.className = 'riamel-select';
        if (select.classList.contains('toolbar-select')) {
            wrap.classList.add('riamel-select--toolbar');
        }
        if (select.disabled) {
            wrap.classList.add('is-disabled');
        }

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'riamel-select__trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        if (select.id) {
            trigger.id = `${select.id}-trigger`;
            trigger.setAttribute('aria-labelledby', `${select.id}-trigger`);
        }
        if (select.disabled) {
            trigger.disabled = true;
        }

        const label = document.createElement('span');
        label.className = 'riamel-select__label';

        const chevron = document.createElement('span');
        chevron.className = 'riamel-select__chevron';
        chevron.setAttribute('aria-hidden', 'true');
        chevron.innerHTML = '<svg viewBox="0 0 20 20" fill="none"><path d="M5 7.5 10 12.5 15 7.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';

        trigger.append(label, chevron);

        const menu = document.createElement('ul');
        menu.className = 'riamel-select__menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;

        wrap.append(trigger, menu);

        const syncLabel = () => {
            const selected = select.options[select.selectedIndex];
            label.textContent = selected ? selected.textContent.trim() : 'Select…';
        };

        const buildMenu = () => {
            menu.innerHTML = '';
            Array.from(select.options).forEach((option, index) => {
                if (option.hidden) {
                    return;
                }
                const item = document.createElement('li');
                item.className = 'riamel-select__option';
                item.setAttribute('role', 'option');
                item.dataset.index = String(index);
                item.textContent = option.textContent.trim();
                if (option.disabled) {
                    item.classList.add('is-disabled');
                    item.setAttribute('aria-disabled', 'true');
                }
                if (option.selected) {
                    item.classList.add('is-selected');
                    item.setAttribute('aria-selected', 'true');
                }
                menu.appendChild(item);
            });
        };

        const close = () => {
            wrap.classList.remove('is-open');
            menu.hidden = true;
            trigger.setAttribute('aria-expanded', 'false');
        };

        const open = () => {
            if (select.disabled) {
                return;
            }
            document.querySelectorAll('.riamel-select.is-open').forEach((other) => {
                if (other !== wrap) {
                    other.classList.remove('is-open');
                    const otherMenu = other.querySelector('.riamel-select__menu');
                    const otherTrigger = other.querySelector('.riamel-select__trigger');
                    if (otherMenu) otherMenu.hidden = true;
                    if (otherTrigger) otherTrigger.setAttribute('aria-expanded', 'false');
                }
            });
            buildMenu();
            wrap.classList.add('is-open');
            menu.hidden = false;
            trigger.setAttribute('aria-expanded', 'true');
            const selected = menu.querySelector('.is-selected');
            if (selected) {
                selected.scrollIntoView({ block: 'nearest' });
            }
        };

        const choose = (index) => {
            const option = select.options[index];
            if (!option || option.disabled) {
                return;
            }
            select.selectedIndex = index;
            syncLabel();
            select.dispatchEvent(new Event('change', { bubbles: true }));
            close();
            trigger.focus();
        };

        trigger.addEventListener('click', (event) => {
            event.preventDefault();
            if (wrap.classList.contains('is-open')) {
                close();
            } else {
                open();
            }
        });

        menu.addEventListener('click', (event) => {
            const option = event.target.closest('.riamel-select__option');
            if (!option || option.classList.contains('is-disabled')) {
                return;
            }
            choose(Number(option.dataset.index));
        });

        trigger.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (!wrap.classList.contains('is-open')) {
                    open();
                }
            } else if (event.key === 'Escape') {
                close();
            }
        });

        menu.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                close();
                trigger.focus();
            }
        });

        select.addEventListener('change', syncLabel);

        document.addEventListener('click', (event) => {
            if (!wrap.contains(event.target)) {
                close();
            }
        });

        syncLabel();
    }

    function enhanceAll(root = document) {
        root.querySelectorAll('select').forEach(enhanceSelect);
    }

    document.addEventListener('DOMContentLoaded', () => enhanceAll());

    window.RiamelSelect = { enhanceAll, enhanceSelect };
})();
