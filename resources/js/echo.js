import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

// បើ .env កំណត់ localhost → ប្រើ host ពី address bar (ឧ. 172.18.x.x) ដើម្បីឱ្យកុំព្យូទ័រផ្សេងក្នុង Wi-Fi/LAN
// ភ្ជាប់ Real-time បានដែរ (មិនមែនតែកុំព្យូទ័រដែលរត់ server ទេ)
const envHost = import.meta.env.VITE_REVERB_HOST;
const wsHost = !envHost || ['localhost', '127.0.0.1'].includes(envHost) ? window.location.hostname : envHost;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});
