export default function materialUpload(url, ownerId, messages) {
    const key = `salashare-video-upload:${ownerId}`;
    const csrf = document.querySelector('meta[name=csrf-token]').content;

    async function request(endpoint, body) {
        const response = await fetch(endpoint, {
            method: body ? 'POST' : 'GET',
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            body,
        });
        const data = await response.json().catch(() => null);

        if (!response.ok) {
            const error = new Error(data?.message ?? messages.failure);
            error.status = response.status;
            throw error;
        }

        return data;
    }

    return {
        busy: false,
        progress: 0,
        error: '',

        async submit(event) {
            const form = event.target;
            const file = form.elements.file.files[0];
            if (!file || !/\.mp4$/i.test(file.name)) return;

            event.preventDefault();
            if (this.busy) return;
            this.busy = true;
            this.error = '';

            const metadata = new FormData(form);
            metadata.delete('file');
            metadata.delete('_token');
            metadata.set('size', file.size);
            metadata.set('original_name', file.name);
            const fingerprint = JSON.stringify([file.lastModified, ...metadata.entries()]);
            let upload;

            try {
                const saved = JSON.parse(localStorage.getItem(key) ?? 'null');
                if (saved?.fingerprint === fingerprint) {
                    try {
                        upload = await request(`${url}/${saved.id}`);
                        if (upload.status === 'failed') upload = null;
                    } catch (error) {
                        if (error.status !== 404) throw error;
                    }
                }
                if (!upload) upload = await request(url, metadata);
                localStorage.setItem(key, JSON.stringify({ fingerprint, id: upload.id }));

                for (let index = upload.received; index < upload.chunks; index++) {
                    const chunk = new FormData();
                    const start = index * upload.chunk_bytes;
                    chunk.append('chunk', file.slice(start, start + upload.chunk_bytes), 'part.bin');
                    await request(`${url}/${upload.id}/chunks/${index}`, chunk);
                    this.progress = Math.round((index + 1) / upload.chunks * 100);
                }

                if (upload.status !== 'ready') {
                    await request(`${url}/${upload.id}/complete`, new FormData());
                }
                localStorage.removeItem(key);
                location.assign(form.dataset.materialsUrl);
            } catch (error) {
                this.error = `${error.message} ${messages.retry}`;
            } finally {
                this.busy = false;
            }
        },
    };
}
