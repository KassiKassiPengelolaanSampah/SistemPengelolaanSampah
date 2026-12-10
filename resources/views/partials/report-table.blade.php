<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Bank penerima</th>
                <th>Setoran</th>
                <th class="number">Organik (kg)</th>
                <th class="number">Anorganik (kg)</th>
                <th class="number">Residu (kg)</th>
                <th class="number">Diterima (kg)</th>
                <th class="number">Diangkut (kg)</th>
                <th class="number">Nilai sampah</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    <td><strong>{{ $row['bank']->name }}</strong><small>{{ $row['bank']->code }}</small></td>
                    <td>{{ $row['count'] }}</td>
                    @foreach (['organik', 'anorganik', 'residu', 'weight', 'transported'] as $field)
                        <td class="number">{{ number_format((float) $row[$field], 3, ',', '.') }}</td>
                    @endforeach
                    <td class="number">
                        Rp {{ number_format((float) $row['amount'], 2, ',', '.') }}</td>
            </tr>@empty<tr>
                    <td colspan="8" class="empty">Belum ada bank yang ditugaskan. Hubungi Kelurahan untuk
                        penugasan.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th>Total</th>
                <th>{{ $rows->sum('count') }}</th>
                @foreach (['organik', 'anorganik', 'residu', 'weight', 'transported'] as $field)
                    <th class="number">{{ number_format($rows->sum($field), 3, ',', '.') }}</th>
                @endforeach
                <th class="number">Rp {{ number_format($rows->sum('amount'), 2, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>
</div>
