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
        <label>Bulan<input type="month" name="month"
                value="{{ request('month') }}"></label>
        @include('partials.bank-filter')
        <div class="actions">
            <button class="button">Tampilkan</button>
            @if (request()->filled('month') || request()->filled('bank_id'))
                <a class="button button-secondary" href="{{ route('deposits.index') }}">Reset</a>
            @endif
        </div>
    </form>
    <section class="panel">@include('partials.deposit-table')<div class="pagination">{{ $deposits->links() }}</div>
    </section>
@endsection
