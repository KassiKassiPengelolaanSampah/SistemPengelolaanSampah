@php
    $metrics = ['weight' => 'Berat (kg)', 'count' => 'Transaksi'];
    $formatKg = static fn (float $kg): string => rtrim(rtrim(number_format($kg, 3, ',', '.'), '0'), ',');
@endphp

<div class="district-charts">
    <section class="db-card" aria-labelledby="bank-chart-title" data-db-tabs data-card-hover>
        <div class="db-card-heading">
            <h2 id="bank-chart-title">Setoran per bank</h2>
            <div class="db-tabs" data-db-tablist aria-label="Ukuran setoran">
                @foreach ($metrics as $field => $title)
                    <button type="button" id="bank-{{ $field }}-tab" data-db-tab="bank-{{ $field }}">{{ $title }}</button>
                @endforeach
            </div>
        </div>
        @foreach ($metrics as $field => $title)
            <div id="bank-{{ $field }}" data-db-panel>
                <span class="sr-only">{{ $title }}</span>
                @if ($rows->sum('count') > 0)
                    @php
                        $maximum = (float) $rows->max($field);
                    @endphp
                    <div class="bank-plot-scroll">
                        <div class="bank-plot" style="--bank-count: {{ $rows->count() }}">
                            @foreach ($rows as $row)
                                @php
                                    $bank = $row['bank'];
                                    $height = $maximum > 0 ? 100 * $row[$field] / $maximum : 0;
                                    $value = $field === 'weight' ? $formatKg($row['weight']) : number_format($row['count'], 0, ',', '.');
                                    $summary = $bank->name.' · '.$formatKg($row['weight']).' kg · '.$row['count'].' transaksi';
                                @endphp
                                <a class="bank-column" href="{{ route('deposits.index', ['bank_id' => $bank->id, 'month' => $month]) }}"
                                    aria-label="Lihat setoran {{ $summary }}">
                                    <span class="bank-stick" style="--bar-height: {{ $height }}%">
                                        <strong>{{ $value }}</strong>
                                    </span>
                                    <span class="bank-code">{{ $bank->code ?: $bank->name }}</span>
                                    <span class="bank-tooltip" aria-hidden="true">{{ $summary }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <p class="db-chart-note">Pilih batang untuk melihat riwayat setoran bank.</p>
                @else
                    <p class="db-empty">Belum ada setoran selesai untuk pilihan ini pada {{ $periodLabel }}.</p>
                @endif
            </div>
        @endforeach
    </section>

    @include('partials.category-donut')
</div>
