import Echo from 'laravel-echo';
window.Pusher = require('pusher-js');

window.Echo = new Echo({
    broadcaster: 'reverb', // NOT pusher
    key: process.env.MIX_PUSHER_APP_KEY,
    host: window.location.hostname + ':6001', // your Reverb server host:port
    wsHost: window.location.hostname,
    wsPort: 6001,
    forceTLS: false,
    encrypted: false,
    disableStats: true,
});