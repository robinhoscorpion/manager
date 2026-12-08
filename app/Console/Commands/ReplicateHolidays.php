<?php

namespace App\Console\Commands;

use App\Models\PointTable\Holiday;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Copia os feriados de um ano para outro (Configurações → Calendário → Feriados).
 * Feriados móveis (Carnaval, Paixão/Sexta-feira Santa, Páscoa, Corpus Christi) acompanham a Páscoa;
 * os demais mantêm dia e mês. Não duplica: pula o que já existe no ano de destino com o mesmo nome.
 *
 *   php artisan holidays:replicate 2026 2027 --dry-run
 */
class ReplicateHolidays extends Command
{
    protected $signature = 'holidays:replicate {from} {to} {--dry-run : Só mostra o que seria criado}';

    protected $description = 'Replica os feriados de um ano para outro (ajustando os feriados móveis pela Páscoa)';

    private const MOVABLE = ['carnaval', 'cinzas', 'paixão', 'paixao', 'sexta-feira santa', 'sexta feira santa', 'santa', 'páscoa', 'pascoa', 'corpus'];

    public function handle(): int
    {
        $from = (int) $this->argument('from');
        $to = (int) $this->argument('to');
        $dry = (bool) $this->option('dry-run');

        $all = Holiday::all();
        // Do ano de origem + os que começam nele e viram o ano (ex.: réveillon 2026/2027)
        $source = $all->filter(fn ($h) => $this->anchor($h)?->year === $from
            || ($h->start_date?->year === $from && $this->anchor($h)?->year === $from + 1));
        if ($source->isEmpty()) {
            $this->warn("Nenhum feriado encontrado em {$from}.");
            return self::SUCCESS;
        }

        // Chave nome + ano: o mesmo feriado pode existir em vários anos
        $key = fn (string $name, ?Carbon $anchor) => mb_strtolower(trim($name)) . '|' . $anchor?->year;
        $existing = $all->map(fn ($h) => $key($h->name, $this->anchor($h)))->all();

        $easterShift = (int) $this->easter($from)->diffInDays($this->easter($to), false);
        $created = 0;

        foreach ($source as $h) {
            $movable = $this->isMovable($h->name);
            $shift = fn (?Carbon $d) => $d ? ($movable ? $d->copy()->addDays($easterShift) : $d->copy()->addYears($to - $from)) : null;
            // Anos no nome acompanham (ex.: "Ano Novo 2025/2026" -> "Ano Novo 2026/2027")
            $name = preg_replace_callback('/\b(19|20)\d{2}\b/', fn ($m) => (string) ((int) $m[0] + $to - $from), $h->name);

            if (in_array($key($name, $shift($this->anchor($h))), $existing, true)) {
                $this->line("  já existe: {$name}");
                continue;
            }

            $data = [
                'name' => $name,
                'holiday_date' => $shift($h->holiday_date)?->toDateString(),
                'start_date' => $shift($h->start_date)?->toDateString(),
                'end_date' => $shift($h->end_date)?->toDateString(),
                'classification' => $h->classification,
            ];

            $this->line(sprintf('  + %s%s: %s', $name, $movable ? ' (móvel)' : '',
                collect([$data['holiday_date'], $data['start_date'] ? "{$data['start_date']} a {$data['end_date']}" : null])->filter()->implode(' | ')));

            if (!$dry) {
                Holiday::create($data);
            }
            $created++;
        }

        $this->info(($dry ? '[simulação] ' : '') . "{$created} feriado(s) " . ($dry ? 'seriam criados' : 'criados') . " em {$to}.");

        return self::SUCCESS;
    }

    private function anchor(Holiday $h): ?Carbon
    {
        return $h->holiday_date ?? $h->start_date;
    }

    private function isMovable(string $name): bool
    {
        $n = mb_strtolower($name);
        foreach (self::MOVABLE as $word) {
            if (str_contains($n, $word)) return true;
        }
        return false;
    }

    /** Domingo de Páscoa (algoritmo gregoriano anônimo), sem depender da extensão calendar. */
    private function easter(int $year): Carbon
    {
        $a = $year % 19; $b = intdiv($year, 100); $c = $year % 100;
        $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25); $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31); $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($year, $month, $day)->startOfDay();
    }
}
