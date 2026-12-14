@if (session('success'))
    <div class="notice notice--success" role="status">
        <p class="notice__title">Berhasil</p>
        <p>{{ session('success') }}</p>
    </div>
@endif

@if (session('error'))
    <div class="notice notice--error" role="alert">
        <p class="notice__title">Ada yang perlu dicek</p>
        <p>{{ session('error') }}</p>
    </div>
@endif
