<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Setoran / tanggal</th>
                <th>Nasabah</th>
                <th>Bank penerima</th>
                <th>Pembayaran</th>
                <th class="number">Diterima (kg)</th>
                <th class="number">Nilai sampah</th>
                <th class="actions-column">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($deposits as $deposit)
                <tr>
                    <td><strong>#{{ str_pad($deposit->id, 6, '0', STR_PAD_LEFT) }}</strong><small>{{ $deposit->deposited_at->format('d/m/Y') }}</small>
                    </td>
                    <td>
                        {{ $deposit->customer->name }}
                        @if (($showCustomerOrigin ?? false) && $deposit->customer->bank_id !== $deposit->bank_id)
                            <small>Asal {{ $deposit->customer->bank->name }}</small>
                        @endif
                    </td>
                    <td>{{ $deposit->bank->name }}</td>
                    <td>{{ $deposit->metode_pembayaran ? ucfirst($deposit->metode_pembayaran) : '—' }}</td>
                    <td class="number">{{ number_format((float) $deposit->total_weight, 3, ',', '.') }}</td>
                    <td class="number">Rp {{ number_format((float) $deposit->total_amount, 2, ',', '.') }}</td>
                    <td><a class="text-link" href="{{ route('deposits.show', $deposit) }}">Detail →</a></td>
            </tr>@empty<tr>
                    <td colspan="7" class="empty">Belum ada setoran untuk ditampilkan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
