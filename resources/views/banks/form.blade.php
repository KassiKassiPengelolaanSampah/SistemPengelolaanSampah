@extends('layouts.app')
@section('title', 'Data bank')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">DATA MASTER</span>
            <h1>{{ $bank->exists ? 'Ubah bank sampah' : 'Tambah bank sampah' }}</h1>
        </div>
    </div>
    <form class="panel form-stack form-panel" method="post"
        action="{{ $bank->exists ? route('banks.update', $bank) : route('banks.store') }}">@csrf @if ($bank->exists)
            @method('put')
        @endif
        <label>Kode bank<input name="code" value="{{ old('code', $bank->code) }}" maxlength="20"
                required></label><label>Nama bank<input name="name" value="{{ old('name', $bank->name) }}"
                maxlength="255" required></label><label>Alamat
            <textarea name="address" required maxlength="2000">{{ old('address', $bank->address) }}</textarea>
        </label>
        <div class="actions"><button class="button">Simpan bank</button><a class="button button-secondary"
                href="{{ route('banks.index') }}">Kembali</a></div>
    </form>
@endsection
