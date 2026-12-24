@props(['skillable', 'skillableType' => 'weapon-skill'])
@php
    $items = $skillable->media->map(fn ($item) => [
        'id' => $item->id,
        'type' => $item->type,
        'original_name' => $item->original_name ?? $item->path,
        'preview' => $item->previewUrl(),
    ])->values();
    $target = ['skillable_id' => $skillable->id, 'skillable_type' => $skillableType];
@endphp
<section class="stack" x-data="mediaManager({{ \Illuminate\Support\Js::from($items) }}, {{ \Illuminate\Support\Js::from($target) }})">
    <h2>Картинки и видео</h2>
    <div class="media-upload">
        <div>
            <label for="media-file">Файл</label>
            <input id="media-file" type="file" accept="image/png,image/jpeg,image/webp,image/gif,video/mp4,video/webm,video/ogg" @change="uploadFile($event)" :disabled="busy" aria-describedby="media-file-hint">
            <p class="hint" id="media-file-hint">Картинка до 10 МБ, GIF до 20 МБ, видео до 50 МБ. Загрузится сразу.</p>
        </div>
        <form @submit.prevent="submitLink()">
            <label for="media-link">Ссылка</label>
            <div class="actions" style="flex-wrap:nowrap;">
                <input id="media-link" type="url" x-model.trim="link" placeholder="YouTube или GIF" required>
                <button type="submit" :disabled="busy">Добавить</button>
            </div>
        </form>
    </div>
    <p role="status" x-show="busy" x-cloak>Загружаю…</p>
    <p class="error" role="alert" x-show="error" x-text="error" x-cloak></p>
    <p class="muted" x-show="media.length === 0" x-cloak>Пока ничего не загружено.</p>
    <ul class="media-list">
        <template x-for="item in media" :key="item.id">
            <li>
                <template x-if="item.type !== 'video'"><img :src="item.preview" alt=""></template>
                <span x-text="(item.type === 'video' ? 'Видео: ' : '') + item.original_name"></span>
                <button type="button" class="link-button" @click="remove(item)" x-text="'Удалить'" :aria-label="'Удалить ' + item.original_name"></button>
            </li>
        </template>
    </ul>
</section>

<script>
document.addEventListener('alpine:init', () => {
    const limits = { image: 10, gif: 20, video: 50 };

    Alpine.data('mediaManager', (media, target) => ({
        media,
        link: '',
        busy: false,
        error: '',

        async request(url, options) {
            this.busy = true;
            this.error = '';

            try {
                const response = await fetch(url, {
                    ...options,
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        ...options.headers,
                    },
                });
                const data = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(response.status === 413 ? 'Сервер не принимает такой большой файл.' : data.message || 'Не получилось. Обновите страницу и попробуйте ещё раз.');
                }

                return data;
            } catch (error) {
                this.error = error.message;

                return null;
            } finally {
                this.busy = false;
            }
        },

        async uploadFile(event) {
            const input = event.target;
            const file = input.files[0];
            if (!file) return;

            const type = file.type === 'image/gif' ? 'gif' : file.type.startsWith('video/') ? 'video' : 'image';

            if (file.size > limits[type] * 1024 * 1024) {
                this.error = `Файл слишком большой. Максимум ${limits[type]} МБ.`;
                input.value = '';
                return;
            }

            const body = new FormData();
            Object.entries({ ...target, type }).forEach(([key, value]) => body.append(key, value));
            body.append('file', file);

            const item = await this.request(@json(route('api.media.upload')), { method: 'POST', body });
            input.value = '';
            if (item) this.media.unshift(item);
        },

        async submitLink() {
            const type = /youtu\.?be/i.test(this.link) ? 'video' : 'gif';
            const item = await this.request(@json(route('api.media.upload')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ...target, type, media_url: this.link }),
            });

            if (item) {
                this.media.unshift(item);
                this.link = '';
            }
        },

        async remove(item) {
            if (!confirm(`Удалить «${item.original_name}»?`)) return;

            if (await this.request(`${@json(url('/api/media'))}/${item.id}`, { method: 'DELETE' })) {
                this.media = this.media.filter((other) => other.id !== item.id);
            }
        },
    }));
});
</script>
