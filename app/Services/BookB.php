<?php

namespace App\Services;

use App\Models\Deposit;
use App\Models\User;
use App\Models\WasteType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookB
{
    private const COMMON_TYPES = [...WasteType::COMMON_NAMES['plastik'], ...WasteType::COMMON_NAMES['non_plastik']];

    /** @return array<string, string> */
    private function spellingAliases(array $names): array
    {
        $aliases = [];
        $missingVowels = [];
        $references = array_fill_keys(self::COMMON_TYPES, true);
        $phrases = [];
        foreach ($names as $name) {
            $words = explode(' ', Str::squish($name));
            $phrases[$name] = $words;
            foreach ($words as $word) {
                $references[$word] = true;
            }
        }

        foreach (array_keys($references) as $word) {
            if (! preg_match('/^[a-z]{5,}$/D', $word) || preg_match('/(.)\1/', $word)) {
                continue;
            }

            // Only infer one missing vowel when there is a unique match.
            for ($i = 1; $i < strlen($word) - 1; $i++) {
                if (str_contains('aiueo', $word[$i])) {
                    $short = substr_replace($word, '', $i, 1);
                    $missingVowels[$short][$word] = true;
                }
            }
        }

        // Keep word boundaries and qualifiers such as "Bekas", "A" and "PP".
        foreach ($phrases as $name => $words) {
            foreach ($words as $index => $word) {
                if (mb_strlen($word) < 4) {
                    continue;
                }
                $clean = preg_replace('/(\p{L})\1{2,}/u', '$1', $word);
                $clean = preg_replace('/(\p{L})\1$/u', '$1', $clean);
                $singleLetters = preg_replace('/(\p{L})\1+/u', '$1', $clean);
                if (isset($references[$singleLetters]) || isset($missingVowels[$singleLetters])) {
                    $clean = $singleLetters;
                }
                $candidates = $missingVowels[$clean] ?? [];
                if (count($candidates) === 1 && ! in_array($clean, self::COMMON_TYPES, true)) {
                    $clean = array_key_first($candidates);
                }
                $words[$index] = $clean;
            }
            $clean = implode(' ', $words);
            if ($clean !== $name) {
                $aliases[$name] = $clean;
            }
        }

        return $aliases;
    }

    private function normalizeNames(Builder $details): Builder
    {
        $names = (clone $details)->select('bank_sampah_id', 'category')
            ->selectRaw('LOWER(TRIM(item_name)) AS spelling, MIN(TRIM(item_name)) AS label')
            ->groupBy('bank_sampah_id', 'category')->groupByRaw('LOWER(TRIM(item_name))')->get()
            ->groupBy(fn (object $row): string => $row->bank_sampah_id.'|'.$row->category);

        $cases = [];
        $bindings = [];
        foreach ($names as $group) {
            $labels = $group->pluck('label', 'spelling');
            $aliases = $this->spellingAliases($labels->keys()->all());
            if (! $aliases) {
                continue;
            }
            $cases[] = 'WHEN bank_sampah_id = ? AND category = ? THEN CASE LOWER(TRIM(item_name))';
            $bindings[] = $group->first()->bank_sampah_id;
            $bindings[] = $group->first()->category;
            foreach ($aliases as $alias => $canonical) {
                $cases[] = 'WHEN ? THEN ?';
                $bindings[] = $alias;
                $bindings[] = $labels->get($canonical) ?? Str::title($canonical);
            }
            $cases[] = 'ELSE item_name END';
        }

        if (! $cases) {
            return $details;
        }

        return $details->select('bank_sampah_id', 'jenis_sampah_id', 'category', 'berat_kg', 'tanggal', 'harga_per_kg', 'subtotal')
            ->selectRaw('CASE '.implode(' ', $cases).' ELSE item_name END AS item_name', $bindings);
    }

    public static function displayName(string $name): string
    {
        $name = Str::squish($name);

        return preg_replace_callback('/\p{L}+/u', static function (array $match) use ($name): string {
            $word = $match[0];
            if (mb_strlen($word) <= 4 && $word === Str::upper($word)) {
                return $word;
            }

            return $word === $name || $word !== Str::lower($word) ? Str::ucfirst(Str::lower($word)) : $word;
        }, $name);
    }

    public function query(User $user, string $month, ?int $bankId, ?int $typeId, ?string $search = null): Builder
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $month);

        return $this->between($user, $start, $start->addMonth(), $bankId, $typeId, $search);
    }

    public function between(User $user, CarbonImmutable $start, CarbonImmutable $end, ?int $bankId, ?int $typeId = null, ?string $search = null): Builder
    {
        $deposits = Deposit::query()->accessibleTo($user)->completedBetween($start, $end)
            ->when($bankId, fn ($query) => $query->where('bank_sampah_id', $bankId))->select('id');

        $details = function (string $table, bool $priced) use ($deposits, $typeId): Builder {
            return DB::table($table)->join('setoran_sampah', 'setoran_sampah.id', '=', "$table.setoran_id")
                ->whereIn('setoran_sampah.id', $deposits)
                ->whereIn("$table.category", WasteType::INORGANIC)
                ->when($typeId, fn (Builder $query) => $query->where("$table.jenis_sampah_id", $typeId))
                ->select('setoran_sampah.bank_sampah_id', "$table.jenis_sampah_id", "$table.category", "$table.item_name", "$table.berat_kg")
                ->selectRaw('DATE(setoran_sampah.tanggal) AS tanggal')
                ->selectRaw($priced ? "$table.harga_per_kg, $table.subtotal" : 'NULL AS harga_per_kg, 0 AS subtotal');
        };

        $items = DB::query()->fromSub($details('detail_setoran_sampah', true)->unionAll($details('detail_setoran_non_nilai', false)), 'items');
        if ($search !== null) {
            $search = Str::lower(Str::squish($search));
            $search = $this->spellingAliases([$search])[$search] ?? $search;
        }

        return DB::query()->fromSub($this->normalizeNames($items), 'rincian')
            ->join('bank_sampah', 'bank_sampah.id', '=', 'rincian.bank_sampah_id')
            ->when($search !== null, fn (Builder $query) => $query->whereRaw(
                "LOWER(rincian.item_name) LIKE LOWER(?) ESCAPE '!'",
                ['%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%']
            ))
            ->select('rincian.bank_sampah_id', 'bank_sampah.nama_bank_sampah', 'tanggal', 'category', 'harga_per_kg')
            ->selectRaw('LOWER(TRIM(rincian.item_name)) AS item_key, MIN(TRIM(rincian.item_name)) AS item_name')
            ->selectRaw('CASE WHEN COUNT(DISTINCT jenis_sampah_id) = 1 THEN MIN(jenis_sampah_id) END AS jenis_sampah_id')
            ->selectRaw('SUM(berat_kg) AS berat_kg, SUM(subtotal) AS subtotal')
            ->groupBy('category', 'rincian.bank_sampah_id', 'bank_sampah.nama_bank_sampah', 'tanggal', 'harga_per_kg')
            ->groupByRaw('LOWER(TRIM(rincian.item_name))')
            ->orderBy('tanggal')->orderBy('rincian.bank_sampah_id')->orderBy('item_key')->orderBy('category')->orderBy('harga_per_kg');
    }
}
