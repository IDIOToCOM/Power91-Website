import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['input', 'toggle'];

    connect() {
        this.revealed = false;
    }

    toggle(event) {
        event.preventDefault();
        const input = this.inputTarget;
        const value = input.value;
        const caret = input.selectionStart;
        this.revealed = !this.revealed;
        input.type = this.revealed ? 'text' : 'password';
        input.value = value;
        this.toggleTarget.textContent = this.revealed ? 'Hide' : 'Show';
        this.toggleTarget.setAttribute('aria-pressed', this.revealed ? 'true' : 'false');
        input.focus();
        try {
            input.setSelectionRange(caret, caret);
        } catch (error) {
            // Some browsers cannot restore the caret after the field type changes.
        }
    }
}
