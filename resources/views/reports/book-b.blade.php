@extends('layouts.app')
@section('title', 'Buku rekap anorganik')
@section('content')
    <div class="page-heading">
        <div>
            <h1>Buku rekap anorganik</h1>
            <p class="muted">Rincian sampah anorganik dari setoran yang sudah selesai.</p>
        </div>
        <a class="button book-export" data-book-export
            href="{{ route('book-b.export', ['month' => $month, ...request()->only('bank_id', 'type_id', 'search')]) }}">
            <span class="book-export-icon"><x-workspace-icon name="download" /></span>
            Unduh Excel
        </a>
    </div>

    <form class="filter-bar" method="get">
        <label>Periode
            <input type="month" name="month" value="{{ $month }}" required>
        </label>

        @include('partials.bank-filter')

        @if (auth()->user()->role === 'pengelola')
            <label>Jenis anorganik
                <input type="search" name="search" value="{{ request('search') }}" maxlength="100"
                    placeholder="Cari jenis, misalnya botol" data-book-search aria-controls="book-results">
            </label>
        @else
            <label>Jenis anorganik
                <select name="type_id">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $type)
                        <option value="{{ $type->id }}" @selected(request('type_id') == $type->id)>
                            {{ $type->name }}
                        </option>
                    @endforeach
                </select>
            </label>
        @endif

        <button class="button">Tampilkan</button>
    </form>

    <section class="panel" id="book-results" aria-live="polite">
        @include('partials.book-b-table')
        {{ $rows->links() }}
    </section>
@endsection
