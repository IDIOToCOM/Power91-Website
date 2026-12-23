import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['menu', 'toggle', 'more', 'moreButton'];

    connect() {
        this.onDocumentClick = (event) => {
            if (!this.hasMoreTarget || this.moreTarget.contains(event.target)) {
                return;
            }
            this.closeMore();
        };
        this.onKeydown = (event) => {
            if (event.key === 'Escape') {
                this.close();
            }
        };
        document.addEventListener('click', this.onDocumentClick);
        document.addEventListener('keydown', this.onKeydown);
    }

    disconnect() {
        document.removeEventListener('click', this.onDocumentClick);
        document.removeEventListener('keydown', this.onKeydown);
    }

    toggle() {
        const open = this.menuTarget.classList.toggle('is-open');
        this.toggleTarget.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    toggleMore(event) {
        event.stopPropagation();
        const open = this.moreTarget.classList.toggle('is-open');
        this.moreButtonTarget.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    close() {
        this.menuTarget.classList.remove('is-open');
        if (this.hasToggleTarget) {
            this.toggleTarget.setAttribute('aria-expanded', 'false');
        }
        this.closeMore();
    }

    closeMore() {
        if (!this.hasMoreTarget) {
            return;
        }
        this.moreTarget.classList.remove('is-open');
        if (this.hasMoreButtonTarget) {
            this.moreButtonTarget.setAttribute('aria-expanded', 'false');
        }
    }
}
