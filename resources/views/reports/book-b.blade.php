@extends('layouts.app')
@section('title', 'Buku rekap anorganik')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Buku rekap anorganik</h1>
            <p class="muted">Rincian sampah anorganik dari setoran yang sudah selesai.</p>
        </div>
        <a class="button"
            href="{{ route('book-b.export', array_filter(['month' => $month, 'bank_id' => request('bank_id'), 'type_id' => request('type_id')])) }}">Unduh Excel ↓</a>
    </div>
    <form class="filter-bar" method="get">
        <label>Periode <input type="month" name="month" value="{{ $month }}" required></label>
        <label>Bank penerima <select name="bank_id">
                <option value="">Semua bank dalam akses</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}" @selected(request('bank_id') == $bank->id)>{{ $bank->name }}</option>
                @endforeach
            </select></label>
        <label>Jenis anorganik <select name="type_id">
                <option value="">Semua jenis</option>
                @foreach ($types as $type)
                    <option value="{{ $type->id }}" @selected(request('type_id') == $type->id)>{{ $type->name }}</option>
                @endforeach
            </select></label>
        <button class="button">Tampilkan</button>
    </form>
    <section class="panel">
        @include('partials.book-b-table'){{ $rows->links() }}
    </section>
@endsection
