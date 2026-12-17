@extends('layouts.app')
@section('title', 'Jenis sampah')
@section('content')
    <div class="page-heading">
        <h1>{{ $type->exists ? 'Ubah jenis sampah' : 'Tambah jenis sampah' }}</h1>
    </div>
    <form class="panel form-panel form-stack" method="post"
        action="{{ $type->exists ? route('waste-types.update', $type) : route('waste-types.store') }}">
        @csrf
        @if ($type->exists)
            @method('put')
        @endif
        @unless($type->exists)
            <label>Bank sampah<select name="bank_sampah_id" required>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" @selected(old('bank_sampah_id') == $bank->id)>{{ $bank->name }}</option>
                @endforeach
            </select></label>
        @endunless
        <label>Nama jenis <input name="name" value="{{ old('name', $type->name) }}" maxlength="100"
                required></label>
        <label>Kategori <select name="kategori_id" required>
                @foreach ($categories as $category)
                    <option data-code="{{ $category->kode }}" value="{{ $category->id }}" @selected(old('kategori_id', $type->kategori_id) == $category->id)>{{ $category->nama_kategori }}
                    </option>
                @endforeach
            </select></label>
        <label>Nilai jual <select name="bernilai_jual">
                <option value="0" @selected(!old('bernilai_jual', $type->bernilai_jual))>Tanpa nilai jual</option>
                <option value="1" @selected(old('bernilai_jual', $type->bernilai_jual))>Bernilai jual (plastik/nonplastik)</option>
            </select></label>
        <label>Status <select name="is_active">
                <option value="1" @selected(old('is_active', $type->is_active))>Aktif</option>
                <option value="0" @selected(!old('is_active', $type->is_active))>Nonaktif</option>
            </select></label>
        <div class="actions"><button class="button">Simpan jenis</button><a class="button button-secondary"
                href="{{ route('waste-types.index') }}">Kembali</a></div>
    </form>
@endsection
