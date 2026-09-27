import Echo   from 'laravel-echo';
import Pusher from 'pusher-js';
import axios  from 'axios';

// Pusher must be on window for Laravel Echo to pick it up
window.Pusher = Pusher;

const echo = new Echo({
    broadcaster: 'reverb',
    key:         import.meta.env.VITE_REVERB_APP_KEY,
    wsHost:      import.meta.env.VITE_REVERB_HOST,
    wsPort:      Number(import.meta.env.VITE_REVERB_PORT)  ?? 80,
    wssPort:     Number(import.meta.env.VITE_REVERB_PORT)  ?? 443,
    forceTLS:    (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],

    authorizer: (channel, options) => {
        return {
            authorize: (socketId, callback) => {
                const apiBase = (import.meta.env.VITE_API_URL || '/api').replace(/\/$/, '');
                axios.post(apiBase.replace(/\/api$/, '') + '/broadcasting/auth', {
                    socket_id: socketId,
                    channel_name: channel.name
                }, {
                    headers: {
                        Authorization: `Bearer ${localStorage.getItem('agapay_token') ?? ''}`,
                        Accept: 'application/json'
                    }
                })
                .then(response => {
                    callback(null, response.data);
                })
                .catch(error => {
                    callback(error);
                });
            }
        };
    }
});

export default echo;
