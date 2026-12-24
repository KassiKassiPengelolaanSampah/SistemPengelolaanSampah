@extends('layouts.app')
@section('title', 'Buku catatan setoran')
@section('content')
    @php($receivingBank = $banks->count() === 1 ? $banks->first() : null)
    <div class="page-heading deposit-heading">
        <h1>Buku catatan setoran</h1>
        @if ($receivingBank)
            <span class="badge">Bank penerima · {{ $receivingBank->name }}</span>
        @endif
    </div>
    @if (!$receivingBank)
        <p class="notice">Hubungi Kelurahan untuk memastikan akun ini terhubung ke satu bank sampah.</p>
    @else
    <form class="form-stack" method="post" action="{{ route('deposits.store') }}" data-deposit-form
        data-customer-url="{{ route('customers.search') }}" data-bank-id="{{ $receivingBank->id }}">
        @csrf
        <input type="hidden" name="bank_id" value="{{ $receivingBank->id }}">
        <input type="hidden" name="request_key"
            value="{{ old('request_key', (string) Illuminate\Support\Str::uuid()) }}">
        <section class="panel form-stack deposit-info">
            <h2>Informasi setoran</h2>
            <div class="deposit-fields">
                <div class="customer-picker" data-customer-picker data-customers="{{ $customers->toJson() }}">
                    <label for="customer-search">Nama nasabah</label>
                    <input type="hidden" name="customer_id" value="{{ $selected['id'] ?? '' }}">
                    <input type="hidden" name="customer_token" value="{{ $selected['token'] ?? '' }}">
                    <div class="customer-search">
                        <x-workspace-icon name="search" />
                        <input type="text" id="customer-search" role="combobox" aria-expanded="false"
                            aria-controls="customer-options" aria-autocomplete="list" autocomplete="off"
                            value="{{ $selected['name'] ?? '' }}" placeholder="Cari nama nasabah" maxlength="255" required>
                    </div>
                    <div class="customer-menu" hidden>
                        <ul id="customer-options" role="listbox" aria-label="Daftar nasabah"></ul>
                        <p role="status" hidden></p>
                    </div>
                </div>
                <div class="customer-bank">
                    <label for="customer-bank">Bank sampah asal</label>
                    <div class="bank-display">
                        <x-workspace-icon name="bank" />
                        <input id="customer-bank" value="{{ $selected['bank'] ?? '' }}" readonly placeholder="Terisi otomatis">
                    </div>
                    <p id="bank-warning" role="status" @if (($selected['bankId'] ?? $receivingBank->id) === $receivingBank->id) hidden @endif>
                        Nasabah terdaftar di bank lain. Gunakan nomor induk yang sama untuk setoran ini.
                    </p>
                </div>
                <label>Tanggal penerimaan <input type="date" name="deposited_at"
                        value="{{ old('deposited_at', today()->toDateString()) }}"
                        max="{{ today()->toDateString() }}" required></label>
            </div>
            <label>Catatan (opsional)
                <textarea name="notes" rows="2" maxlength="2000">{{ old('notes') }}</textarea>
            </label>
        </section>
        <section class="panel deposit-details">
            <div class="section-heading">
                <h2>Detail timbangan</h2>
                <button class="button button-secondary" type="button" data-add-item>
                    <x-workspace-icon name="plus" />Tambah item
                </button>
            </div>
            <div data-items data-item-names="{{ json_encode($itemNames) }}" data-common-names="{{ json_encode($commonNames) }}">
                @foreach ((array) old('items', [[]]) ?: [[]] as $index => $item)
                    <div class="deposit-row" data-item-row>
                        <label>Kategori
                            <select name="items[{{ $index }}][category_id]" data-item-category required>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" data-code="{{ $category->kode }}" @selected(($item['category_id'] ?? '') == $category->id)>{{ $category->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="type-field">Jenis sampah
                            <input type="text" name="items[{{ $index }}][item_name]" value="{{ $item['item_name'] ?? '' }}" autocomplete="off" data-item-name
                                placeholder="Ketik jenis sampah" maxlength="100" required>
                        </label>
                        <label>Berat (kg) <input type="number" name="items[{{ $index }}][weight_kg]"
                                data-weight value="{{ $item['weight_kg'] ?? '' }}" min="0.001" max="100000"
                                placeholder="0,000" step="0.001" required></label>
                        <label>Harga per kg (Rp)
                            <input type="number" name="items[{{ $index }}][price_per_kg]" data-price
                                value="{{ $item['price_per_kg'] ?? '' }}" min="0" max="9999999" step="0.01"
                                placeholder="0" required>
                        </label>
                        <button type="button" class="remove-item" data-remove-item>
                            <x-workspace-icon name="trash" />Hapus
                        </button>
                        <div class="item-suggestion" data-item-suggestion role="status" hidden>
                            <span>Maksudnya <strong data-suggested-name></strong>?</span>
                            <button type="button" data-accept-name>Gunakan saran</button>
                            <button type="button" data-keep-name>Tetap pakai input saya</button>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="deposit-summary">
                <label data-payment hidden>Pembayaran
                    <select name="metode_pembayaran">
                        <option value="">Pilih pembayaran</option>
                        <option value="tunai" @selected(old('metode_pembayaran') === 'tunai')>Tunai</option>
                        <option value="tabungan" @selected(old('metode_pembayaran') === 'tabungan')>Tabungan</option>
                    </select>
                    <small>Saldo dari setoran ini hanya bisa dicairkan di {{ $receivingBank->name }} jika ditabung.</small>
                </label>
                <div>Total nilai sampah<strong data-total aria-live="polite"></strong></div>
            </div>
        </section>
        <label class="notice sorted-confirm"><input type="checkbox" name="sorted" value="1" @checked(old('sorted')) required> Saya sudah memeriksa bahwa sampah dipilah per jenis.</label>
        <div class="actions"><button class="button">Simpan setoran</button><a
                class="button button-secondary" href="{{ route('deposits.index') }}">Kembali</a></div>
    </form>
    @endif
@endsection
