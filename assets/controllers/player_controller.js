import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['audio', 'button', 'status', 'title', 'host', 'volume', 'mute', 'badge'];
    static values = {
        nowPlayingUrl: String,
        facebookUrl: { type: String, default: '' },
        streamUrl: { type: String, default: '' },
        autoplayOnEnter: { type: Boolean, default: false },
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

        const userPaused = this.element.dataset.userPaused === '1';
        const userStarted = this.element.dataset.userStarted === '1';
        const autoplay = !userPaused && this.shouldAutoplayOnEnter();
        this.wantPlaying = autoplay;

        if (audio && userPaused) {
            this.hardStop(audio);
            this.wantPlaying = false;
        } else if (audio && !autoplay && !userStarted) {
            this.hardStop(audio);
            this.wantPlaying = false;
        }

        const alreadyAudible = Boolean(!userPaused && (autoplay || userStarted) && audio && !audio.paused && !audio.ended && (audio.getAttribute('src') || audio.currentSrc) && !audio.muted);
        this.playing = alreadyAudible;
        this.loading = Boolean(this.playing && audio.readyState < 3);
        this.muted = this.hasVolumeTarget && Number(this.volumeTarget.value) === 0;
        this.wantPlaying = this.playing || this.loading || (autoplay && !alreadyAudible);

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

        if (autoplay && audio && !alreadyAudible) {
            this.play(true);
        }
    }

    shouldAutoplayOnEnter() {
        if (this.autoplayOnEnterValue) {
            return true;
        }

        return /firefox\//i.test(navigator.userAgent || '');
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

    play(automatic = false) {
        if (automatic === true && this.element.dataset.userPaused === '1') {
            return;
        }
        if (automatic !== true) {
            this.element.dataset.userStarted = '1';
            this.clearUserPaused();
        }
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
        audio.muted = false;
        this.loading = true;
        this.playing = false;
        this.syncUi();
        this.setStatus('Loading');
        this.applyVolume();

        this.startPlayback(audio, token, automatic === true);
    }

    startPlayback(audio, token, automatic) {
        audio.play().then(() => {
            if (token !== this.playToken) {
                return;
            }
            if (!this.wantPlaying || this.element.dataset.userPaused === '1') {
                this.hardStop(audio);
                return;
            }
            if (!audio.paused && !audio.muted) {
                this.started();
            }
        }).catch((error) => {
            if (token !== this.playToken || !this.wantPlaying) {
                return;
            }
            if (error && error.name === 'AbortError') {
                return;
            }
            if (!audio.paused && !audio.muted && (audio.getAttribute('src') || audio.currentSrc)) {
                return;
            }
            if (automatic && error && error.name === 'NotAllowedError') {
                this.loading = false;
                this.playing = false;
                this.wantPlaying = false;
                this.syncUi();
                this.setStatus(this.idleStatus || 'Tap play to listen');
                return;
            }
            this.failPlaybackStart();
        });
    }

    failPlaybackStart() {
        this.loading = false;
        this.playing = false;
        this.wantPlaying = false;
        this.syncUi();
        this.flashStatus('Could not start the stream');
    }

    started() {
        if (!this.hasAudioTarget) {
            return;
        }
        const audio = this.audioTarget;
        if (this.element.dataset.userPaused === '1' || !this.wantPlaying) {
            this.hardStop(audio);
            this.loading = false;
            this.playing = false;
            this.wantPlaying = false;
            this.syncUi();
            this.setStatus(this.idleStatus || 'Tap play to listen');
            return;
        }
        if (audio.paused || audio.muted) {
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
        if (this.stopping) {
            return;
        }
        this.stopping = true;
        audio.autoplay = false;
        audio.removeAttribute('autoplay');
        audio.muted = true;
        try {
            audio.pause();
        } catch {
            // Ignore pause errors from detached media elements.
        }
        this.rememberStreamUrl(audio);
        // Drop the live mount so buffered ice/cast audio cannot keep playing.
        audio.removeAttribute('src');
        audio.src = '';
        try {
            audio.load();
        } catch {
            // Ignore load errors after the source is cleared.
        }
        this.stopping = false;
    }

    ensureStreamSource(audio) {
        if (audio.getAttribute('src')) {
            return;
        }
        const url = this.streamUrlValue || this.element.dataset.streamUrl || '';
        if (!url) {
            return;
        }
        audio.src = url;
    }

    rememberStreamUrl(audio) {
        const current = audio.getAttribute('src') || audio.currentSrc || '';
        if (current) {
            this.element.dataset.streamUrl = current;
        }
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
