export default function selectDropdown(options) {
    return {
        options,
        value: options[0].value,
        open: false,
        activeIndex: 0,

        get selected() {
            return this.options.find(option => option.value === this.value) ?? this.options[0];
        },

        replaceOptions(nextOptions) {
            if (!nextOptions?.length || this.options === nextOptions) return;

            this.close();
            this.options = nextOptions;
            if (!nextOptions.some(option => option.value === this.value)) {
                this.value = nextOptions[0].value;
            }
        },

        optionLabel(option, khmer) {
            return khmer ? option.labelKm : option.label;
        },

        show() {
            this.open = true;
            this.highlight(this.options.indexOf(this.selected));
        },

        close() {
            this.open = false;
        },

        choose(index) {
            const next = this.options[index].value;
            const changed = next !== this.value;
            this.value = next;
            this.close();
            this.$refs.trigger.focus();
            if (changed) {
                this.$nextTick(() => this.$dispatch('select-changed', { value: this.value }));
            }
        },

        highlight(index) {
            this.activeIndex = Math.max(0, Math.min(index, this.options.length - 1));
            this.$nextTick(() => {
                const list = this.$refs.options;
                const option = list.querySelectorAll('[role=option]')[this.activeIndex];

                if (!this.open || !option) return;

                const optionBounds = option.getBoundingClientRect();
                const listBounds = list.getBoundingClientRect();

                if (optionBounds.top < listBounds.top) {
                    list.scrollTop += optionBounds.top - listBounds.top;
                } else if (optionBounds.bottom > listBounds.bottom) {
                    list.scrollTop += optionBounds.bottom - listBounds.bottom;
                }
            });
        },

        handleKey(event) {
            switch (event.key) {
            case 'ArrowDown':
            case 'ArrowUp':
                event.preventDefault();
                if (!this.open) {
                    this.show();
                    break;
                }
                this.highlight(this.activeIndex + (event.key === 'ArrowDown' ? 1 : -1));
                break;
            case 'Home':
            case 'End':
                event.preventDefault();
                if (!this.open) this.show();
                this.highlight(event.key === 'Home' ? 0 : this.options.length - 1);
                break;
            case 'Enter':
            case ' ':
                event.preventDefault();
                if (this.open) this.choose(this.activeIndex);
                else this.show();
                break;
            case 'Escape':
                if (!this.open) break;
                event.preventDefault();
                event.stopPropagation();
                this.close();
                break;
            case 'Tab':
                this.close();
                break;
            }
        },
    };
}
