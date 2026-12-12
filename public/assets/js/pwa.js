'use strict';
(() => {
    let promptEvent = null;
    const installed = () => window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const update = () => document.querySelectorAll('[data-pwa-install]').forEach(button => { button.hidden = installed(); });
    window.addEventListener('beforeinstallprompt', event => { event.preventDefault(); promptEvent = event; update(); });
    window.addEventListener('appinstalled', () => { promptEvent = null; update(); });
    document.addEventListener('DOMContentLoaded', () => {
        update();
        document.querySelectorAll('[data-pwa-install]').forEach(button => button.addEventListener('click', async () => {
            const help = document.getElementById('pwa-install-help');
            if (promptEvent) {
                const event = promptEvent; promptEvent = null;
                try { await event.prompt(); await event.userChoice; update(); return; } catch (_) { /* manual instructions */ }
            }
            if (help) {
                const ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
                help.textContent = ios ? 'Abre EvaluaEdu en Safari, toca Compartir y luego Agregar a pantalla de inicio. Activa Abrir como app web si aparece.' : 'Abre el menú del navegador y elige Instalar aplicación o Agregar a pantalla de inicio. En Android recomendamos Chrome.';
                help.hidden = false;
            }
        }));
        if ('serviceWorker' in navigator && window.isSecureContext) navigator.serviceWorker.register('/sw.js', {scope:'/'}).catch(error => console.warn('EvaluaEdu PWA:', error.message));
    });
})();
