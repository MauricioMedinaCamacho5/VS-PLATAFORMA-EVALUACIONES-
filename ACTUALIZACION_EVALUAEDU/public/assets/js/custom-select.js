'use strict';

(() => {
    const roleIcons = {
        estudiante: 'bi-mortarboard-fill',
        docente: 'bi-person-video3',
        administrador: 'bi-shield-lock-fill',
    };

    let instanceNumber = 0;

    function iconFor(option) {
        return roleIcons[option?.value.trim().toLowerCase()] || 'bi-circle';
    }

    function enhanceSelect(select) {
        if (select.dataset.customSelect || select.multiple || select.size > 1) return;

        const wrapper = document.createElement('div');
        wrapper.className = 'custom-select';
        if (select.classList.contains('w-auto') || select.closest('.role-form')) {
            wrapper.classList.add('custom-select--auto');
        }
        if (select.classList.contains('form-select-sm')) {
            wrapper.classList.add('custom-select--small');
        }

        const number = ++instanceNumber;
        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.id = `custom-select-trigger-${number}`;
        trigger.className = 'custom-select__trigger';
        trigger.setAttribute('role', 'combobox');
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.setAttribute('aria-controls', `custom-select-list-${number}`);

        const leadingIcon = document.createElement('i');
        leadingIcon.className = 'bi bi-list-ul custom-select__leading-icon';
        leadingIcon.setAttribute('aria-hidden', 'true');

        const value = document.createElement('span');
        value.className = 'custom-select__value';

        const arrow = document.createElement('i');
        arrow.className = 'bi bi-chevron-down custom-select__arrow';
        arrow.setAttribute('aria-hidden', 'true');
        trigger.append(leadingIcon, value, arrow);

        const list = document.createElement('ul');
        list.id = `custom-select-list-${number}`;
        list.className = 'custom-select__menu';
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-labelledby', trigger.id);
        list.hidden = true;

        select.parentNode.insertBefore(wrapper, select);
        wrapper.append(trigger, list, select);
        select.classList.add('custom-select-native');
        select.dataset.customSelect = 'true';
        select.tabIndex = -1;
        select.setAttribute('aria-hidden', 'true');

        const labels = Array.from(document.querySelectorAll('label[for]'))
            .filter(label => label.htmlFor === select.id);
        labels.forEach(label => {
            label.htmlFor = trigger.id;
        });
        if (select.hasAttribute('aria-label')) {
            trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
        }
        if (select.hasAttribute('aria-describedby')) {
            trigger.setAttribute('aria-describedby', select.getAttribute('aria-describedby'));
        }
        if (select.required) trigger.setAttribute('aria-required', 'true');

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

        function renderOptions() {
            list.replaceChildren();
            optionIndices().forEach(index => {
                const option = select.options[index];
                const item = document.createElement('li');
                item.id = `${list.id}-option-${index}`;
                item.className = 'custom-select__option';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', option.selected ? 'true' : 'false');
                item.dataset.optionIndex = String(index);
                if (option.disabled) {
                    item.setAttribute('aria-disabled', 'true');
                    item.classList.add('is-disabled');
                }

                const icon = document.createElement('i');
                icon.className = `bi ${iconFor(option)} custom-select__option-icon`;
                icon.setAttribute('aria-hidden', 'true');

                const text = document.createElement('span');
                text.className = 'custom-select__option-text';
                text.textContent = option.textContent.trim();

                const check = document.createElement('i');
                check.className = 'bi bi-check2 custom-select__check';
                check.setAttribute('aria-hidden', 'true');
                item.append(icon, text, check);
                list.append(item);
            });
        }

        function syncControl() {
            trigger.disabled = select.disabled;
            const selected = select.options[select.selectedIndex];
            value.textContent = selected ? selected.textContent.trim() : '';
            leadingIcon.className = `bi ${selected ? iconFor(selected) : 'bi-list-ul'} custom-select__leading-icon`;
            trigger.classList.toggle('is-placeholder', !selected || selected.value === '');

            const invalid = select.getAttribute('aria-invalid') === 'true'
                || select.classList.contains('is-invalid');
            trigger.classList.toggle('is-invalid', invalid);
            if (invalid) trigger.setAttribute('aria-invalid', 'true');
            else trigger.removeAttribute('aria-invalid');
            if (select.required) trigger.setAttribute('aria-required', 'true');
            else trigger.removeAttribute('aria-required');

            list.querySelectorAll('.custom-select__option').forEach(item => {
                const index = Number(item.dataset.optionIndex);
                item.setAttribute('aria-selected', select.options[index].selected ? 'true' : 'false');
            });
        }

        function setActive(index) {
            if (!enabledIndices().includes(index)) return;
            activeIndex = index;
            const item = list.querySelector(`[data-option-index="${index}"]`);
            if (!item) return;
            trigger.setAttribute('aria-activedescendant', item.id);
            list.querySelectorAll('.custom-select__option').forEach(option => {
                option.classList.toggle('is-active', option === item);
            });
            item.scrollIntoView({block: 'nearest'});
        }

        function openMenu() {
            if (trigger.disabled) return;
            window.clearTimeout(closeTimer);
            renderOptions();
            syncControl();
            list.hidden = false;
            wrapper.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            const selectedIndex = select.selectedIndex;
            setActive(enabledIndices().includes(selectedIndex) ? selectedIndex : enabledIndices()[0]);
            window.requestAnimationFrame(() => list.classList.add('is-open'));
        }

        function closeMenu() {
            wrapper.classList.remove('is-open');
            list.classList.remove('is-open');
            trigger.setAttribute('aria-expanded', 'false');
            trigger.removeAttribute('aria-activedescendant');
            activeIndex = -1;
            list.querySelectorAll('.custom-select__option').forEach(option => {
                option.classList.remove('is-active');
            });
            window.clearTimeout(closeTimer);
            closeTimer = window.setTimeout(() => {
                if (!wrapper.classList.contains('is-open')) list.hidden = true;
            }, 180);
        }

        function choose(index) {
            const option = select.options[index];
            if (!option || option.disabled || option.hidden) return;
            select.selectedIndex = index;
            syncControl();
            select.dispatchEvent(new Event('input', {bubbles: true}));
            select.dispatchEvent(new Event('change', {bubbles: true}));
            closeMenu();
            trigger.focus();
        }

        function moveActive(direction) {
            const enabled = enabledIndices();
            if (!enabled.length) return;
            let current = enabled.indexOf(activeIndex);
            if (current < 0) current = direction > 0 ? -1 : 0;
            setActive(enabled[(current + direction + enabled.length) % enabled.length]);
        }

        trigger.addEventListener('click', () => {
            syncControl();
            if (trigger.getAttribute('aria-expanded') === 'true') closeMenu();
            else openMenu();
        });

        trigger.addEventListener('focus', syncControl);
        trigger.addEventListener('keydown', event => {
            const expanded = trigger.getAttribute('aria-expanded') === 'true';
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!expanded) {
                    openMenu();
                    if (enabledIndices().includes(select.selectedIndex)) {
                        moveActive(event.key === 'ArrowDown' ? 1 : -1);
                    } else if (event.key === 'ArrowUp') {
                        const enabled = enabledIndices();
                        if (enabled.length) setActive(enabled[enabled.length - 1]);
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
                for (let offset = 1; offset <= enabled.length; offset++) {
                    const index = enabled[(start + offset) % enabled.length];
                    if (select.options[index].textContent.trim().toLocaleLowerCase().startsWith(searchBuffer)) {
                        if (!expanded) openMenu();
                        setActive(index);
                        break;
                    }
                }
            }
        });

        list.addEventListener('pointermove', event => {
            const item = event.target.closest('.custom-select__option');
            if (item && !item.hasAttribute('aria-disabled')) {
                setActive(Number(item.dataset.optionIndex));
            }
        });
        list.addEventListener('click', event => {
            const item = event.target.closest('.custom-select__option');
            if (item && !item.hasAttribute('aria-disabled')) {
                choose(Number(item.dataset.optionIndex));
            }
        });

        document.addEventListener('pointerdown', event => {
            if (!wrapper.contains(event.target) && trigger.getAttribute('aria-expanded') === 'true') {
                closeMenu();
            }
        });

        select.addEventListener('change', syncControl);
        select.addEventListener('focus', () => trigger.focus());
        select.addEventListener('invalid', event => {
            event.preventDefault();
            trigger.setAttribute('aria-invalid', 'true');
            trigger.classList.add('is-invalid');
            trigger.focus();
        }, true);

        const form = select.form;
        if (form) {
            form.addEventListener('reset', () => {
                window.setTimeout(() => {
                    syncControl();
                    renderOptions();
                }, 0);
            });
        }

        const observer = new MutationObserver(() => {
            renderOptions();
            syncControl();
        });
        observer.observe(select, {
            attributes: true,
            childList: true,
            subtree: true,
            attributeFilter: ['class', 'disabled', 'hidden', 'required', 'aria-invalid', 'value'],
        });

        renderOptions();
        syncControl();
    }

    document.querySelectorAll('select.form-select').forEach(enhanceSelect);
})();
