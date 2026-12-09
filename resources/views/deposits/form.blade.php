@extends('layouts.app')
@section('title', 'Catat setoran')
@section('content')
    <div class="page-heading">
        <div><span class="eyebrow">MULAI DARI PEMILAHAN</span>
            <h1>Catat setoran baru</h1>
            <p class="muted">Satu setoran dapat berisi beberapa item timbangan.</p>
        </div>
    </div>
    @if ($banks->isEmpty() || $customers->isEmpty() || $types->isEmpty())
        <div class="notice">Pastikan penugasan bank, nasabah, dan jenis sampah telah tersedia sebelum mencatat
            setoran.</div>
    @endif
    <form class="form-stack" method="post" action="{{ route('deposits.store') }}" data-deposit-form>@csrf
        <section class="panel form-stack">
            <h2>01 · Informasi setoran</h2>
            <div class="form-grid">
                <label>Bank penerima<select name="bank_id" data-bank-select required>
                        <option value="">Pilih bank</option>
                        @foreach ($banks as $bank)
                            <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>{{ $bank->name }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>Nasabah<select name="customer_id" data-customer-select required>
                        <option value="">Pilih nasabah</option>
                        @foreach ($customers as $customer)
                            <option data-bank="{{ $customer->bank_id }}" value="{{ $customer->id }}"
                                @selected(old('customer_id') == $customer->id)>{{ $customer->name }} ·
                                NSB-{{ str_pad($customer->id, 5, '0', STR_PAD_LEFT) }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Tanggal penerimaan<input type="date" name="deposited_at"
                        value="{{ old('deposited_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}"
                        required></label>
            </div>
            <label>Catatan (opsional)
                <textarea name="notes" maxlength="2000">{{ old('notes') }}</textarea>
            </label>
        </section>
        <section class="panel">
            <div class="section-heading">
                <div>
                    <h2>02 · Detail timbangan</h2>
                    <p class="muted">Masukkan berat dalam kilogram, maksimal tiga angka desimal.</p>
                </div><button class="button button-secondary" type="button" data-add-item>+ Tambah item</button>
            </div>
            <div data-items>
                @foreach (old('items', [['waste_type_id' => '', 'weight_kg' => '']]) as $index => $item)
                    <div class="deposit-row" data-item-row><label>Jenis sampah<select
                                name="items[{{ $index }}][waste_type_id]" data-type-select required>
                                <option value="" data-price="0">Pilih item</option>
                                @foreach ($types as $type)
                                    <option value="{{ $type->id }}" data-price="{{ $type->price_per_kg }}"
                                        data-category="{{ $type->category }}" @selected(($item['waste_type_id'] ?? '') == $type->id)>
                                        {{ ucfirst($type->category) }} · {{ $type->name }} (Rp
                                        {{ number_format((float) $type->price_per_kg, 2, ',', '.') }}/kg)
                                    </option>
                                @endforeach
                            </select>
                        </label><label>Berat (kg)<input type="number"
                                name="items[{{ $index }}][weight_kg]" data-weight
                                value="{{ $item['weight_kg'] ?? '' }}" min="0.001" max="100000"
                                step="0.001" required></label>
                        <div class="row-subtotal"><small>Perkiraan nilai</small><output data-subtotal>Rp
                                0,00</output></div><button type="button" class="button button-quiet"
                            data-remove-item aria-label="Hapus item">Hapus</button>
                    </div>
                @endforeach
            </div>
            <div class="deposit-summary"><span>Perkiraan total nilai sampah</span><strong data-total>Rp
                    0,00</strong></div>
        </section>
        <div class="notice">Nilai akhir mengikuti harga saat setoran disimpan. Mekanisme tunai atau saldo belum
            ditetapkan. Setoran hanya untuk nasabah pada bank penerima.</div>
        <div class="actions"><button class="button" @disabled($banks->isEmpty() || $customers->isEmpty() || $types->isEmpty())>Simpan setoran</button><a
                class="button button-secondary" href="{{ route('deposits.index') }}">Kembali</a></div>
    </form>
@endsection
