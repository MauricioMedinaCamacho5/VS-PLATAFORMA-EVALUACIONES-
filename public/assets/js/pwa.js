'use strict';

if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/sw.js', {scope: '/'}).catch(error => console.warn('EvaluaEdu PWA:', error.message));
}