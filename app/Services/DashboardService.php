<?php

namespace App\Services;

use App\Core\Config;
use App\Models\Order;
use App\Repositories\DashboardRepository;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

/** Calcule la période choisie puis assemble toutes les données du tableau de bord. */
final class DashboardService
{
    public const PERIODS = [
        'today' => "Aujourd'hui",
        '7j'    => '7 derniers jours',
        '30j'   => '30 derniers jours',
        'mois'  => 'Ce mois',
        'annee' => 'Cette année',
        'tout'  => 'Depuis le début',
    ];
    public const DEFAULT_PERIOD = '30j';

    private DashboardRepository $repo;
    private DateTimeZone $tz;

    public function __construct(?DashboardRepository $repo = null, ?DateTimeZone $tz = null)
    {
        $this->repo = $repo ?? new DashboardRepository();
        $this->tz   = $tz ?? new DateTimeZone((string) Config::get('app.display_timezone', 'UTC'));
    }

    /** Clé de période valide (sinon la période par défaut). */
    public static function normalize(mixed $key): string
    {
        return is_string($key) && isset(self::PERIODS[$key]) ? $key : self::DEFAULT_PERIOD;
    }

    /**
     * Bornes de la période en heure locale puis en UTC (fin exclue).
     * @return array{key:string,label:string,from:?DateTimeImmutable,to:?DateTimeImmutable,fromUtc:?string,toUtc:?string,granularity:string,prevFromUtc:?string,prevToUtc:?string}
     */
    public function resolve(string $key, ?DateTimeImmutable $now = null): array
    {
        $key   = self::normalize($key);
        $now   = ($now ?? new DateTimeImmutable('now'))->setTimezone($this->tz);
        $today = $now->setTime(0, 0);
        $tmrw  = $today->add(new DateInterval('P1D'));

        [$from, $to, $gran] = match ($key) {
            'today' => [$today, $tmrw, 'hour'],
            '7j'    => [$today->sub(new DateInterval('P6D')), $tmrw, 'day'],
            '30j'   => [$today->sub(new DateInterval('P29D')), $tmrw, 'day'],
            'mois'  => [$today->modify('first day of this month'), $tmrw, 'day'],
            'annee' => [$today->setDate((int) $today->format('Y'), 1, 1), $tmrw, 'month'],
            default => [null, null, 'month'],
        };

        $utc = fn (?DateTimeImmutable $d) => $d?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        // Période précédente de même durée (comparaison), sauf « depuis le début »
        $prevFrom = $prevTo = null;
        if ($from !== null) {
            $len      = $to->getTimestamp() - $from->getTimestamp();
            $prevTo   = $from;
            $prevFrom = $from->setTimestamp($from->getTimestamp() - $len);
        }

        return [
            'key' => $key, 'label' => self::PERIODS[$key], 'from' => $from, 'to' => $to,
            'fromUtc' => $utc($from), 'toUtc' => $utc($to), 'granularity' => $gran,
            'prevFromUtc' => $utc($prevFrom), 'prevToUtc' => $utc($prevTo),
        ];
    }

    public function build(string $key, ?DateTimeImmutable $now = null): array
    {
        $now = $now ?? new DateTimeImmutable('now');
        $per = $this->resolve($key, $now);
        [$f, $t] = [$per['fromUtc'], $per['toUtc']];

        $kpi  = $this->repo->kpis($f, $t);
        $prev = $per['prevFromUtc'] !== null ? $this->repo->kpis($per['prevFromUtc'], $per['prevToUtc']) : null;
        $kpi['avg_basket']   = $kpi['nb_done'] > 0 ? (int) round($kpi['ca'] / $kpi['nb_done']) : 0;
        $kpi['new_customers'] = $this->repo->newCustomers($f, $t);

        $status = $this->repo->byStatus($f, $t);
        $statusRows = [];
        foreach (Order::STATUTS as $code => $label) {
            $statusRows[] = ['code' => $code, 'label' => $label, 'n' => $status[$code] ?? 0];
        }

        $stale = $now->sub(new DateInterval('PT24H'))->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');

        return [
            'period'       => $per,
            'kpi'          => $kpi,
            'variation'    => $prev === null ? null : [
                'ca' => self::variation($kpi['ca'], $prev['ca']),
                'nb' => self::variation($kpi['nb'], $prev['nb']),
            ],
            'status'       => $statusRows,
            'series'       => $this->series($per, $now),
            'topProducts'  => $this->repo->topProducts($f, $t),
            'topCustomers' => $this->repo->topCustomers($f, $t),
            'categories'   => $this->repo->salesByCategory($f, $t),
            'recent'       => $this->repo->recentOrders(),
            'alerts'       => $this->repo->alerts($stale),
            'totals'       => $this->repo->totals(),
        ];
    }

    /** Variation en % (null si la période précédente est à zéro : pas de base de comparaison). */
    public static function variation(int $current, int $previous): ?int
    {
        return $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null;
    }

    /**
     * Série continue (les périodes sans vente valent 0).
     * @return array<int,array{label:string,ca:int,nb:int}>
     */
    private function series(array $per, DateTimeImmutable $now): array
    {
        $local = $now->setTimezone($this->tz);
        $off   = $this->tz->getOffset($now);
        $gran  = $per['granularity'];
        $data  = $this->repo->salesSeries($per['fromUtc'], $per['toUtc'], $gran, $off);

        $out = [];
        if ($gran === 'hour') {
            $d = $per['from'];
            for ($i = 0; $i < 24; $i++, $d = $d->add(new DateInterval('PT1H'))) {
                $out[] = $this->point($d->format('H') . 'h', $data[$d->format('Y-m-d H')] ?? null);
            }
        } elseif ($gran === 'day') {
            for ($d = $per['from']; $d < $per['to']; $d = $d->add(new DateInterval('P1D'))) {
                $out[] = $this->point($d->format('d/m'), $data[$d->format('Y-m-d')] ?? null);
            }
        } else {
            $end = $local->modify('first day of this month')->setTime(0, 0);
            if ($per['from'] !== null) {
                $start = $per['from'];
            } else {
                $first = $this->repo->firstOrderDate();
                $start = $first
                    ? (new DateTimeImmutable($first, new DateTimeZone('UTC')))->setTimezone($this->tz)->modify('first day of this month')->setTime(0, 0)
                    : $end;
                $limit = $end->sub(new DateInterval('P23M'));      // 24 mois maximum
                if ($start < $limit) {
                    $start = $limit;
                    $data  = $this->repo->salesSeries($start->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s'), null, 'month', $off);
                }
            }
            for ($d = $start; $d <= $end; $d = $d->add(new DateInterval('P1M'))) {
                $out[] = $this->point($d->format('m/Y'), $data[$d->format('Y-m')] ?? null);
            }
        }
        return $out;
    }

    private function point(string $label, ?array $row): array
    {
        return ['label' => $label, 'ca' => $row['ca'] ?? 0, 'nb' => $row['nb'] ?? 0];
    }
}
