import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

let echoInstance = null;

export function getEchoInstance() {
    if (echoInstance) {
        return echoInstance;
    }

    const ablyKeyFull = import.meta.env.VITE_ABLY_KEY;

    if (!ablyKeyFull) {
        console.warn('Ably Key (VITE_ABLY_KEY) belum dikonfigurasi di file .env.');
        return null;
    }

    // Ekstrak public key (bagian sebelum ':')
    const ablyPublicKey = ablyKeyFull.split(':')[0];

    try {
        echoInstance = new Echo({
            broadcaster: 'pusher',
            key: ablyPublicKey,
            wsHost: 'realtime-pusher.ably.io',
            wsPort: 443,
            wssPort: 443,
            forceTLS: true,
            disableStats: true,
            cluster: 'mt1',
            enabledTransports: ['ws', 'wss'],
        });
        window.Echo = echoInstance;
    } catch (e) {
        console.error('Gagal menginisialisasi Echo dengan Ably:', e);
    }

    return echoInstance;
}
