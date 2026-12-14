@if ($errors->any())
    <div class="notice notice--error" role="alert">
        <p class="notice__title">Periksa kembali input Anda</p>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
