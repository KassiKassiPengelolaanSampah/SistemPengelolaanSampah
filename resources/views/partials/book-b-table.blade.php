@php
    $showBank = auth()->user()->isKelurahan();
    $groups = $rows->getCollection()->groupBy(fn ($row) => implode('|', [
        $row->tanggal, $row->bank_sampah_id, $row->category, $row->item_key,
    ]));
@endphp
<div class="table-wrap">
    <table class="book-b-table">
        <thead>
            <tr>
                <th>Tanggal setoran</th>
                @if ($showBank)
                    <th>Bank penerima</th>
                @endif
                <th>Jenis</th>
                <th class="number">Berat (kg)</th>
                <th class="number">Harga per kg</th>
                <th class="number">Subtotal</th>
            </tr>
        </thead>
        @forelse ($groups as $group)
            <tbody>
                @foreach ($group as $row)
                    <tr>
                        <td>{{ $row->tanggal }}</td>
                        @if ($showBank)
                            <td>{{ $row->nama_bank_sampah }}</td>
                        @endif
                        @if ($loop->first)
                            <th scope="rowgroup" rowspan="{{ $group->count() }}">{{ App\Services\BookB::displayName($row->item_name) }}</th>
                        @endif
                        <td class="number">{{ number_format((float) $row->berat_kg, 3, ',', '.') }}</td>
                        <td class="number">
                            {{ $row->harga_per_kg === null ? '—' : 'Rp ' . number_format((float) $row->harga_per_kg, 2, ',', '.') }}
                        </td>
                        <td class="number">Rp {{ number_format((float) $row->subtotal, 2, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        @empty
            <tbody>
                <tr>
                    <td colspan="{{ $showBank ? 6 : 5 }}" class="empty">Tidak ada setoran untuk filter ini.</td>
                </tr>
            </tbody>
        @endforelse
    </table>
</div>
