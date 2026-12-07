import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['audio', 'button', 'status', 'title', 'host', 'volume', 'mute'];
    static values = {
        nowPlayingUrl: String,
        facebookUrl: { type: String, default: '' },
    };

    connect() {
        this.playing = false;
        this.muted = false;
        this.savedVolume = this.hasVolumeTarget ? Number(this.volumeTarget.value) : 72;
        this.idleStatus = this.hasStatusTarget ? this.statusTarget.textContent.trim() : '';
        this.syncUi();
        this.refreshNowPlaying();
        this.timer = setInterval(() => this.refreshNowPlaying(), 30000);
        if (this.hasVolumeTarget) {
            this.paintVolume(this.volumeTarget.value);
        }
    }

    disconnect() {
        clearInterval(this.timer);
        clearTimeout(this.boundaryTimer);
        if (this.statusTimer) {
            clearTimeout(this.statusTimer);
        }
    }

    toggle() {
        if (this.playing) {
            this.pause();
            return;
        }
        this.play();
    }

    play() {
        this.playing = true;
        this.syncUi();
        this.setStatus('Listening');
    }

    pause() {
        this.playing = false;
        this.syncUi();
        this.setStatus(this.idleStatus || 'Tap play to listen');
    }

    mute() {
        if (!this.hasVolumeTarget) {
            return;
        }
        if (this.muted || Number(this.volumeTarget.value) === 0) {
            this.muted = false;
            this.volumeTarget.value = String(this.savedVolume || 72);
        } else {
            this.savedVolume = Number(this.volumeTarget.value) || 72;
            this.muted = true;
            this.volumeTarget.value = '0';
        }
        this.paintVolume(this.volumeTarget.value);
        if (this.hasMuteTarget) {
            this.muteTarget.setAttribute('aria-pressed', this.muted ? 'true' : 'false');
            this.muteTarget.setAttribute('aria-label', this.muted ? 'Unmute' : 'Mute');
        }
    }

    ended() {
        this.playing = false;
        this.syncUi();
        this.flashStatus('Stream ended');
    }

    error() {
        this.playing = false;
        this.syncUi();
        this.flashStatus('Stream unavailable');
    }

    share() {
        const url = this.facebookUrlValue || window.location.href;
        const payload = { title: 'Power 91', text: 'Listen to Power 91 from Dumaguete.', url };

        if (navigator.share) {
            navigator.share(payload).catch(() => this.copyLink(url));
            return;
        }
        this.copyLink(url);
    }

    copyLink(url) {
        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(url)
                .then(() => this.flashStatus('Link copied'))
                .catch(() => this.flashStatus('Copy the address from your browser'));
            return;
        }
        this.flashStatus('Share this page from your browser menu');
    }

    volumeInput(event) {
        this.paintVolume(event.target.value);
    }

    paintVolume(value) {
        if (!this.hasVolumeTarget) {
            return;
        }
        const amount = Math.max(0, Math.min(100, Number(value)));
        this.muted = amount === 0;
        this.volumeTarget.style.background = `linear-gradient(90deg, #f5c400 ${amount}%, rgba(255, 255, 255, 0.28) ${amount}%) center / 100% 0.42rem no-repeat`;
        if (amount > 0) {
            this.savedVolume = amount;
        }
        if (this.hasMuteTarget) {
            this.muteTarget.setAttribute('aria-pressed', this.muted ? 'true' : 'false');
            this.muteTarget.setAttribute('aria-label', this.muted ? 'Unmute' : 'Mute');
        }
    }

    syncUi() {
        this.element.classList.toggle('is-playing', this.playing);
        if (this.hasButtonTarget) {
            this.buttonTarget.setAttribute('aria-pressed', this.playing ? 'true' : 'false');
            this.buttonTarget.setAttribute(
                'aria-label',
                this.playing ? 'Pause live stream' : 'Play live stream',
            );
        }
    }

    async refreshNowPlaying() {
        if (!this.nowPlayingUrlValue) {
            return;
        }

        try {
            const response = await fetch(this.nowPlayingUrlValue, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) {
                return;
            }

            const data = await response.json();
            this.applyNowPlaying(data);
            this.scheduleBoundary(data.endsAt);
        } catch {
            // Keep the server-rendered fallback if the poll fails.
        }
    }

    applyNowPlaying(data) {
        if (this.hasTitleTarget) {
            this.titleTarget.textContent = data.title;
        }
        if (this.hasHostTarget && data.window && data.host) {
            this.hostTarget.textContent = `${data.window} · ${data.host}`;
        }

        document.querySelectorAll('[data-on-air-title]').forEach((node) => {
            node.textContent = data.title;
        });
        document.querySelectorAll('[data-on-air-host]').forEach((node) => {
            node.textContent = data.host;
        });
        document.querySelectorAll('[data-on-air-meta]').forEach((node) => {
            const genre = data.genre ? ` · ${data.genre}` : '';
            node.textContent = `${data.window}${genre}`;
        });
    }

    scheduleBoundary(endsAt) {
        clearTimeout(this.boundaryTimer);
        const ends = Date.parse(endsAt || '');
        if (Number.isNaN(ends)) {
            return;
        }
        const delay = ends - Date.now() + 1000;
        if (delay < 1000 || delay > 24 * 60 * 60 * 1000) {
            return;
        }
        this.boundaryTimer = setTimeout(() => this.refreshNowPlaying(), delay);
    }

    flashStatus(text) {
        this.setStatus(text);
        if (this.statusTimer) {
            clearTimeout(this.statusTimer);
        }
        if (!this.playing) {
            this.statusTimer = setTimeout(() => {
                this.setStatus(this.idleStatus || 'Ready to listen');
            }, 2800);
        }
    }

    setStatus(text) {
        if (this.hasStatusTarget) {
            this.statusTarget.textContent = text;
        }
    }
}