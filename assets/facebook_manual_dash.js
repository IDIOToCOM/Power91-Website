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

async function startManualDash() {
    const video = document.querySelector('#facebook-manual video[data-dash-video-id]');
    const videoId = video?.getAttribute('data-dash-video-id');
    if (!video || !videoId) {
        stopPlayer();
        return;
    }
    if (startedId === videoId && player) {
        return;
    }

    video.muted = true;
    video.playsInline = true;
    video.setAttribute('playsinline', '');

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
        player.initialize(video, `/facebook-live-stream/${videoId}/manifest`, true);
        refreshTimer = setInterval(() => {
            if (player && typeof player.refreshManifest === 'function') {
                player.refreshManifest();
            }
        }, 2000);
        video.play().catch(() => {});
    } catch (error) {
        stopPlayer();
    }
}

startManualDash();
document.addEventListener('turbo:load', startManualDash);
