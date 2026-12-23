import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['video', 'live'];
    static values = {
        manual: { type: Boolean, default: false },
    };

    connect() {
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

        this.sync();
    }

    disconnect() {
        window.removeEventListener('embedvidio:live', this.onLive);
        this.observer?.disconnect();
        this.pauseVideo();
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
            return;
        }

        this.videoTarget.hidden = live;
        if (live) {
            this.pauseVideo();
            return;
        }

        this.videoTarget.muted = true;
        this.videoTarget.play().catch(() => {});
    }

    pauseVideo() {
        if (this.hasVideoTarget) {
            this.videoTarget.pause();
        }
    }
}
