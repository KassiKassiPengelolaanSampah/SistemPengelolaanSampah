@extends('layouts.app')
@section('title', 'Kompos & residu TPA')
@section('content')
    <div class="page-heading"><h1>Kompos & residu TPA</h1></div>
    @if(auth()->user()->role === 'pengelola')
        <form class="panel form-stack" method="post" action="{{ route('processing.store') }}" data-processing>
            @csrf
            <div class="form-grid">
                <label>Bank sampah<select name="bank_id" required>
                    @foreach($banks as $bank)
                        <option value="{{ $bank->id }}" @selected(old('bank_id') == $bank->id)>{{ $bank->name }}</option>
                    @endforeach
                </select></label>
                <label>Tanggal<input type="date" name="date" value="{{ old('date', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></label>
                <label>Kegiatan<select name="process">
                    <option value="kompos">Organik → pupuk kompos</option>
                    <option value="tpa" @selected(old('process') === 'tpa')>Residu → TPA</option>
                </select></label>
                <label>Jenis sampah<select name="type_id" required>
                    <option value="">Pilih jenis</option>
                    @foreach($types as $type)
                        <option value="{{ $type->id }}" data-process="{{ $type->category === 'organik' ? 'kompos' : 'tpa' }}" @selected(old('type_id') == $type->id)>{{ $type->name }}</option>
                    @endforeach
                </select></label>
                <label>Berat sampah (kg)<input type="number" name="weight" min="0.001" step="0.001" max="100000" value="{{ old('weight') }}" required></label>
                <label>Hasil kompos (kg)<input type="number" name="output" min="0.001" step="0.001" max="100000" value="{{ old('output') }}" required></label>
                <label><span data-destination-label>Penerima atau pemanfaatan kompos</span><input name="destination" maxlength="150" value="{{ old('destination') }}" required></label>
                <label>Catatan (opsional)<input name="notes" maxlength="2000" value="{{ old('notes') }}"></label>
            </div>
            <div class="actions">
                <button class="button" @disabled($banks->isEmpty() || $types->isEmpty())>Simpan kegiatan</button>
                <a class="text-link" href="{{ route('waste-types.create') }}">Tambah jenis sampah →</a>
            </div>
        </form>
    @endif
    <section class="panel">
        <div class="section-heading"><h2>Riwayat kegiatan</h2></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Tanggal</th><th>Bank</th><th>Kegiatan</th><th>Jenis</th><th class="number">Berat (kg)</th><th class="number">Kompos (kg)</th><th>Tujuan</th></tr></thead>
            <tbody>
            @forelse($records as $record)
                <tr>
                    <td>{{ $record->tanggal }}</td><td>{{ $record->nama_bank_sampah }}</td>
                    <td>{{ $record->proses === 'kompos' ? 'Pengomposan' : 'Residu ke TPA' }}</td>
                    <td>{{ $record->nama_jenis }}</td><td class="number">{{ number_format($record->berat_kg, 3, ',', '.') }}</td>
                    <td class="number">{{ $record->hasil_kompos_kg === null ? '—' : number_format($record->hasil_kompos_kg, 3, ',', '.') }}</td>
                    <td>{{ $record->tujuan }}<small>{{ $record->keterangan }}</small></td>
                </tr>
            @empty
                <tr><td class="empty" colspan="7">Belum ada kegiatan.</td></tr>
            @endforelse
            </tbody>
        </table></div>
        {{ $records->links() }}
    </section>
@endsection
