import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    connect() {
        if (typeof this.element.showModal === 'function') {
            if (this.element.open) {
                this.element.close();
            }
            this.element.showModal();
        } else {
            this.element.setAttribute('open', '');
        }

        this.element.querySelector('button')?.focus();
    }

    close() {
        if (typeof this.element.close === 'function' && this.element.open) {
            this.element.close();
            return;
        }

        this.element.removeAttribute('open');
    }

    backdropClose(event) {
        if (event.target === this.element) {
            this.close();
        }
    }
}
