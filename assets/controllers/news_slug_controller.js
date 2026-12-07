import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['title', 'slug'];

    connect() {
        this.edited = this.hasSlugTarget && '' !== this.slugTarget.value.trim();
    }

    fromTitle() {
        if (this.edited || !this.hasSlugTarget || !this.hasTitleTarget) {
            return;
        }

        this.slugTarget.value = this.slugify(this.titleTarget.value);
    }

    markEdited() {
        this.edited = '' !== this.slugTarget.value.trim();
        if (!this.edited) {
            this.fromTitle();
        }
    }

    slugify(value) {
        return value
            .normalize('NFKD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
    }
}
