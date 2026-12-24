import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['video', 'live', 'sound'];
    static values = {
        manual: { type: Boolean, default: false },
    };

    connect() {
        this.userMuted = true;
        this.promoAbort = new AbortController();
        this.onLive = (event) => {
            if (!event.detail || typeof event.detail.live !== 'boolean') {
                return;
            }
            this.apply(event.detail.live || this.manualValue);
        };
        window.addEventListener('embedvidio:live', this.onLive);

        const section = document.getElementById('facebook-live');
        if (section) {
            this.observer = new MutationObserver(() => this.sync());
            this.observer.observe(section, { attributes: true, attributeFilter: ['hidden'] });
        }

        this.radio = document.querySelector('#live-player audio');
        if (this.radio) {
            this.onRadio = () => this.syncVideoSound();
            this.radio.addEventListener('play', this.onRadio);
            this.radio.addEventListener('playing', this.onRadio);
            this.radio.addEventListener('pause', this.onRadio);
            this.radio.addEventListener('volumechange', this.onRadio);
        }

        this.sync();
        this.loadPromo();
    }

    disconnect() {
        window.removeEventListener('embedvidio:live', this.onLive);
        this.observer?.disconnect();
        this.promoAbort?.abort();
        if (this.radio && this.onRadio) {
            this.radio.removeEventListener('play', this.onRadio);
            this.radio.removeEventListener('playing', this.onRadio);
            this.radio.removeEventListener('pause', this.onRadio);
            this.radio.removeEventListener('volumechange', this.onRadio);
        }
        this.releasePromo();
        this.pauseVideo();
    }

    async loadPromo() {
        if (!this.hasVideoTarget || this.manualValue || this.videoTarget.hidden) {
            return;
        }

        const video = this.videoTarget;
        const source = video.querySelector('source');
        const url = video.dataset.promoSrc || source?.src || source?.getAttribute('src');
        if (!url) {
            return;
        }

        video.dataset.promoSrc = url;
        if (this.promoUrl && video.src === this.promoUrl) {
            return;
        }

        // Streamed playback keeps the PHP dev server busy, so the next page waits.
        // Download the clip fully, then play it from memory and free the server.
        video.pause();
        video.removeAttribute('src');
        source?.remove();
        video.load();

        try {
            const response = await fetch(url, {
                cache: 'force-cache',
                signal: this.promoAbort.signal,
            });
            if (!response.ok) {
                throw new Error('Promo download failed');
            }

            const blob = await response.blob();
            if (this.promoAbort.signal.aborted) {
                return;
            }

            this.promoUrl = URL.createObjectURL(blob);
            video.src = this.promoUrl;
            video.muted = true;
            if (!video.hidden) {
                video.play().catch(() => {});
            }
        } catch (error) {
            if (error?.name === 'AbortError') {
                return;
            }

            video.src = url;
            video.play().catch(() => {});
        }
    }

    releasePromo() {
        if (!this.hasVideoTarget) {
            return;
        }

        this.videoTarget.pause();
        this.videoTarget.removeAttribute('src');
        this.videoTarget.load();
        if (this.promoUrl) {
            URL.revokeObjectURL(this.promoUrl);
            this.promoUrl = null;
        }
    }

    toggleMute() {
        if (!this.hasVideoTarget || this.videoTarget.hidden) {
            return;
        }

        const nextMuted = !this.videoTarget.muted;
        this.userMuted = nextMuted;
        if (!nextMuted) {
            this.silenceRadio();
        }
        this.videoTarget.muted = nextMuted;
        this.videoTarget.volume = nextMuted ? 0 : 1;
        if (!nextMuted) {
            this.videoTarget.play().catch(() => {});
        }
        this.syncSoundButton();
    }

    sync() {
        if (this.manualValue) {
            this.apply(true);
            return;
        }

        const section = document.getElementById('facebook-live');
        this.apply(Boolean(section && !section.hidden));
    }

    apply(live) {
        this.element.classList.toggle('is-live', live);
        if (this.hasLiveTarget) {
            this.liveTarget.hidden = !live;
        }

        if (!this.hasVideoTarget) {
            this.syncSoundButton();
            return;
        }

        this.videoTarget.hidden = live;
        if (live) {
            this.pauseVideo();
            this.syncSoundButton();
            return;
        }

        this.syncVideoSound();
        this.videoTarget.play().catch(() => {});
    }

    syncVideoSound() {
        if (!this.hasVideoTarget || this.videoTarget.hidden) {
            this.syncSoundButton();
            return;
        }

        const muted = this.userMuted || this.radioIsAudible();
        this.videoTarget.muted = muted;
        this.videoTarget.volume = muted ? 0 : 1;
        this.syncSoundButton();
    }

    radioIsAudible() {
        return Boolean(this.radio && !this.radio.paused && !this.radio.muted && this.radio.volume > 0);
    }

    silenceRadio() {
        if (!this.radioIsAudible()) {
            return;
        }

        document.querySelector('#live-player .player-mute')?.click();
    }

    syncSoundButton() {
        if (!this.hasSoundTarget) {
            return;
        }

        const visible = this.hasVideoTarget && !this.videoTarget.hidden;
        this.soundTarget.hidden = !visible;
        const muted = !this.hasVideoTarget || this.videoTarget.muted;
        this.soundTarget.classList.toggle('is-muted', muted);
        this.soundTarget.setAttribute('aria-pressed', muted ? 'true' : 'false');
        this.soundTarget.setAttribute('aria-label', muted ? 'Unmute video' : 'Mute video');
    }

    pauseVideo() {
        if (!this.hasVideoTarget) {
            return;
        }

        this.videoTarget.pause();
        this.videoTarget.muted = true;
    }
}
