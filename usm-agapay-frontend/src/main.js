/**
 * resources/js/app.js
 * SPA entry point — bootstraps Vue 3 + Pinia + Vue Router
 */

import './styles/app.css';

import { createApp } from 'vue';
import { createPinia } from 'pinia';

import App    from './App.vue';
import router from './router';

// Laravel Echo / Pusher (Reverb WebSocket) — must be imported after window is available
import './services/echo';

import PrimeVue from 'primevue/config';
import Aura from '@primevue/themes/aura';

import { canDirective } from './directives/can';

const app = createApp(App);

app.use(createPinia());
app.use(router);
app.use(PrimeVue, {
    theme: {
        preset: Aura,
        options: {
            darkModeSelector: '.dark',
        }
    }
});

// Register permission directive
app.directive('can', canDirective);

app.mount('#app');
