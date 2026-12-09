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
    <form class="filter-bar" method="get"><label>Bulan<input type="month" name="month"
                value="{{ request('month') }}"></label><label>Bank penerima<select name="bank_id">
                <option value="">Semua bank dalam akses</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" @selected(request('bank_id') == $bank->id)>{{ $bank->name }}</option>
                @endforeach
            </select></label><button class="button button-secondary">Tampilkan</button><a class="text-link"
            href="{{ route('deposits.index') }}">Reset</a></form>
    <section class="panel">@include('partials.deposit-table')<div class="pagination">{{ $deposits->links() }}</div>
    </section>
@endsection
