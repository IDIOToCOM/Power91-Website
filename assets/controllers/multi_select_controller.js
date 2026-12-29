import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        placeholder: { type: String, default: 'Choose' },
        search: { type: Boolean, default: false },
        searchPlaceholder: { type: String, default: 'Search' },
        visibleRows: { type: Number, default: 0 },
    };

    connect() {
        if (this.wrapper) {
            return;
        }

        this.groupOptions();

        this.wrapper = document.createElement('div');
        this.wrapper.className = 'admin-multiselect';

        this.field = document.createElement('div');
        this.field.className = 'admin-multiselect__field';
        this.field.tabIndex = 0;
        this.field.setAttribute('role', 'button');
        this.field.setAttribute('aria-haspopup', 'listbox');
        this.field.setAttribute('aria-expanded', 'false');

        this.value = document.createElement('div');
        this.value.className = 'admin-multiselect__value';

        this.caret = document.createElement('span');
        this.caret.className = 'admin-multiselect__caret';
        this.caret.setAttribute('aria-hidden', 'true');

        this.panel = document.createElement('div');
        this.panel.className = 'admin-multiselect__panel';
        this.panel.hidden = true;

        this.field.append(this.value, this.caret);
        this.wrapper.append(this.field, this.panel);
        this.element.parentNode.insertBefore(this.wrapper, this.element);

        if (this.searchValue) {
            this.search = document.createElement('input');
            this.search.type = 'search';
            this.search.className = 'admin-field__input admin-multiselect__search';
            this.search.placeholder = this.searchPlaceholderValue;
            this.search.setAttribute('aria-label', this.searchPlaceholderValue);
            this.search.addEventListener('input', () => this.filter());
            this.search.addEventListener('keydown', (event) => {
                if ('Enter' === event.key) {
                    event.preventDefault();
                }
            });
            this.panel.append(this.search);
        }

        this.panel.append(this.element);
        this.element.classList.add('admin-multiselect__options');
        if (this.visibleRowsValue > 0) {
            this.element.style.maxHeight = `calc(${this.visibleRowsValue} * 2.55rem)`;
        }

        this.onFieldClick = (event) => {
            if (event.target.closest('.admin-multiselect__chip-remove')) {
                return;
            }
            this.toggle();
        };
        this.onFieldKey = (event) => {
            if ('Enter' === event.key || ' ' === event.key) {
                event.preventDefault();
                this.toggle();
            }
            if ('Escape' === event.key) {
                this.close();
            }
        };
        this.onPanelKey = (event) => {
            if ('Escape' === event.key) {
                this.close();
                this.field.focus();
            }
        };
        this.onDocClick = (event) => {
            if (!this.wrapper.contains(event.target)) {
                this.close();
            }
        };
        this.onChange = () => this.sync();

        this.field.addEventListener('click', this.onFieldClick);
        this.field.addEventListener('keydown', this.onFieldKey);
        this.panel.addEventListener('keydown', this.onPanelKey);
        this.element.addEventListener('change', this.onChange);
        document.addEventListener('click', this.onDocClick);

        this.sync();
        this.close();
    }

    disconnect() {
        document.removeEventListener('click', this.onDocClick);
    }

    toggle() {
        if (this.panel.hidden) {
            this.open();
            return;
        }

        this.close();
    }

    open() {
        this.panel.hidden = false;
        this.field.setAttribute('aria-expanded', 'true');
        this.wrapper.classList.add('is-open');
        this.sync();
        if (this.search) {
            this.search.focus();
        }
    }

    close() {
        this.sync();
        this.panel.hidden = true;
        this.field.setAttribute('aria-expanded', 'false');
        this.wrapper.classList.remove('is-open');
        if (this.search) {
            this.search.value = '';
            this.filter();
        }
    }

    groupOptions() {
        [...this.element.querySelectorAll(':scope > input[type="checkbox"]')].forEach((input) => {
            const label = input.nextElementSibling;
            const row = document.createElement('div');
            row.className = 'admin-multiselect__option';
            input.replaceWith(row);
            row.append(input);
            if (label instanceof HTMLLabelElement) {
                row.append(label);
            }
        });
    }

    filter() {
        const query = (this.search?.value || '').trim().toLowerCase();
        this.optionRows().forEach((row) => {
            const label = row.textContent.trim().toLowerCase();
            row.hidden = '' !== query && !label.includes(query);
        });
    }

    sync() {
        const selected = this.selectedOptions();
        this.value.replaceChildren();

        if (0 === selected.length) {
            const placeholder = document.createElement('span');
            placeholder.className = 'admin-multiselect__placeholder';
            placeholder.textContent = this.placeholderValue;
            this.value.append(placeholder);
            return;
        }

        selected.forEach((option) => {
            const chip = document.createElement('span');
            chip.className = 'admin-multiselect__chip';
            chip.textContent = option.label;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'admin-multiselect__chip-remove';
            remove.setAttribute('aria-label', `Remove ${option.label}`);
            remove.textContent = '×';
            remove.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();
                option.input.checked = false;
                option.input.dispatchEvent(new Event('change', { bubbles: true }));
            });

            chip.append(remove);
            this.value.append(chip);
        });
    }

    optionRows() {
        return [...this.element.querySelectorAll(':scope > .admin-multiselect__option')];
    }

    selectedOptions() {
        return this.optionRows().flatMap((row) => {
            const input = row.querySelector('input[type="checkbox"]');
            const label = row.querySelector('label');
            if (!input || !label || !input.checked) {
                return [];
            }

            return [{ input, label: label.textContent.trim() }];
        });
    }
}
