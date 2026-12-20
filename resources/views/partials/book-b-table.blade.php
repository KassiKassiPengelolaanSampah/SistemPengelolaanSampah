<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Tanggal setoran</th>
                <th>Bank penerima</th>
                <th>Jenis</th>
                <th class="number">Berat (kg)</th>
                <th class="number">Harga per kg</th>
                <th class="number">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>{{ $row->tanggal }}</td>
                    <td>{{ $row->nama_bank_sampah }}</td>
                    <td>{{ $row->item_name }}</td>
                    <td class="number">{{ number_format((float) $row->berat_kg, 3, ',', '.') }}</td>
                    <td class="number">
                        {{ $row->harga_per_kg === null ? '—' : 'Rp ' . number_format((float) $row->harga_per_kg, 2, ',', '.') }}
                    </td>
                    <td class="number">Rp {{ number_format((float) $row->subtotal, 2, ',', '.') }}</td>
                </tr>
            @empty <tr>
                    <td colspan="6" class="empty">Tidak ada setoran untuk filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
