'use strict';

(() => {
    if (window.evaluaEduSelectMenuLoaded) return;
    window.evaluaEduSelectMenuLoaded = true;

    const roleIcons = {
        estudiante: 'bi-mortarboard-fill',
        docente: 'bi-person-video3',
        administrador: 'bi-shield-lock-fill',
    };
    let instanceNumber = 0;

    function iconFor(option) {
        return roleIcons[option.value.trim().toLowerCase()] || 'bi-circle';
    }

    function enhanceSelect(select) {
        if (select.dataset.evaluaSelectMenu === 'true' || select.multiple || select.size > 1) return;

        const wrapper = document.createElement('div');
        wrapper.className = 'edu-select-wrapper';
        if (select.classList.contains('w-auto') || select.closest('.role-form')) {
            wrapper.classList.add('edu-select-wrapper--auto');
        }

        const number = ++instanceNumber;
        const menu = document.createElement('ul');
        menu.id = `edu-select-menu-${number}`;
        menu.className = 'edu-select-menu';
        menu.setAttribute('role', 'listbox');
        menu.hidden = true;

        const labels = Array.from(document.querySelectorAll('label[for]'))
            .filter(label => label.htmlFor === select.id);
        if (labels.length) {
            menu.setAttribute('aria-label', labels.map(label => label.textContent.trim()).join(' '));
        } else if (select.hasAttribute('aria-label')) {
            menu.setAttribute('aria-label', select.getAttribute('aria-label'));
        }

        select.parentNode.insertBefore(wrapper, select);
        wrapper.append(select, menu);
        select.dataset.evaluaSelectMenu = 'true';
        select.setAttribute('aria-haspopup', 'listbox');
        select.setAttribute('aria-expanded', 'false');
        select.setAttribute('aria-controls', menu.id);

        let activeIndex = -1;
        let closeTimer;
        let searchBuffer = '';
        let searchTimer;

        function optionIndices() {
            return Array.from(select.options)
                .map((option, index) => ({option, index}))
                .filter(({option}) => !option.hidden)
                .map(({index}) => index);
        }

        function enabledIndices() {
            return optionIndices().filter(index => !select.options[index].disabled);
        }

        function syncSelection() {
            menu.querySelectorAll('.edu-select-option').forEach(item => {
                const index = Number(item.dataset.optionIndex);
                const option = select.options[index];
                item.setAttribute('aria-selected', option && option.selected ? 'true' : 'false');
            });
        }

        function renderOptions() {
            menu.replaceChildren();
            optionIndices().forEach(index => {
                const option = select.options[index];
                const item = document.createElement('li');
                item.id = `${menu.id}-option-${index}`;
                item.className = 'edu-select-option';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                item.dataset.optionIndex = String(index);
                if (option.disabled) {
                    item.setAttribute('aria-disabled', 'true');
                    item.classList.add('is-disabled');
                }

                const icon = document.createElement('i');
                icon.className = `bi ${iconFor(option)} edu-select-option-icon`;
                icon.setAttribute('aria-hidden', 'true');

                const text = document.createElement('span');
                text.className = 'edu-select-option-text';
                text.textContent = option.textContent.trim();

                const check = document.createElement('i');
                check.className = 'bi bi-check2 edu-select-check';
                check.setAttribute('aria-hidden', 'true');
                item.append(icon, text, check);
                menu.append(item);
            });
        }

        function setActive(index) {
            if (!enabledIndices().includes(index)) return;
            activeIndex = index;
            const item = menu.querySelector(`[data-option-index="${index}"]`);
            if (!item) return;
            select.setAttribute('aria-activedescendant', item.id);
            menu.querySelectorAll('.edu-select-option').forEach(option => {
                option.classList.toggle('is-active', option === item);
            });
            item.scrollIntoView({block: 'nearest'});
        }

        function openMenu() {
            if (select.disabled) return;
            window.clearTimeout(closeTimer);
            renderOptions();
            menu.hidden = false;
            wrapper.classList.add('is-open');
            select.setAttribute('aria-expanded', 'true');
            const enabled = enabledIndices();
            const selectedIndex = select.selectedIndex;
            setActive(enabled.includes(selectedIndex) ? selectedIndex : enabled[0]);
            window.requestAnimationFrame(() => menu.classList.add('is-open'));
        }

        function closeMenu() {
            wrapper.classList.remove('is-open');
            menu.classList.remove('is-open');
            select.setAttribute('aria-expanded', 'false');
            select.removeAttribute('aria-activedescendant');
            activeIndex = -1;
            menu.querySelectorAll('.edu-select-option').forEach(option => {
                option.classList.remove('is-active');
            });
            window.clearTimeout(closeTimer);
            closeTimer = window.setTimeout(() => {
                if (!wrapper.classList.contains('is-open')) menu.hidden = true;
            }, 180);
        }

        function choose(index) {
            const option = select.options[index];
            if (!option || option.disabled || option.hidden) return;
            select.selectedIndex = index;
            select.dispatchEvent(new Event('input', {bubbles: true}));
            select.dispatchEvent(new Event('change', {bubbles: true}));
            closeMenu();
            select.focus();
        }

        function moveActive(direction) {
            const enabled = enabledIndices();
            if (!enabled.length) return;
            let current = enabled.indexOf(activeIndex);
            if (current < 0) current = direction > 0 ? -1 : 0;
            setActive(enabled[(current + direction + enabled.length) % enabled.length]);
        }

        select.addEventListener('pointerdown', event => {
            if (select.disabled || (event.button !== undefined && event.button !== 0)) return;
            event.preventDefault();
            select.focus();
            if (select.getAttribute('aria-expanded') === 'true') closeMenu();
            else openMenu();
        });
        select.addEventListener('click', event => event.preventDefault());
        select.addEventListener('keydown', event => {
            const expanded = select.getAttribute('aria-expanded') === 'true';
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!expanded) {
                    openMenu();
                    const enabled = enabledIndices();
                    if (enabled.includes(select.selectedIndex)) {
                        moveActive(event.key === 'ArrowDown' ? 1 : -1);
                    } else if (event.key === 'ArrowUp' && enabled.length) {
                        setActive(enabled[enabled.length - 1]);
                    }
                } else {
                    moveActive(event.key === 'ArrowDown' ? 1 : -1);
                }
            } else if (event.key === 'Home' || event.key === 'End') {
                event.preventDefault();
                if (!expanded) openMenu();
                const enabled = enabledIndices();
                if (enabled.length) setActive(event.key === 'Home' ? enabled[0] : enabled[enabled.length - 1]);
            } else if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (!expanded) openMenu();
                else if (activeIndex >= 0) choose(activeIndex);
            } else if (event.key === 'Escape' && expanded) {
                event.preventDefault();
                closeMenu();
            } else if (event.key === 'Tab') {
                if (expanded) closeMenu();
            } else if (event.key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey) {
                searchBuffer += event.key.toLocaleLowerCase();
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(() => { searchBuffer = ''; }, 700);
                const enabled = enabledIndices();
                const start = Math.max(enabled.indexOf(activeIndex), -1);
                if (enabled.length) {
                    for (let offset = 1; offset <= enabled.length; offset++) {
                        const index = enabled[(start + offset) % enabled.length];
                        if (select.options[index].textContent.trim().toLocaleLowerCase().startsWith(searchBuffer)) {
                            if (!expanded) openMenu();
                            setActive(index);
                            break;
                        }
                    }
                }
            }
        });

        menu.addEventListener('pointerdown', event => event.preventDefault());
        menu.addEventListener('pointermove', event => {
            const item = event.target.closest('.edu-select-option');
            if (item && !item.hasAttribute('aria-disabled')) {
                setActive(Number(item.dataset.optionIndex));
            }
        });
        menu.addEventListener('click', event => {
            const item = event.target.closest('.edu-select-option');
            if (item && !item.hasAttribute('aria-disabled')) {
                choose(Number(item.dataset.optionIndex));
            }
        });

        document.addEventListener('pointerdown', event => {
            if (!wrapper.contains(event.target) && select.getAttribute('aria-expanded') === 'true') {
                closeMenu();
            }
        });

        select.addEventListener('blur', () => {
            if (select.getAttribute('aria-expanded') === 'true') closeMenu();
        });
        select.addEventListener('change', () => {
            syncSelection();
            if (select.getAttribute('aria-expanded') === 'true') closeMenu();
        });

        const form = select.form;
        if (form) {
            form.addEventListener('reset', () => {
                window.setTimeout(syncSelection, 0);
            });
        }

        const observer = new MutationObserver(() => {
            const wasOpen = select.getAttribute('aria-expanded') === 'true';
            renderOptions();
            if (wasOpen) {
                const enabled = enabledIndices();
                setActive(enabled.includes(activeIndex) ? activeIndex : enabled[0]);
            }
        });
        observer.observe(select, {
            attributes: true,
            childList: true,
            subtree: true,
            attributeFilter: ['disabled', 'hidden', 'value'],
        });
    }

    document.querySelectorAll('select.form-select').forEach(enhanceSelect);
})();
