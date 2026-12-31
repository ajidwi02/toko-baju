@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-category-edit.css') }}">
@endpush

<x-app-layout>
    <div class="kedit-page">
        <header class="kedit-head">
            <div class="kedit-head__copy">
                <p class="kedit-kicker">Buku Indeks Toko</p>
                <h1 class="kedit-title">Edit Kategori</h1>
                <p class="kedit-meta">
                    <span class="kedit-meta__card">Kartu #{{ str_pad((string) $category->id, 3, '0', STR_PAD_LEFT) }}</span>
                    <span class="kedit-meta__sep" aria-hidden="true">&middot;</span>
                    <span class="kedit-meta__name">{{ $category->name }}</span>
                    <span class="kedit-meta__sep" aria-hidden="true">&middot;</span>
                    <code class="kedit-meta__slug">{{ $category->slug }}</code>
                </p>
            </div>
            <div class="kedit-head__side">
                <span class="kedit-stamp" aria-hidden="true">Revisi Indeks</span>
                <a class="kedit-back" href="{{ route('admin.categories.index') }}">&larr; Kembali ke Indeks</a>
            </div>
        </header>

        @include('admin.partials.flash')

        @if ($errors->any())
            <div class="kedit-alert" role="alert">
                <p class="kedit-alert__title">Periksa kembali isian berikut:</p>
                <ul class="kedit-alert__list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="kedit-layout">
            <aside class="kedit-preview" aria-labelledby="kedit-preview-title">
                <p class="kedit-preview__kicker">Kartu Tersimpan</p>
                <h2 id="kedit-preview-title" class="kedit-preview__title">Kartu Indeks Saat Ini</h2>

                <article class="kedit-card">
                    <header class="kedit-card__top">
                        <span class="kedit-card__no">Kartu #{{ str_pad((string) $category->id, 3, '0', STR_PAD_LEFT) }}</span>
                        <span class="kedit-card__badge">Tersimpan</span>
                    </header>
                    <div class="kedit-card__body">
                        <p class="kedit-card__label">Nama kategori</p>
                        <p class="kedit-card__name">{{ $category->name }}</p>
                        <p class="kedit-card__slug">
                            <span class="kedit-card__slug-label">Slug</span>
                            <code class="kedit-card__slug-value">{{ $category->slug }}</code>
                        </p>
                        <p class="kedit-card__label">Deskripsi</p>
                        <p class="kedit-card__note">
                            @if (filled($category->description))
                                {{ \Illuminate\Support\Str::limit($category->description, 140) }}
                            @else
                                <span class="kedit-card__note-empty">Belum ada deskripsi.</span>
                            @endif
                        </p>
                    </div>
                </article>

                <p class="kedit-preview__hint">Perubahan baru tersimpan setelah tombol <strong>Simpan Perubahan</strong> ditekan.</p>
            </aside>

            <section class="kedit-sheet" aria-labelledby="kedit-form-title">
                <div class="kedit-sheet__head">
                    <div>
                        <p class="kedit-sheet__kicker">Lembar Revisi Kategori</p>
                        <h2 id="kedit-form-title" class="kedit-sheet__title">Ubah Data Kategori</h2>
                    </div>
                    <span class="kedit-sheet__stamp" aria-hidden="true">Revisi</span>
                </div>

                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="kedit-form">
                    @csrf
                    @method('PUT')

                    <div class="kedit-field kedit-field--name">
                        <label for="name" class="kedit-field__label">Nama Kategori</label>
                        <input id="name" name="name" type="text" class="kedit-field__input"
                               value="{{ is_string(old('name', $category->name)) ? old('name', $category->name) : '' }}" required maxlength="100"
                               autocomplete="off" aria-describedby="kedit-name-help">
                        <p id="kedit-name-help" class="kedit-field__help">Wajib diisi, maksimal 100 karakter.</p>
                    </div>

                    <div class="kedit-field kedit-field--slug">
                        <p class="kedit-field__label">Slug saat ini</p>
                        <p class="kedit-slug"><code class="kedit-slug__value">{{ $category->slug }}</code></p>
                        <p class="kedit-field__help">Slug dibuat ulang otomatis jika nama diubah.</p>
                    </div>

                    <div class="kedit-field kedit-field--description">
                        <label for="description" class="kedit-field__label">Deskripsi (opsional)</label>
                        <textarea id="description" name="description" rows="5"
                                  class="kedit-field__input kedit-field__input--textarea"
                                  aria-describedby="kedit-description-help">{{ is_string(old('description', $category->description)) ? old('description', $category->description) : '' }}</textarea>
                        <p id="kedit-description-help" class="kedit-field__help">Boleh dikosongkan. Perubahan diterapkan setelah disimpan.</p>
                    </div>

                    <div class="kedit-form__actions">
                        <a class="kedit-btn kedit-btn--ghost" href="{{ route('admin.categories.index') }}">Batal</a>
                        <button type="submit" class="kedit-btn kedit-btn--primary">Simpan Perubahan</button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
