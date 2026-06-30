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

const app = createApp(App);

app.use(createPinia());
app.use(router);

app.mount('#app');
