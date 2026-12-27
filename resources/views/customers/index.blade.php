@extends('layouts.app')
@section('title', 'Nasabah')
@section('content')
    @php($canManageCustomers = auth()->user()->can('create', App\Models\Customer::class))
    <div class="page-heading customer-heading">
        <div><span class="eyebrow">WARGA YANG BERGERAK BERSAMA</span>
            <h1>Nasabah bank sampah</h1>
            <p class="muted">Daftar nasabah dalam bank yang dapat Anda akses.</p>
        </div>
        @if ($canManageCustomers)
            <a class="button" href="{{ route('customers.create') }}">+ Daftarkan nasabah</a>
        @endif
    </div>
    <form class="filter-bar customer-filters" method="get" action="{{ route('customers.index') }}">
        <label>Cari nama
            <input name="search" value="{{ $filters['search'] ?? '' }}" maxlength="100" placeholder="Nama nasabah">
        </label>
        @foreach ($areaFields as $field => $label)
            @continue($field === 'rw' && $canManageCustomers)
            <label>{{ $label }}
                <select name="{{ $field }}">
                    <option value="">Semua {{ $label }}</option>
                    @foreach ($areaOptions[$field] as $option)
                        <option value="{{ $option }}" @selected(isset($filters[$field]) && (int) $filters[$field] === $option)>{{ $option }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        @include('partials.bank-filter', ['bankFilterLabel' => 'Bank terdaftar'])
        <div class="actions">
            <button class="button" type="submit">Tampilkan</button>
            @if (request()->anyFilled(['search', 'rw', 'rt', 'bank_id']))
                <a class="button button-secondary" href="{{ route('customers.index') }}">Reset filter</a>
            @endif
        </div>
    </form>
    <section class="panel customer-list">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nasabah</th>
                        <th>Bank terdaftar</th>
                        <th>Alamat</th>
                        <th>Kontak</th>
                        @if ($canManageCustomers)
                            <th class="actions-column">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr>
                            <td><strong>{{ $customer->name }}</strong><small>{{ $customer->no_induk }}</small>
                                @if ($customer->account?->login_disabled_at)
                                    <small>Akun nonaktif</small>
                                @endif
                            </td>
                            <td data-label="Bank terdaftar">{{ $customer->bank->name }}</td>
                            <td data-label="Alamat">{{ $customer->address }}<small>RT {{ $customer->rt ?: '—' }} / RW
                                    {{ $customer->rw ?: '—' }}</small></td>
                            <td data-label="Kontak">{{ $customer->phone ?: '—' }}</td>
                            @if ($canManageCustomers)
                                <td>
                                    @can('update', $customer)
                                        <a class="button button-secondary customer-edit" href="{{ route('customers.edit', $customer) }}"
                                            title="Ubah nasabah" aria-label="Ubah {{ $customer->name }}">
                                            <x-workspace-icon name="edit" />
                                        </a>
                                    @endcan
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageCustomers ? 5 : 4 }}" class="empty">Belum ada nasabah yang sesuai.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination">{{ $customers->links() }}</div>
    </section>
@endsection
