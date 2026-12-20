@extends('layouts.app')
@section('title', 'Riwayat setoran')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">CATATAN YANG BERMAKNA</span>
            <h1>Riwayat setoran</h1>
            <p class="muted">Berat dan nilai sampah yang diterima bank.</p>
        </div>
        @can('create', App\Models\Deposit::class)
            <a class="button" href="{{ route('deposits.create') }}">+ Catat setoran</a>
        @endcan
    </div>
    <form class="filter-bar" method="get">
        <label>Bulan
            <input type="month" name="month" value="{{ request('month') }}">
        </label>
        @include('partials.bank-filter')
        @if ($isManager)
            <label>Asal nasabah
                <select name="customer_origin">
                    <option value="">Semua nasabah</option>
                    <option value="internal" @selected(request('customer_origin') === 'internal')>Nasabah bank sendiri</option>
                    <option value="external" @selected(request('customer_origin') === 'external')>Nasabah bank lain</option>
                </select>
            </label>
        @endif
        <div class="deposit-filter-actions">
            <button class="button" type="submit">Tampilkan</button>
            @if (request()->filled('month') || request()->filled('bank_id') || ($isManager && request()->filled('customer_origin')))
                <a class="button button-secondary deposit-filter-reset" href="{{ route('deposits.index') }}" aria-label="Reset filter">
                    <span aria-hidden="true">↺</span>Reset</a>
            @endif
        </div>
    </form>
    <section class="panel">
        @include('partials.deposit-table', ['showCustomerOrigin' => $isManager])
        <div class="pagination">{{ $deposits->links() }}</div>
    </section>
@endsection
