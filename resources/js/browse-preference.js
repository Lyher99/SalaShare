export default function browsePreference(path = '', bookmarkLabel = '') {
    const key = 'salashare.catalog-preferences';

    return {
        path,
        saved: '',
        label: '',

        init() {
            try {
                const bookmark = JSON.parse(localStorage.getItem(key) ?? 'null');
                if (typeof bookmark?.path === 'string' && /^\/browse\/\d+\/majors\/\d+\/years\/\d+$/.test(bookmark.path)) {
                    this.saved = bookmark.path;
                    this.label = typeof bookmark.label === 'string' ? bookmark.label : '';
                } else if (/^\d+$/.test(bookmark?.major ?? '') && /^\d+$/.test(bookmark?.year ?? '')) {
                    this.saved = `/?major=${bookmark.major}&year=${bookmark.year}#subjects`;
                }
            } catch {
                // Browsing is still available when storage is disabled.
            }
        },

        toggle() {
            if (this.saved === this.path) {
                this.clear();
                return;
            }

            localStorage.setItem(key, JSON.stringify({ path: this.path, label: bookmarkLabel }));
            this.saved = this.path;
            this.label = bookmarkLabel;
        },

        clear() {
            localStorage.removeItem(key);
            this.saved = '';
            this.label = '';
        },
    };
}
