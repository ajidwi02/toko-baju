@extends('layouts.shop')

@section('title', 'Edit Alamat — Toko Baju Online')

@section('content')
    <h1 class="text-2xl font-bold">Edit Alamat</h1>

    <form method="POST" action="{{ route('addresses.update', $address) }}" class="mt-6 rounded-lg bg-white p-6 shadow-sm">
        @csrf
        @method('PUT')
        @include('addresses._form')

        <div class="mt-6 flex items-center gap-3">
            <button type="submit"
                    class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700">
                Simpan Perubahan
            </button>
            <a href="{{ route('addresses.index') }}" class="text-sm text-gray-600 hover:text-gray-900">Batal</a>
        </div>
    </form>
@endsection
