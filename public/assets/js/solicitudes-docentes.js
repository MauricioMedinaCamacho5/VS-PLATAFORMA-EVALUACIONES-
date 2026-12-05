'use strict';

(() => {
    const form = document.getElementById('register') || document.getElementById('teacher-correction-form');
    const fields = document.getElementById('teacher-fields');
    const institution = document.getElementById('teacher-institution');
    if (!form || !fields || !institution) return;

    const country = document.getElementById('teacher-country');
    const region = document.getElementById('teacher-region');
    const city = document.getElementById('teacher-city');
    const source = document.getElementById('institution-source');
    const osmId = document.getElementById('institution-osm-id');
    const manualConfirmation = document.getElementById('confirm-manual-institution');
    const manualConfirmationWrap = document.getElementById('institution-manual-confirm');
    const suggestions = document.getElementById('institution-suggestions');
    const searchStatus = document.getElementById('institution-search-status');
    const cache = new Map();
    const educationTags = new Set([
        'amenity:school',
        'amenity:college',
        'amenity:university',
        'amenity:kindergarten',
        'amenity:language_school',
        'amenity:music_school',
        'amenity:driving_school',
        'amenity:training',
        'building:school',
        'building:college',
        'building:university',
        'building:kindergarten',
        'office:educational_institution',
    ]);
    let timer;
    let controller;
    let activeIndex = -1;
    let currentFeatures = [];

    function setStatus(message) {
        searchStatus.textContent = message;
    }

    function educationFeature(feature) {
        const properties = feature?.properties || {};
        return educationTags.has(`${properties.osm_key}:${properties.osm_value}`);
    }

    function locationLabel(properties) {
        return [
            properties.city || properties.locality || properties.district,
            properties.state || properties.county,
            properties.country,
        ].filter(value => typeof value === 'string' && value.trim()).join(', ');
    }

    function closeSuggestions() {
        suggestions.hidden = true;
        suggestions.replaceChildren();
        institution.setAttribute('aria-expanded', 'false');
        institution.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    }

    function setActive(index) {
        if (index < 0 || index >= currentFeatures.length) return;
        activeIndex = index;
        const option = suggestions.querySelector(`[data-result-index="${index}"]`);
        suggestions.querySelectorAll('[role="option"]').forEach(item => {
            item.setAttribute('aria-selected', item === option ? 'true' : 'false');
        });
        if (option) {
            institution.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({block: 'nearest'});
        }
    }

    function selectFeature(feature) {
        const properties = feature.properties || {};
        const name = typeof properties.name === 'string' ? properties.name.trim() : '';
        if (!name) return;
        institution.value = name;
        country.value = properties.country || '';
        region.value = properties.state || properties.county || '';
        city.value = properties.city || properties.locality || properties.district || '';
        source.value = 'photon';
        osmId.value = properties.osm_id && properties.osm_type
            ? `${properties.osm_type}:${properties.osm_id}`
            : '';
        manualConfirmation.checked = false;
        manualConfirmationWrap.hidden = true;
        closeSuggestions();
        setStatus('');
    }

    function renderFeatures(features) {
        currentFeatures = features;
        suggestions.replaceChildren();
        activeIndex = -1;
        features.forEach((feature, index) => {
            const properties = feature.properties || {};
            const name = typeof properties.name === 'string' ? properties.name.trim() : '';
            if (!name) return;
            const option = document.createElement('li');
            option.id = `institution-result-${index}`;
            option.dataset.resultIndex = String(index);
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            const optionContent = document.createElement('div');
            optionContent.className = 'institution-suggestion-option';
            const title = document.createElement('strong');
            title.textContent = name;
            const place = document.createElement('span');
            place.textContent = locationLabel(properties) || 'Ubicación no especificada';
            optionContent.append(title, place);
            option.append(optionContent);
            suggestions.append(option);
        });
        suggestions.hidden = suggestions.childElementCount === 0;
        institution.setAttribute('aria-expanded', String(!suggestions.hidden));
        if (suggestions.hidden) {
            setStatus('Sin resultados. Puedes ingresar la institución manualmente.');
        } else {
            setStatus('');
        }
    }

    async function search(query) {
        if (controller) controller.abort();
        controller = new AbortController();
        const cached = cache.get(query);
        if (cached) {
            renderFeatures(cached);
            return;
        }
        setStatus('Buscando instituciones educativas…');
        const params = new URLSearchParams({q: query, limit: '12'});
        const url = `https://photon.komoot.io/api/?${params.toString()}`;
        try {
            const response = await fetch(url, {
                method: 'GET',
                mode: 'cors',
                credentials: 'omit',
                referrerPolicy: 'no-referrer',
                headers: {Accept: 'application/geo+json, application/json'},
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('Photon no respondió correctamente.');
            const data = await response.json();
            const results = Array.isArray(data.features)
                ? data.features.filter(feature => educationFeature(feature) && feature.properties?.name)
                : [];
            cache.set(query, results);
            renderFeatures(results);
        } catch (error) {
            if (error.name === 'AbortError') return;
            closeSuggestions();
            setStatus('Buscador no disponible. Ingresa la institución manualmente.');
        }
    }

    institution.setAttribute('aria-autocomplete', 'list');
    institution.setAttribute('aria-controls', suggestions.id);
    institution.setAttribute('aria-expanded', 'false');
    institution.addEventListener('input', () => {
        source.value = 'manual';
        osmId.value = '';
        manualConfirmationWrap.hidden = false;
        manualConfirmation.checked = false;
        if (controller) controller.abort();
        window.clearTimeout(timer);
        const query = institution.value.trim();
        if (query.length < 3) {
            closeSuggestions();
            setStatus(query ? 'Escribe al menos 3 caracteres para buscar.' : '');
            return;
        }
        timer = window.setTimeout(() => search(query), 450);
    });

    institution.addEventListener('keydown', event => {
        if (suggestions.hidden) return;
        const options = suggestions.querySelectorAll('[role="option"]');
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            const direction = event.key === 'ArrowDown' ? 1 : -1;
            const next = activeIndex + direction;
            setActive((next + options.length) % options.length);
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            selectFeature(currentFeatures[activeIndex]);
        } else if (event.key === 'Escape') {
            event.preventDefault();
            closeSuggestions();
        }
    });

    suggestions.addEventListener('pointerdown', event => event.preventDefault());
    suggestions.addEventListener('pointermove', event => {
        const option = event.target.closest('[role="option"]');
        if (option) setActive(Number(option.dataset.resultIndex));
    });
    suggestions.addEventListener('click', event => {
        const option = event.target.closest('[role="option"]');
        if (option) selectFeature(currentFeatures[Number(option.dataset.resultIndex)]);
    });
    document.addEventListener('pointerdown', event => {
        if (!suggestions.contains(event.target) && event.target !== institution) closeSuggestions();
    });
    institution.addEventListener('blur', () => {
        window.setTimeout(() => {
            if (!suggestions.contains(document.activeElement)) closeSuggestions();
        }, 0);
    });

    window.evaluaEduActualizarFormularioDocente = isTeacher => {
        fields.hidden = !isTeacher;
        fields.disabled = !isTeacher;
    };
    window.evaluaEduActualizarFormularioDocente(form.id === 'teacher-correction-form');
})();
