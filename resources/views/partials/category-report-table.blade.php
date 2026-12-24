<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th scope="col">Kategori sampah</th>
                <th scope="col" class="number">Jumlah Transaksi</th>
                <th scope="col" class="number">Total Berat (kg)</th>
                <th scope="col" class="number">Dibayar Tunai (Rp)</th>
                <th scope="col" class="number">Masuk Tabungan (Rp)</th>
                <th scope="col" class="number">Total Nilai Setoran (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($categoryRows as $category)
                <tr>
                    <th scope="row">
                        <span class="report-category-label">
                            <i style="background: var(--slice-{{ $category['tone'] }})" aria-hidden="true"></i>
                            {{ $category['label'] }}
                        </span>
                    </th>
                    <td class="number">{{ number_format($category['count'], 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($category['weight'], 3, ',', '.') }}</td>
                    @foreach (['cash', 'saved', 'amount'] as $key)
                        <td class="number">Rp {{ number_format($category[$key], 2, ',', '.') }}</td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th scope="row">Total</th>
                <td class="number">{{ number_format($rows->sum('count'), 0, ',', '.') }}</td>
                <td class="number">{{ number_format($rows->sum('weight'), 3, ',', '.') }}</td>
                @foreach (['cash', 'saved', 'amount'] as $key)
                    <td class="number">Rp {{ number_format($rows->sum($key), 2, ',', '.') }}</td>
                @endforeach
            </tr>
        </tfoot>
    </table>
</div>
<dl class="report-period-totals" aria-label="Ringkasan periode">
    @unless ($resident)
        <div>
            <dt>Residu ke TPA</dt>
            <dd>{{ number_format($rows->sum('disposed'), 3, ',', '.') }} kg</dd>
        </div>
    @endunless
    <div>
        <dt>Pencairan tabungan</dt>
        <dd>Rp {{ number_format($rows->sum('withdrawn'), 2, ',', '.') }}</dd>
    </div>
</dl>
