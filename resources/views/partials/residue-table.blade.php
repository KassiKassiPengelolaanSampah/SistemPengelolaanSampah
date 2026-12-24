<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Bank sampah</th>
                <th>Jenis residu</th>
                <th class="number">Berat (kg)</th>
                <th>TPA tujuan</th>
                <th>Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $record)
                <tr>
                    <td>{{ $record->tanggal }}</td>
                    <td>{{ $record->nama_bank_sampah }}</td>
                    <td><span class="badge">{{ $record->nama_jenis ?? 'Residu' }}</span></td>
                    <td class="number">{{ number_format($record->berat_kg, 3, ',', '.') }}</td>
                    <td>{{ $record->tujuan }}</td>
                    <td>{{ $record->keterangan ?? '—' }}</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="6">Belum ada pembuangan residu ke TPA.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
