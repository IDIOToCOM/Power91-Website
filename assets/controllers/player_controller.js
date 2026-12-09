import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['audio', 'button', 'status', 'title', 'host', 'volume', 'mute', 'badge'];
    static values = {
        nowPlayingUrl: String,
        facebookUrl: { type: String, default: '' },
        streamUrl: { type: String, default: '' },
    };

    connect() {
        if (this.element.dataset.idleStatus == null) {
            this.element.dataset.idleStatus = this.hasStatusTarget ? this.statusTarget.textContent.trim() : '';
        }
        this.idleStatus = this.element.dataset.idleStatus || '';
        this.savedVolume = Number(this.element.dataset.savedVolume || (this.hasVolumeTarget ? this.volumeTarget.value : 72)) || 72;
        this.playToken = 0;
        this.wantPlaying = false;

        const audio = this.hasAudioTarget ? this.audioTarget : null;
        if (audio && this.streamUrlValue) {
            this.element.dataset.streamUrl = this.streamUrlValue;
        }

        const userPaused = this.isUserPaused();
        this.playing = Boolean(!userPaused && audio && !audio.paused && !audio.ended && audio.getAttribute('src'));
        this.loading = Boolean(this.playing && audio.readyState < 3);
        this.muted = this.hasVolumeTarget && Number(this.volumeTarget.value) === 0;
        this.wantPlaying = this.playing || this.loading;

        // Live streams can keep sounding after a soft pause; enforce silence when the UI is paused.
        if (userPaused && audio) {
            this.hardStop(audio);
            this.playing = false;
            this.loading = false;
            this.wantPlaying = false;
        }

        this.syncUi();
        if (this.loading) {
            this.setStatus('Loading');
        } else if (this.playing) {
            this.setStatus('Streaming');
        } else if (userPaused) {
            this.setStatus(this.idleStatus || 'Tap play to listen');
        }
        this.refreshNowPlaying();
        this.timer = setInterval(() => this.refreshNowPlaying(), 30000);
        if (this.hasVolumeTarget) {
            this.paintVolume(this.volumeTarget.value);
        }
        this.applyVolume();
    }

    disconnect() {
        clearInterval(this.timer);
        clearTimeout(this.boundaryTimer);
        if (this.statusTimer) {
            clearTimeout(this.statusTimer);
        }
    }

    toggle() {
        if (this.playing || this.loading || this.wantPlaying) {
            this.pause();
            return;
        }
        this.play();
    }

    play() {
        this.clearUserPaused();
        this.wantPlaying = true;
        const token = ++this.playToken;

        if (!this.hasAudioTarget) {
            this.loading = false;
            this.playing = true;
            this.syncUi();
            this.setStatus('Listening');
            return;
        }

        const audio = this.audioTarget;
        this.ensureStreamSource(audio);
        this.loading = true;
        this.playing = false;
        this.syncUi();
        this.setStatus('Loading');
        this.applyVolume();

        audio.play().then(() => {
            if (token !== this.playToken || !this.wantPlaying) {
                this.hardStop(audio);
            }
        }).catch((error) => {
            if (token !== this.playToken || !this.wantPlaying) {
                return;
            }
            if (error && error.name === 'AbortError') {
                return;
            }
            this.loading = false;
            this.playing = false;
            this.wantPlaying = false;
            this.syncUi();
            this.flashStatus('Could not start the stream');
        });
    }

    started() {
        if (!this.wantPlaying || !this.hasAudioTarget || this.audioTarget.paused) {
            return;
        }
        this.loading = false;
        this.playing = true;
        this.syncUi();
        this.setStatus('Streaming');
    }

    pause() {
        this.wantPlaying = false;
        this.playToken += 1;
        this.markUserPaused();

        if (this.hasAudioTarget) {
            this.hardStop(this.audioTarget);
        }

        this.loading = false;
        this.playing = false;
        this.syncUi();
        this.setStatus(this.idleStatus || 'Tap play to listen');
    }

    hardStop(audio) {
        try {
            audio.pause();
        } catch {
            // Ignore pause errors from detached media elements.
        }
        this.rememberStreamUrl(audio);
        // Drop the live mount so buffered ice/cast audio cannot keep playing.
        audio.removeAttribute('src');
        audio.load();
    }

    ensureStreamSource(audio) {
        const url = this.streamUrlValue || this.element.dataset.streamUrl || '';
        if (!url) {
            return;
        }
        if (audio.getAttribute('src') !== url) {
            audio.setAttribute('src', url);
            audio.load();
        }
    }

    rememberStreamUrl(audio) {
        const current = audio.getAttribute('src') || audio.currentSrc || '';
        if (current) {
            this.element.dataset.streamUrl = current;
        }
    }

    isUserPaused() {
        return this.element.dataset.userPaused === '1';
    }

    markUserPaused() {
        this.element.dataset.userPaused = '1';
    }

    clearUserPaused() {
        delete this.element.dataset.userPaused;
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
            this.element.dataset.savedVolume = String(this.savedVolume);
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
        this.wantPlaying = false;
        this.loading = false;
        this.playing = false;
        this.syncUi();
        this.flashStatus('Stream ended');
    }

    error() {
        if (!this.wantPlaying) {
            return;
        }
        this.wantPlaying = false;
        this.loading = false;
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
            this.element.dataset.savedVolume = String(amount);
        }
        if (this.hasMuteTarget) {
            this.muteTarget.setAttribute('aria-pressed', this.muted ? 'true' : 'false');
            this.muteTarget.setAttribute('aria-label', this.muted ? 'Unmute' : 'Mute');
        }
        this.applyVolume();
    }

    applyVolume() {
        if (!this.hasAudioTarget || !this.hasVolumeTarget) {
            return;
        }
        const amount = Math.max(0, Math.min(100, Number(this.volumeTarget.value)));
        this.audioTarget.volume = amount / 100;
    }

    syncUi() {
        this.element.classList.toggle('is-loading', this.loading);
        this.element.classList.toggle('is-playing', this.playing && !this.loading);
        if (this.hasBadgeTarget) {
            this.badgeTarget.textContent = this.loading ? 'Loading' : 'Now playing';
        }
        if (this.hasButtonTarget) {
            this.buttonTarget.setAttribute('aria-busy', this.loading ? 'true' : 'false');
            this.buttonTarget.setAttribute('aria-pressed', this.playing || this.loading ? 'true' : 'false');
            this.buttonTarget.setAttribute(
                'aria-label',
                this.loading ? 'Loading live stream' : (this.playing ? 'Pause live stream' : 'Play live stream'),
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
