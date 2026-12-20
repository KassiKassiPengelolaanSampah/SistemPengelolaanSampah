@php
    $weights = ['organik' => 'Organik', 'plastik' => 'Plastik', 'non_plastik' => 'Nonplastik', 'residu' => 'Residu', 'weight' => 'Total Berat'];
    if (!auth()->user()->isResident()) {
        $weights['disposed'] = 'Residu ke TPA';
    }
    $money = ['cash' => 'Dibayar Tunai (Rp)', 'saved' => 'Masuk Tabungan (Rp)', 'amount' => 'Total Nilai Setoran (Rp)', 'withdrawn' => 'Pencairan'];
@endphp
<div class="table-wrap">
    <table>
        <thead><tr>
            <th>{{ ($byMonth ?? false) ? 'Bulan' : 'Bank penerima' }}</th><th class="number">Jumlah Transaksi</th>
            @foreach ($weights as $label)<th class="number">{{ $label }} (kg)</th>@endforeach
            @foreach ($money as $label)<th class="number">{{ $label }}</th>@endforeach
        </tr></thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @if ($byMonth ?? false)
                        <td><strong>{{ Carbon\CarbonImmutable::createFromFormat('!Y-m', $row['month'])->locale('id')->translatedFormat('F Y') }}</strong></td>
                    @else
                        <td><strong>{{ $row['bank']->name }}</strong><small>{{ $row['bank']->code }}</small></td>
                    @endif
                    <td class="number">{{ $row['count'] }}</td>
                    @foreach ($weights as $key => $label)
                        <td class="number">{{ number_format((float) $row[$key], 3, ',', '.') }}</td>
                    @endforeach
                    @foreach ($money as $key => $label)
                        <td class="number">Rp {{ number_format((float) $row[$key], 2, ',', '.') }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ 2 + count($weights) + count($money) }}" class="empty">Belum ada data bank penerima.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr>
            <th>Total</th><th class="number">{{ $rows->sum('count') }}</th>
            @foreach ($weights as $key => $label)
                <th class="number">{{ number_format($rows->sum($key), 3, ',', '.') }}</th>
            @endforeach
            @foreach ($money as $key => $label)
                <th class="number">Rp {{ number_format($rows->sum($key), 2, ',', '.') }}</th>
            @endforeach
        </tr></tfoot>
    </table>
</div>
