import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input', 'preview', 'empty', 'label'];

    preview() {
        const file = this.inputTarget.files?.[0];
        if (!file || !file.type.startsWith('image/')) {
            return;
        }

        if (this.objectUrl) {
            URL.revokeObjectURL(this.objectUrl);
        }

        this.objectUrl = URL.createObjectURL(file);
        this.previewTarget.src = this.objectUrl;
        this.previewTarget.hidden = false;

        if (this.hasEmptyTarget) {
            this.emptyTarget.hidden = true;
        }

        if (this.hasLabelTarget) {
            this.labelTarget.textContent = 'Change photo';
        }
    }

    disconnect() {
        if (this.objectUrl) {
            URL.revokeObjectURL(this.objectUrl);
        }
    }
}
