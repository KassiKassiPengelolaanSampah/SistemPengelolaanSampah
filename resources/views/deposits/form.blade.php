@extends('layouts.app')
@section('title', 'Buku A · Catat setoran')
@section('content')
    <div class="page-heading">
        <h1>Buku A · Catat setoran</h1>
    </div>
    <form class="form-stack" method="post" action="{{ route('deposits.store') }}" data-deposit-form
        data-customer-url="{{ route('customers.lookup') }}" data-price-url="{{ route('prices.lookup') }}">
        @csrf
        <input type="hidden" name="request_key"
            value="{{ old('request_key', (string) Illuminate\Support\Str::uuid()) }}">
        <section class="panel form-stack">
            <h2>Informasi setoran</h2>
            <div class="form-grid">
                <label>Bank penerima
                    <select name="bank_id" data-bank-select required>
                        <option value="">Pilih bank</option>
                        @foreach ($banks as $bank)
                            <option value="{{ $bank->id }}" @selected(old('bank_id', $banks->count() === 1 ? $bank->id : null) == $bank->id)>{{ $bank->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Nasabah
                    <select name="customer_id" data-customer-select required>
                        <option value="">Pilih nasabah</option>
                        @foreach ($customers as $customer)
                            <option data-bank="{{ $customer->bank_id }}" value="{{ $customer->id }}"
                                @selected(old('customer_id') == $customer->id)>{{ $customer->name }} · {{ $customer->no_induk }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Tanggal penerimaan <input type="date" name="deposited_at"
                        value="{{ old('deposited_at', today()->toDateString()) }}"
                        max="{{ today()->toDateString() }}" required></label>
                <label data-payment>Pembayaran
                    <select name="metode_pembayaran">
                        <option value="">Pilih pembayaran</option>
                        <option value="tunai" @selected(old('metode_pembayaran') === 'tunai')>Tunai</option>
                        <option value="tabungan" @selected(old('metode_pembayaran') === 'tabungan')>Tabungan</option>
                    </select>
                </label>
            </div>
            <details data-external>
                <summary>Nasabah dari bank lain</summary>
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
                <textarea name="notes" maxlength="2000">{{ old('notes') }}</textarea>
            </label>
        </section>
        <section class="panel">
            <div class="section-heading">
                <h2>Detail timbangan</h2>
                <div class="actions">
                    <button class="button button-secondary" type="button" data-add-item>Tambah item</button>
                    @can('manage-catalog')
                        <button class="button button-secondary" type="button" data-create-type>Jenis baru</button>
                    @endcan
                </div>
            </div>
            <div data-items>
                @foreach ((array) old('items', [[]]) ?: [[]] as $index => $item)
                    <div class="deposit-row" data-item-row>
                        <label>Kategori
                            <select data-category required>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->kode }}" @selected($types->firstWhere('id', $item['waste_type_id'] ?? null)?->kategori_id === $category->id)>{{ $category->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Jenis sampah
                            <select name="items[{{ $index }}][waste_type_id]" data-type-select required>
                                <option value="">Pilih item</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}"
                                        data-type-bank="{{ $type->bank_sampah_id }}" data-category-code="{{ $type->category }}" data-valued="{{ (int) $type->bernilai_jual }}"
                                        @selected(($item['waste_type_id'] ?? null) == $type->id)>{{ $type->wasteCategory->nama_kategori }} ·
                                        {{ $type->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Berat (kg) <input type="number" name="items[{{ $index }}][weight_kg]"
                                data-weight value="{{ $item['weight_kg'] ?? '' }}" min="0.001" max="100000"
                                step="0.001" required></label>
                        <div class="row-subtotal"><small data-caption>Perkiraan nilai</small><output data-subtotal></output>
                        </div>
                        <button type="button" class="button button-quiet" data-remove-item>Hapus</button>
                    </div>
                @endforeach
            </div>
            <p data-missing-price hidden>
                @can('manage-master')
                    <a class="text-link" href="{{ route('prices.index') }}" target="_blank" rel="noopener">Atur harga per kg untuk tanggal setoran ini ↗</a>
                @else
                    Hubungi admin sistem untuk mengatur harga per kg pada tanggal setoran ini.
                @endcan
            </p>
            <div class="deposit-summary"><span>Perkiraan total nilai sampah</span><strong data-total
                    aria-live="polite"></strong></div>
        </section>
        <label class="notice sorted-confirm"><input type="checkbox" name="sorted" value="1" @checked(old('sorted')) required> Saya sudah memeriksa bahwa sampah dipilah per jenis.</label>
        <div class="actions"><button class="button" @disabled($banks->isEmpty())>Simpan setoran</button><a
                class="button button-secondary" href="{{ route('deposits.index') }}">Kembali</a></div>
    </form>
    @can('manage-catalog')
        <dialog class="panel form-panel" data-type-dialog>
            <form class="form-stack" method="post" action="{{ route('waste-types.store') }}" data-inline-type>
                @csrf
                <h2>Tambah jenis sampah</h2>
                <input type="hidden" name="bank_sampah_id">
                <label>Nama jenis <input name="name" maxlength="100" required></label>
                <label>Kategori <select name="kategori_id" required>
                        @foreach ($categories as $category)
                            <option data-code="{{ $category->kode }}" value="{{ $category->id }}">{{ $category->nama_kategori }}</option>
                        @endforeach
                    </select></label>
                <label>Nilai jual <select name="bernilai_jual">
                        <option value="0">Tanpa nilai jual</option>
                        <option value="1">Bernilai jual (plastik/nonplastik)</option>
                    </select></label>
                <input type="hidden" name="is_active" value="1">
                <p role="alert" data-type-feedback></p>
                <div class="actions"><button class="button">Simpan dan pilih</button><button type="button"
                        class="button button-secondary" data-close-type>Batal</button></div>
                <small>Untuk jenis bernilai jual, pastikan admin sistem sudah mengatur harga sebelum menyimpan setoran.</small>
            </form>
        </dialog>
    @endcan
@endsection
