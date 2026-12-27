@extends('layouts.app')
@section('title', 'Katalog jenis sampah')
@section('content')
    <div class="page-heading">
        <h1>Katalog jenis sampah</h1>
        <div class="actions"><a class="button" href="{{ route('waste-types.create') }}">Tambah jenis</a><a
                class="button button-secondary" href="{{ route('prices.index') }}">Periode harga</a></div>
    </div>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Nilai jual</th>
                        <th>Status</th>
                        <th class="actions-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($types as $type)
                        <tr>
                            <td>{{ $type->name }}</td>
                            <td>{{ $type->wasteCategory->nama_kategori }}</td>
                            <td>{{ $type->bernilai_jual ? 'Ya' : 'Tidak' }}</td>
                            <td>{{ $type->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td>
                                @can('edit-type', $type)
                                    <a class="button button-secondary edit-button" href="{{ route('waste-types.edit', $type) }}"
                                        title="Ubah jenis sampah" aria-label="Ubah jenis sampah {{ $type->name }}">
                                        <x-workspace-icon name="edit" />
                                    </a>
                                @else
                                    <small>Jenis bersama</small>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>{{ $types->links() }}
    </section>
@endsection
