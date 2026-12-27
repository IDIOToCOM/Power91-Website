const ios = /iP(hone|ad|od)/.test(navigator.userAgent)
    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

let player = null;
let startedId = null;
let refreshTimer = null;

function loadDash() {
    if (window.dashjs) {
        return Promise.resolve();
    }

    return new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://cdn.dashjs.org/v4.7.4/dash.all.min.js';
        script.onload = () => resolve();
        script.onerror = () => reject(new Error('Live player failed to load'));
        document.head.appendChild(script);
    });
}

function stopPlayer() {
    if (refreshTimer) {
        clearInterval(refreshTimer);
        refreshTimer = null;
    }
    if (player) {
        player.reset();
        player = null;
    }
    startedId = null;
}

function showEmbedFallback(section, video, embed) {
    stopPlayer();
    section.classList.remove('is-native-live');
    video.hidden = true;
    if (embed) {
        embed.hidden = false;
    }
    const phonePlay = section.querySelector('[data-live-phone-play]');
    if (phonePlay) {
        phonePlay.hidden = false;
    }
}

async function startPhoneLive(videoId) {
    const section = document.getElementById('facebook-live');
    const video = section?.querySelector('video.facebook-live-native');
    const embed = section?.querySelector('.embedvidio-player');
    if (!ios || !section || !video || !videoId) {
        return;
    }
    if (startedId === videoId && player) {
        return;
    }

    section.classList.add('is-native-live');
    if (embed) {
        embed.hidden = true;
    }
    video.hidden = false;
    video.muted = true;
    video.playsInline = true;
    video.setAttribute('playsinline', '');
    video.setAttribute('webkit-playsinline', '');
    video.disableRemotePlayback = true;
    const phonePlay = section.querySelector('[data-live-phone-play]');
    if (phonePlay) {
        phonePlay.hidden = true;
    }

    try {
        await loadDash();
        stopPlayer();
        startedId = videoId;
        player = window.dashjs.MediaPlayer().create();
        player.updateSettings({
            streaming: {
                text: {
                    defaultEnabled: false,
                },
                timeShiftBuffer: {
                    calcFromSegmentTimeline: true,
                },
            },
        });
        player.on(window.dashjs.MediaPlayer.events.ERROR, (event) => {
            const kind = event?.error;
            if (kind === 'capability' || kind === 'mediasource') {
                showEmbedFallback(section, video, embed);
            }
        });
        player.initialize(video, `/facebook-live-stream/${videoId}/manifest`, true);
        refreshTimer = setInterval(() => {
            if (player && typeof player.refreshManifest === 'function') {
                player.refreshManifest();
            }
        }, 2000);
        video.play().catch(() => {});
    } catch (error) {
        showEmbedFallback(section, video, embed);
    }
}

window.addEventListener('embedvidio:live', (event) => {
    if (!event.detail || event.detail.live !== true) {
        stopPlayer();
        return;
    }

    const videoId = event.detail.videoId || window.__embedvidio?.live?.[event.detail.widgetId]?.videoId;
    startPhoneLive(videoId);
});

const current = window.__embedvidio?.live;
if (current) {
    const state = Object.values(current).find((item) => item && item.live && item.videoId);
    if (state) {
        startPhoneLive(state.videoId);
    }
}
