import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = [
        'dialog',
        'lightbox',
        'lightboxImage',
        'status',
        'statusLocal',
        'reference',
        'kind',
        'category',
        'title',
        'date',
        'description',
        'area',
        'areaBlock',
        'photo',
        'photoButton',
        'placeholder',
    ];

    connect() {
        this.lastFocus = null;
        this.boundKeydown = this.onDocumentKeydown.bind(this);
        document.addEventListener('keydown', this.boundKeydown);
    }

    disconnect() {
        document.removeEventListener('keydown', this.boundKeydown);
        this.unlockBody();
    }

    openDetail(event) {
        if (event.type === 'keydown' && event.key !== 'Enter' && event.key !== ' ') {
            return;
        }
        if (event.type === 'keydown') {
            event.preventDefault();
        }

        const card = event.currentTarget;
        if (!(card instanceof HTMLElement)) {
            return;
        }

        this.lastFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        this.fillDetail(card);
        this.showDialog(this.dialogTarget);
        this.lockBody();
        this.focusFirst(this.dialogTarget);
    }

    closeDetail() {
        this.hideDialog(this.dialogTarget);
        this.afterDetailClosed();
    }

    onDetailClose() {
        this.afterDetailClosed();
    }

    afterDetailClosed() {
        if (!this.isOpen(this.lightboxTarget)) {
            this.unlockBody();
            this.restoreFocus();
        }
    }

    openLightbox(event) {
        event.preventDefault();
        event.stopPropagation();

        const trigger = event.currentTarget;
        const src = trigger instanceof HTMLElement
            ? (trigger.dataset.photoSrc || trigger.getAttribute('data-photo-src') || '')
            : '';

        if (!src || !this.hasLightboxImageTarget) {
            return;
        }

        if (!this.lastFocus && document.activeElement instanceof HTMLElement) {
            this.lastFocus = document.activeElement;
        }

        this.lightboxImageTarget.src = src;
        this.lightboxImageTarget.alt = this.hasTitleTarget ? this.titleTarget.textContent.trim() : '';
        this.showDialog(this.lightboxTarget);
        this.lockBody();
        this.focusFirst(this.lightboxTarget);
    }

    closeLightbox() {
        this.hideDialog(this.lightboxTarget);
        this.afterLightboxClosed();
    }

    onLightboxClose() {
        this.afterLightboxClosed();
    }

    afterLightboxClosed() {
        if (this.hasLightboxImageTarget) {
            this.lightboxImageTarget.removeAttribute('src');
            this.lightboxImageTarget.alt = '';
        }

        if (this.isOpen(this.dialogTarget)) {
            this.focusFirst(this.dialogTarget);
            return;
        }

        this.unlockBody();
        this.restoreFocus();
    }

    backdropClose(event) {
        if (event.target !== event.currentTarget) {
            return;
        }

        if (event.currentTarget === this.lightboxTarget) {
            this.closeLightbox();
            return;
        }

        if (event.currentTarget === this.dialogTarget) {
            this.closeDetail();
        }
    }

    onDocumentKeydown(event) {
        if (event.key !== 'Escape') {
            return;
        }

        if (this.isOpen(this.lightboxTarget)) {
            event.preventDefault();
            this.closeLightbox();
            return;
        }

        if (this.isOpen(this.dialogTarget)) {
            event.preventDefault();
            this.closeDetail();
        }
    }

    fillDetail(card) {
        const statusEn = card.dataset.statusEn || '';
        const statusLocal = card.dataset.statusLocal || '';
        const statusKind = card.dataset.statusKind || 'lost';

        if (this.hasStatusTarget) {
            this.statusTarget.textContent = statusEn;
            this.statusTarget.parentElement?.classList.toggle('lf-card__status--found', statusKind === 'found');
            this.statusTarget.parentElement?.classList.toggle('lf-card__status--lost', statusKind !== 'found');
        }
        if (this.hasStatusLocalTarget) {
            this.statusLocalTarget.textContent = statusLocal;
        }
        if (this.hasReferenceTarget) {
            this.referenceTarget.textContent = card.dataset.reference || '';
        }
        if (this.hasKindTarget) {
            this.kindTarget.textContent = card.dataset.kind || '';
        }
        if (this.hasCategoryTarget) {
            this.categoryTarget.textContent = card.dataset.category || '';
        }
        if (this.hasTitleTarget) {
            this.titleTarget.textContent = card.dataset.title || '';
        }
        if (this.hasDateTarget) {
            this.dateTarget.textContent = card.dataset.date || '';
            if (card.dataset.dateIso) {
                this.dateTarget.setAttribute('datetime', card.dataset.dateIso);
            }
        }
        if (this.hasDescriptionTarget) {
            this.descriptionTarget.textContent = card.dataset.description || '—';
        }

        const area = card.dataset.area || '';
        if (this.hasAreaTarget) {
            this.areaTarget.textContent = area;
        }
        if (this.hasAreaBlockTarget) {
            this.areaBlockTarget.hidden = area === '';
        }

        const photoSrc = card.dataset.photo || '';
        const hasPhoto = photoSrc !== '';

        if (this.hasPlaceholderTarget) {
            this.placeholderTarget.hidden = hasPhoto;
            const label = this.placeholderTarget.querySelector('[data-lf-placeholder-ref]');
            if (label) {
                label.textContent = card.dataset.reference || '';
            }
        }
        if (this.hasPhotoTarget) {
            if (hasPhoto) {
                this.photoTarget.src = photoSrc;
                this.photoTarget.alt = card.dataset.title || '';
            } else {
                this.photoTarget.removeAttribute('src');
                this.photoTarget.alt = '';
            }
        }
        if (this.hasPhotoButtonTarget) {
            this.photoButtonTarget.hidden = !hasPhoto;
            if (hasPhoto) {
                this.photoButtonTarget.dataset.photoSrc = photoSrc;
            } else {
                delete this.photoButtonTarget.dataset.photoSrc;
            }
        }
    }

    showDialog(dialog) {
        if (typeof dialog.showModal === 'function' && !dialog.open) {
            dialog.showModal();
            return;
        }
        dialog.setAttribute('open', '');
        dialog.classList.add('is-open');
    }

    hideDialog(dialog) {
        if (typeof dialog.close === 'function' && dialog.open) {
            dialog.close();
            return;
        }
        dialog.removeAttribute('open');
        dialog.classList.remove('is-open');
    }

    isOpen(dialog) {
        return Boolean(dialog.open) || dialog.classList.contains('is-open') || dialog.hasAttribute('open');
    }

    focusFirst(root) {
        const focusable = root.querySelector(
            'button:not([hidden]):not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        );
        if (focusable instanceof HTMLElement) {
            focusable.focus();
        }
    }

    restoreFocus() {
        if (this.lastFocus instanceof HTMLElement) {
            this.lastFocus.focus();
        }
        this.lastFocus = null;
    }

    lockBody() {
        document.documentElement.classList.add('lf-overlay-open');
    }

    unlockBody() {
        document.documentElement.classList.remove('lf-overlay-open');
    }
}
