@php
    $formatKg = static fn (float $kg): string => rtrim(rtrim(number_format($kg, 3, ',', '.'), '0'), ',');
    $rupiah = static fn (float $value): string => 'Rp '.number_format($value, 2, ',', '.');
    $weight = (float) $rows->sum('weight');
    $cards = [
        ['Total nasabah', $bank->customers_count, 'Terdaftar saat ini', 'people', 'customers'],
        ['Transaksi setoran', $rows->sum('count'), 'Setoran selesai', 'box', 'deposits'],
        ['Total berat', $formatKg($weight).' kg', 'Semua kategori', 'report', 'deposits'],
        ['Nilai setoran', $rupiah($rows->sum('amount')), 'Tunai dan tabungan', 'tag', 'reports'],
        ['Saldo tabungan', $rupiah($balance), 'Hingga akhir periode', 'wallet', 'savings'],
    ];
    $composition = [
        ['Organik', (float) $rows->sum('organik'), 'organic'],
        ['Plastik', (float) $rows->sum('plastik'), 'inorganic'],
        ['Nonplastik', (float) $rows->sum('non_plastik'), 'paper'],
        ['Residu', (float) $rows->sum('residu'), 'residue'],
    ];
    $scale = ['date' => 'jam', 'month' => 'hari', 'year' => 'bulan'][$period];
@endphp

<div class="db-metrics bank-totals">
    @foreach ($cards as [$label, $value, $note, $icon, $destination])
        <a class="db-metric {{ $loop->first ? 'db-metric-accent' : '' }}" data-card-hover href="{{ $detailUrl($destination) }}">
            <span class="db-metric-icon"><x-workspace-icon :name="$icon" /></span>
            <span class="db-metric-label">{{ $label }}</span>
            <strong>{{ $value }}</strong>
            <small>{{ $note }}</small>
            <x-workspace-icon class="db-metric-arrow" name="arrow" />
        </a>
    @endforeach
</div>

<div class="district-charts">
    <section class="db-card bank-trend" data-db-tabs aria-labelledby="trend-title">
        <div class="db-card-heading">
            <h2 id="trend-title">Tren setoran</h2>
            <div class="db-tabs" data-db-tablist aria-label="Ukuran tren setoran">
                <button type="button" id="trend-weight-tab" data-db-tab="trend-weight">Berat (kg)</button>
                <button type="button" id="trend-count-tab" data-db-tab="trend-count">Transaksi</button>
            </div>
        </div>
        @foreach (['weight' => 'Berat (kg)', 'count' => 'Transaksi'] as $field => $label)
            @php
                $peak = $trend->max($field);
                $peakIndex = $trend->pluck($field)->search($peak);
                $step = $period === 'year' ? 1 : ($period === 'date' ? 3 : 4);
            @endphp
            <div id="trend-{{ $field }}" data-db-panel>
                <p class="db-chart-note">{{ $label }} per {{ $scale }} · {{ $periodLabel }}</p>
                @if ($trend->sum('count'))
                    <div class="bank-plot-scroll">
                        <div class="bank-plot" style="--bank-count: {{ $trend->count() }}">
                            @foreach ($trend as $point)
                                @php
                                    $value = $field === 'weight' ? $formatKg($point['weight']) : $point['count'];
                                    $height = $peak > 0 ? 100 * $point[$field] / $peak : 0;
                                    $caption = $point['label'].' · '.$formatKg($point['weight']).' kg · '.$point['count'].' transaksi';
                                    $target = match ($period) {
                                        'year' => ['month' => $start->addMonths($loop->index)->format('Y-m')],
                                        'month' => ['date' => $start->addDays($loop->index)->format('Y-m-d')],
                                        'date' => ['tab' => 'deposits', ...$filters],
                                    };
                                @endphp
                                <a class="bank-column" href="{{ route('banks.show', ['bank' => $bank, ...$target]) }}"
                                    aria-label="{{ $caption }}">
                                    <span class="bank-stick" style="--bar-height: {{ $height }}%">
                                        @if ($loop->index === $peakIndex && $peak > 0)
                                            <strong>{{ $value }}</strong>
                                        @endif
                                    </span>
                                    @if ($loop->index % $step === 0)
                                        <span class="bank-code">{{ $point['label'] }}</span>
                                    @endif
                                    <span class="bank-tooltip" aria-hidden="true">{{ $caption }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                    <p class="db-chart-note">{{ $period === 'date' ? 'Pilih batang untuk melihat setoran pada tanggal ini.' : 'Pilih batang untuk melihat periode yang lebih rinci.' }}</p>
                @else
                    <p class="db-empty">Belum ada setoran selesai pada periode ini.</p>
                @endif
            </div>
        @endforeach
    </section>
    @include('partials.category-donut')
</div>

<div class="db-metrics bank-categories">
    @foreach ($composition as [$label, $amount, $tone])
        <a class="db-metric" data-card-hover href="{{ $detailUrl('reports') }}">
            <span class="db-metric-label"><i style="background: var(--slice-{{ $tone }})" aria-hidden="true"></i>Total {{ strtolower($label) }}</span>
            <strong>{{ $formatKg($amount) }} <em>kg</em></strong>
            <x-workspace-icon class="db-metric-arrow" name="arrow" />
        </a>
    @endforeach
</div>
