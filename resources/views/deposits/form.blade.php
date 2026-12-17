@extends('layouts.app')
@section('title', 'Buku catatan setoran')
@section('content')
    <div class="page-heading">
        <h1>Buku catatan setoran</h1>
    </div>
    <form class="form-stack" method="post" action="{{ route('deposits.store') }}" data-deposit-form
        data-customer-url="{{ route('customers.lookup') }}" data-price-url="{{ route('prices.lookup') }}">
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
                        <button type="button" aria-label="Tampilkan daftar nasabah" aria-controls="customer-options"
                            tabindex="-1" data-customer-toggle><x-workspace-icon name="next" /></button>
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
            <div hidden data-type-catalog>
                @foreach ($types as $type)
                    <span data-id="{{ $type->id }}" data-bank="{{ $type->bank_sampah_id }}"
                        data-category="{{ $type->category }}" data-valued="{{ (int) $type->bernilai_jual }}">{{ $type->name }}</span>
                @endforeach
            </div>
            <div data-items>
                @foreach ((array) old('items', [[]]) ?: [[]] as $index => $item)
                    @php($selectedType = $types->firstWhere('id', $item['waste_type_id'] ?? null))
                    <div class="deposit-row" data-item-row>
                        <label>Kategori
                            <select data-category required>
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->kode }}" @selected($selectedType?->kategori_id === $category->id)>{{ $category->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="type-field">Jenis sampah
                            <input type="text" data-type-name value="{{ $selectedType?->name }}" autocomplete="off"
                                placeholder="Ketik jenis sampah" maxlength="100" required>
                            <input type="hidden" name="items[{{ $index }}][waste_type_id]" data-type-id value="{{ $selectedType?->id }}">
                        </label>
                        <label>Berat (kg) <input type="number" name="items[{{ $index }}][weight_kg]"
                                data-weight value="{{ $item['weight_kg'] ?? '' }}" min="0.001" max="100000"
                                placeholder="0,000" step="0.001" required></label>
                        <div class="row-subtotal"><small data-caption>Perkiraan nilai</small><output data-subtotal></output>
                        </div>
                        <button type="button" class="remove-item" data-remove-item>
                            <x-workspace-icon name="trash" />Hapus
                        </button>
                        <div class="type-hints" data-type-hints hidden>
                            <span data-matches></span>
                            @can('manage-catalog')
                                <button type="button" class="text-link" data-create-type>Daftarkan jenis baru</button>
                            @endcan
                        </div>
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
            <div class="deposit-summary">
                <label data-payment hidden>Pembayaran
                    <select name="metode_pembayaran">
                        <option value="">Pilih pembayaran</option>
                        <option value="tunai" @selected(old('metode_pembayaran') === 'tunai')>Tunai</option>
                        <option value="tabungan" @selected(old('metode_pembayaran') === 'tabungan')>Tabungan</option>
                    </select>
                </label>
                <div>Perkiraan total nilai sampah<strong data-total aria-live="polite"></strong></div>
            </div>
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
