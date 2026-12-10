@extends('layouts.app')
@section('title', 'Buku A · Catat setoran')
@section('content')
    <div class="page-heading">
        <h1>Buku A · Catat setoran</h1>
    </div>
    <form class="form-stack" method="post" action="{{ route('deposits.store') }}" data-deposit-form
        data-price-url="{{ route('prices.lookup') }}">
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
                <label>Pembayaran
                    <select name="metode_pembayaran">
                        <option value="">Tanpa nilai jual</option>
                        <option value="tunai" @selected(old('metode_pembayaran') === 'tunai')>Tunai</option>
                        <option value="tabungan" @selected(old('metode_pembayaran') === 'tabungan')>Tabungan</option>
                    </select>
                </label>
            </div>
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
                        <label>Jenis sampah
                            <select name="items[{{ $index }}][waste_type_id]" data-type-select required>
                                <option value="">Pilih item</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}"
                                        data-valued="{{ (int) $type->bernilai_jual }}"
                                        @selected(($item['waste_type_id'] ?? null) == $type->id)>{{ $type->wasteCategory->nama_kategori }} ·
                                        {{ $type->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>Berat (kg) <input type="number" name="items[{{ $index }}][weight_kg]"
                                data-weight value="{{ $item['weight_kg'] ?? '' }}" min="0.001" max="100000"
                                step="0.001" required></label>
                        <div class="row-subtotal"><small>Perkiraan nilai</small><output data-subtotal></output>
                        </div>
                        <button type="button" class="button button-quiet" data-remove-item>Hapus</button>
                    </div>
                @endforeach
            </div>
            <div class="deposit-summary"><span>Perkiraan total nilai sampah</span><strong data-total
                    aria-live="polite"></strong></div>
        </section>
        <div class="notice">Pilih nasabah yang terdaftar di bank penerima. Untuk item bernilai jual, pilih tunai
            atau tabungan.</div>
        <div class="actions"><button class="button" @disabled($banks->isEmpty() || $customers->isEmpty())>Simpan setoran</button><a
                class="button button-secondary" href="{{ route('deposits.index') }}">Kembali</a></div>
    </form>
    @can('manage-catalog')
        <dialog class="panel form-panel" data-type-dialog>
            <form class="form-stack" method="post" action="{{ route('waste-types.store') }}" data-inline-type>
                @csrf
                <h2>Tambah jenis sampah</h2>
                <label>Nama jenis <input name="name" maxlength="100" required></label>
                <label>Kategori <select name="kategori_id" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->nama_kategori }}</option>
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
                <small>Untuk jenis bernilai jual, masukkan <a href="{{ route('prices.index') }}" target="_blank"
                        rel="noopener" class="text-link">harga per bank</a> sebelum menyimpan setoran.</small>
            </form>
        </dialog>
    @endcan
@endsection
