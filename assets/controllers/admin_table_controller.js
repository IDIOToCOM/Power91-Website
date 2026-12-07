import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static targets = ['query', 'select', 'row', 'empty'];

    filter() {
        const query = this.hasQueryTarget ? this.queryTarget.value.trim().toLowerCase() : '';
        let shown = 0;

        this.rowTargets.forEach((row) => {
            const haystack = (row.dataset.search || row.textContent || '').toLowerCase();
            let visible = '' === query || haystack.includes(query);

            this.selectTargets.forEach((select) => {
                const wanted = select.value;
                const key = select.dataset.adminTableFilter;
                if (!visible || '' === wanted || !key) {
                    return;
                }

                const value = row.dataset[key] || '';
                visible = value.split(',').includes(wanted);
            });

            row.hidden = !visible;
            if (visible) {
                shown += 1;
            }
        });

        if (this.hasEmptyTarget) {
            this.emptyTarget.hidden = shown > 0;
        }
    }
}
