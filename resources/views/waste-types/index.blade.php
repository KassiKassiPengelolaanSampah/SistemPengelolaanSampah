@extends('layouts.app')
@section('title', 'Jenis & harga sampah')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">KATALOG PEMILAHAN</span>
            <h1>Jenis & harga sampah</h1>
            <p class="muted">Harga anorganik digunakan saat setoran dicatat.</p>
        </div><a class="button" href="{{ route('waste-types.create') }}">+ Tambah jenis</a>
    </div>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama item</th>
                        <th>Kategori</th>
                        <th class="number">Harga / kg</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($types as $type)
                        <tr>
                            <td><strong>{{ $type->name }}</strong></td>
                            <td><span class="badge">{{ ucfirst($type->category) }}</span></td>
                            <td class="number">Rp {{ number_format((float) $type->price_per_kg, 2, ',', '.') }}
                            </td>
                            <td>{{ $type->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td><a class="text-link" href="{{ route('waste-types.edit', $type) }}">Ubah →</a></td>
                    </tr>@empty<tr>
                            <td colspan="5" class="empty">Belum ada jenis sampah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    <div class="notice">Harga, nama item, dan kategori pada setoran terdahulu tetap tersimpan. Organik dan residu
        dicatat berdasarkan berat, tanpa nilai jual.</div>
@endsection
