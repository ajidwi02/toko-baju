@push('styles')
    <link rel="stylesheet" href="{{ asset('css/admin-category-create.css') }}">
@endpush

<x-app-layout>
    @php
        $oldName = old('name');
        $nameValue = is_string($oldName) ? $oldName : '';
        $oldDescription = old('description');
        $descriptionValue = is_string($oldDescription) ? $oldDescription : '';
        $draftName = trim($nameValue);
        $draftDescription = trim($descriptionValue);
    @endphp

    <div class="knew-page">
        <header class="knew-head">
            <div class="knew-head__copy">
                <p class="knew-kicker">Buku Indeks Toko</p>
                <h1 class="knew-title">Tambah Kategori</h1>
                <p class="knew-meta">
                    <span class="knew-meta__card">Kartu Baru</span>
                    <span class="knew-meta__sep" aria-hidden="true">&middot;</span>
                    <span class="knew-meta__name">Entri belum tersimpan</span>
                </p>
            </div>
            <div class="knew-head__side">
                <span class="knew-stamp" aria-hidden="true">Entri Baru</span>
                <a class="knew-back" href="{{ route('admin.categories.index') }}">&larr; Kembali ke Indeks</a>
            </div>
        </header>

        @include('admin.partials.flash')

        @if ($errors->any())
            <div class="knew-alert" role="alert">
                <p class="knew-alert__title">Periksa kembali isian berikut:</p>
                <ul class="knew-alert__list">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="knew-layout">
            <section class="knew-sheet" aria-labelledby="knew-form-title">
                <div class="knew-sheet__head">
                    <div>
                        <p class="knew-sheet__kicker">Lembar Entri Baru</p>
                        <h2 id="knew-form-title" class="knew-sheet__title">Data Kategori Baru</h2>
                    </div>
                    <span class="knew-sheet__stamp" aria-hidden="true">Baru</span>
                </div>

                <form method="POST" action="{{ route('admin.categories.store') }}" class="knew-form">
                    @csrf

                    <div class="knew-field knew-field--name">
                        <label for="name" class="knew-field__label">Nama Kategori</label>
                        <input id="name" name="name" type="text" class="knew-field__input"
                               value="{{ $nameValue }}" required maxlength="100"
                               autocomplete="off" aria-describedby="knew-name-help">
                        <p id="knew-name-help" class="knew-field__help">Wajib diisi, maksimal 100 karakter.</p>
                    </div>

                    <div class="knew-field knew-field--slug">
                        <p class="knew-field__label">Slug</p>
                        <p class="knew-slug">Dibuat otomatis dari nama saat disimpan.</p>
                        <p id="knew-slug-help" class="knew-field__help">Slug dibuat otomatis dari nama dan dijaga unik saat disimpan.</p>
                    </div>

                    <div class="knew-field knew-field--description">
                        <label for="description" class="knew-field__label">Deskripsi (opsional)</label>
                        <textarea id="description" name="description" rows="5"
                                  class="knew-field__input knew-field__input--textarea"
                                  aria-describedby="knew-description-help">{{ $descriptionValue }}</textarea>
                        <p id="knew-description-help" class="knew-field__help">Boleh dikosongkan. Deskripsi tampil di kartu kategori setelah disimpan.</p>
                    </div>

                    <div class="knew-form__actions">
                        <a class="knew-btn knew-btn--ghost" href="{{ route('admin.categories.index') }}">Batal</a>
                        <button type="submit" class="knew-btn knew-btn--primary">Simpan Kategori</button>
                    </div>
                </form>
            </section>

            <aside class="knew-preview" aria-labelledby="knew-preview-title">
                <p class="knew-preview__kicker">Pratinjau Kartu</p>
                <h2 id="knew-preview-title" class="knew-preview__title">Kartu Indeks Baru</h2>

                <article class="knew-card">
                    <header class="knew-card__top">
                        <span class="knew-card__no">Kartu Baru</span>
                        <span class="knew-card__badge">Draf</span>
                    </header>
                    <div class="knew-card__body">
                        <p class="knew-card__label">Nama kategori</p>
                        <p class="knew-card__name">
                            @if ($draftName !== '')
                                {{ $draftName }}
                            @else
                                <span class="knew-card__placeholder">Nama kategori baru</span>
                            @endif
                        </p>
                        <p class="knew-card__slug">
                            <span class="knew-card__slug-label">Slug</span>
                            <span class="knew-card__slug-note">Dibuat otomatis saat disimpan.</span>
                        </p>
                        <p class="knew-card__label">Deskripsi</p>
                        <p class="knew-card__note">
                            @if ($draftDescription !== '')
                                {{ \Illuminate\Support\Str::limit($draftDescription, 140) }}
                            @else
                                <span class="knew-card__note-empty">Belum ada deskripsi.</span>
                            @endif
                        </p>
                    </div>
                </article>

                <p class="knew-preview__hint">Nomor kartu resmi diberikan setelah kategori disimpan.</p>
            </aside>
        </div>
    </div>
</x-app-layout>
