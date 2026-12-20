@extends('layouts.app')
@section('title', 'Buku catatan setoran')
@section('content')
    <div class="page-heading">
        <h1>Buku catatan setoran</h1>
    </div>
    <form class="form-stack" method="post" action="{{ route('deposits.store') }}" data-deposit-form
        data-customer-url="{{ route('customers.lookup') }}">
        @csrf
        <input type="hidden" name="request_key"
            value="{{ old('request_key', (string) Illuminate\Support\Str::uuid()) }}">
        <section class="panel form-stack deposit-info">
            <h2>Informasi setoran</h2>
            <div class="deposit-fields">
                <label>Bank penerima
                    <select name="bank_id" data-bank-select required>
                        <option value="">Pilih bank</option>
                        @foreach ($banks as $bank)
                            <option value="{{ $bank->id }}" @selected(old('bank_id', $banks->count() === 1 ? $bank->id : null) == $bank->id)>{{ $bank->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <div class="customer-picker" data-customer-picker>
                    <label for="customer-search">Nasabah</label>
                    <input type="hidden" name="customer_id" value="{{ old('customer_id') }}">
                    <div class="customer-search">
                        <x-workspace-icon name="search" />
                        <input type="text" id="customer-search" role="combobox" aria-expanded="false"
                            aria-controls="customer-options" aria-autocomplete="list" autocomplete="off"
                            placeholder="Cari nama atau nomor induk" required>
                    </div>
                    <div class="customer-menu" hidden>
                        <ul id="customer-options" role="listbox" aria-label="Daftar nasabah">
                            @foreach ($customers as $customer)
                                <li role="option" id="customer-{{ $customer->id }}" data-bank="{{ $customer->bank_id }}"
                                    data-id="{{ $customer->id }}" aria-selected="false">
                                    <span>{{ $customer->name }}</span><small>{{ $customer->no_induk }}</small>
                                </li>
                            @endforeach
                        </ul>
                        <p role="status" hidden>Nasabah tidak ditemukan di bank ini.</p>
                    </div>
                </div>
                <label>Tanggal penerimaan <input type="date" name="deposited_at"
                        value="{{ old('deposited_at', today()->toDateString()) }}"
                        max="{{ today()->toDateString() }}" required></label>
            </div>
            <details data-external>
                <summary class="button button-secondary">Cari nasabah dari bank lain <x-workspace-icon name="next" /></summary>
                <p class="muted">Gunakan nomor induk dan nomor HP yang sudah terdaftar untuk setoran lintas bank.</p>
                <div class="form-grid">
                    <label>Nomor induk nasabah<input name="customer_number" maxlength="50" autocomplete="off"></label>
                    <label>Nomor HP terdaftar<input name="customer_phone" type="tel" maxlength="25" autocomplete="off"></label>
                </div>
                <div class="actions">
                    <button class="button button-secondary" type="button" data-find-customer>Cari dan pilih nasabah</button>
                    <output data-customer-result aria-live="polite"></output>
                </div>
            </details>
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
            <div data-items>
                @foreach ((array) old('items', [[]]) ?: [[]] as $index => $item)
                    <div class="deposit-row" data-item-row>
                        <label>Kategori
                            <select name="items[{{ $index }}][category_id]" required>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(($item['category_id'] ?? '') == $category->id)>{{ $category->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="type-field">Jenis sampah
                            <input type="text" name="items[{{ $index }}][item_name]" value="{{ $item['item_name'] ?? '' }}" autocomplete="off"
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
                </label>
                <div>Total nilai sampah<strong data-total aria-live="polite"></strong></div>
            </div>
        </section>
        <label class="notice sorted-confirm"><input type="checkbox" name="sorted" value="1" @checked(old('sorted')) required> Saya sudah memeriksa bahwa sampah dipilah per jenis.</label>
        <div class="actions"><button class="button" @disabled($banks->isEmpty())>Simpan setoran</button><a
                class="button button-secondary" href="{{ route('deposits.index') }}">Kembali</a></div>
    </form>
@endsection
