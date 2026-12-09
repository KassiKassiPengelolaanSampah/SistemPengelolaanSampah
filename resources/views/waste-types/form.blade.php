@extends('layouts.app')
@section('title', 'Jenis sampah')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">KATALOG PEMILAHAN</span>
            <h1>{{ $type->exists ? 'Ubah jenis & harga' : 'Tambah jenis sampah' }}</h1>
        </div>
    </div>
    <form class="panel form-stack form-panel" method="post"
        action="{{ $type->exists ? route('waste-types.update', $type) : route('waste-types.store') }}">@csrf
        @if ($type->exists)
            @method('put')
        @endif
        <label>Nama item<input name="name" value="{{ old('name', $type->name) }}" maxlength="255"
                required></label><label>Kategori<select name="category" required>
                @foreach (App\Models\WasteType::CATEGORIES as $category)
                    <option value="{{ $category }}" @selected(old('category', $type->category) === $category)>{{ ucfirst($category) }}
                    </option>
                @endforeach
            </select></label>
        <label>Harga per kg (Rp)<input type="number" name="price_per_kg"
                value="{{ old('price_per_kg', $type->price_per_kg) }}" min="0" max="10000000"
                step="0.01" required><small>Isi 0 untuk organik dan residu.</small></label>
        <label>Status<select name="is_active">
                <option value="1" @selected(old('is_active', $type->is_active) == 1)>Aktif</option>
                <option value="0" @selected(old('is_active', $type->is_active) == 0)>Nonaktif</option>
            </select></label>
        <div class="actions"><button class="button">Simpan jenis sampah</button><a class="button button-secondary"
                href="{{ route('waste-types.index') }}">Kembali</a></div>
    </form>
@endsection
