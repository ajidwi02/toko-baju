@extends('layouts.shop')

@section('title', 'Tambah Alamat — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Tambah Alamat</h1>

    <form method="POST" action="{{ route('addresses.store') }}" class="mt-6 rounded-lg bg-white p-6 shadow-sm">
        @csrf
        @include('addresses._form')

        <div class="mt-6 flex items-center gap-3">
            <button type="submit"
                    class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Simpan Alamat
            </button>
            <a href="{{ route('addresses.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
        </div>
    </form>
@endsection
