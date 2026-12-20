@extends('layouts.app')
@section('title', 'Nasabah')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">WARGA YANG BERGERAK BERSAMA</span>
            <h1>Nasabah bank sampah</h1>
            <p class="muted">Daftar nasabah dalam bank yang dapat Anda akses.</p>
        </div>
        @can('create', App\Models\Customer::class)
            <a class="button" href="{{ route('customers.create') }}">+ Daftarkan nasabah</a>
        @endcan
    </div>
    <form class="filter-bar" method="get"><label>Cari nama<input name="search" value="{{ request('search') }}"
                maxlength="100" placeholder="Nama nasabah"></label><button
            class="button button-secondary">Cari</button></form>
    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nasabah</th>
                        <th>Bank terdaftar</th>
                        <th>Alamat</th>
                        <th>Kontak</th>
                        <th class="actions-column">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td><strong>{{ $customer->name }}</strong><small>{{ $customer->no_induk }}</small>
                            </td>
                            <td>{{ $customer->bank->name }}</td>
                            <td>{{ $customer->address }}<small>RT {{ $customer->rt ?: '—' }} / RW
                                    {{ $customer->rw ?: '—' }}</small></td>
                            <td>{{ $customer->phone ?: '—' }}</td>
                            <td>
                                @can('update', $customer)
                                    <a class="text-link" href="{{ route('customers.edit', $customer) }}">{{ $customer->user_id ? 'Ubah' : 'Aktifkan akun' }} →</a>
                                @endcan
                            </td>
                    </tr>@empty<tr>
                            <td colspan="5" class="empty">Belum ada nasabah yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $customers->links() }}</div>
    </section>
@endsection
