import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['video', 'live', 'sound'];
    static values = {
        manual: { type: Boolean, default: false },
    };

    connect() {
        this.userMuted = true;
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

        this.onVideoVolume = (event) => this.pauseRadioIfVideoUnmuted(event.currentTarget);
        this.bindHomepageVideos();

        this.sync();
        this.loadPromo();
    }

    disconnect() {
        window.removeEventListener('embedvidio:live', this.onLive);
        this.observer?.disconnect();
        if (this.radio && this.onRadio) {
            this.radio.removeEventListener('play', this.onRadio);
            this.radio.removeEventListener('playing', this.onRadio);
            this.radio.removeEventListener('pause', this.onRadio);
            this.radio.removeEventListener('volumechange', this.onRadio);
        }
        this.unbindHomepageVideos();
        this.pauseVideo();
    }

    loadPromo() {
        if (!this.hasVideoTarget || this.manualValue || this.videoTarget.hidden) {
            return;
        }

        const video = this.videoTarget;
        video.muted = true;
        video.preload = 'auto';
        video.play().catch(() => {});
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
            this.videoTarget.preload = 'none';
            this.syncSoundButton();
            return;
        }

        this.videoTarget.preload = 'auto';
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
        const player = document.querySelector('#live-player');
        if (!player) {
            return;
        }

        const playerOn = player.classList.contains('is-playing')
            || player.classList.contains('is-loading')
            || Boolean(this.radio && !this.radio.paused);
        if (!playerOn) {
            return;
        }

        player.querySelector('.player-play')?.click();
    }

    bindHomepageVideos() {
        this.unbindHomepageVideos();
        this.homepageVideos = [
            ...document.querySelectorAll('.home-stage__video, #facebook-manual video, .facebook-live-native'),
        ];
        this.homepageVideos.forEach((video) => {
            video.addEventListener('volumechange', this.onVideoVolume);
        });
    }

    unbindHomepageVideos() {
        (this.homepageVideos || []).forEach((video) => {
            video.removeEventListener('volumechange', this.onVideoVolume);
        });
        this.homepageVideos = [];
    }

    pauseRadioIfVideoUnmuted(video) {
        if (!(video instanceof HTMLVideoElement) || video.hidden || video.muted || video.volume === 0) {
            return;
        }

        this.silenceRadio();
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
