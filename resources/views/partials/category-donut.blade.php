@php
    $unclassified = round($weight - array_sum(array_column($composition, 1)), 3);
    if ($unclassified > 0) {
        $composition[] = ['Belum terinci', $unclassified, 'unknown'];
    }
    $slices = [];
    $percent = 0;
    foreach ($composition as [$label, $value, $tone]) {
        if ($value > 0 && $weight > 0) {
            $start = $percent;
            $percent += 100 * $value / $weight;
            $slices[] = "var(--slice-$tone) ".$start.'% '.$percent.'%';
        }
    }
@endphp
<section class="db-card district-composition" aria-labelledby="category-chart-title" data-card-hover>
    <h2 id="category-chart-title">Komposisi sampah</h2>
    <div class="district-donut" @if ($slices) style="background: conic-gradient({{ implode(', ', $slices) }})" @endif>
        <div><strong>{{ $formatKg($weight) }}</strong><span>kg diterima</span></div>
    </div>
    <ul class="district-legend">
        @foreach ($composition as [$label, $value, $tone])
            <li>
                <i style="background: var(--slice-{{ $tone }})" aria-hidden="true"></i>
                <span>{{ $label }}</span>
                <strong>{{ $formatKg($value) }} kg</strong>
                <span>{{ number_format($weight > 0 ? 100 * $value / $weight : 0, 1, ',', '.') }}%</span>
            </li>
        @endforeach
    </ul>
</section>
