<?php
declare(strict_types=1);

namespace App\Services;

/** Number formatting and the report building blocks for the console */
final class Fmt
{
    public static function num(float|int|string|null $n): string
    {
        $n = (float) $n;
        return $n >= 10000 ? number_format($n / 1000, $n >= 100000 ? 0 : 1) . 'k' : number_format($n);
    }

    public static function pct(float|string|null $x, int $dec = 0): string
    {
        return number_format((float) $x * 100, $dec) . '%';
    }

    public static function dur(float|string|null $s): string
    {
        $s = (int) round((float) $s);
        return $s >= 3600 ? intdiv($s, 3600) . 'h ' . intdiv($s % 3600, 60) . 'm' : intdiv($s, 60) . 'm ' . str_pad((string) ($s % 60), 2, '0', STR_PAD_LEFT) . 's';
    }

    /** "+12%" against the previous period, with an arrow and a word, so it never relies on colour alone */
    public static function change(float $now, float $before, bool $upIsGood = true): string
    {
        if ($before <= 0) {
            return $now > 0 ? '<span class="chg">new</span>' : '';
        }
        $d = ($now - $before) / $before;
        if (abs($d) < 0.005) {
            return '<span class="chg">no change</span>';
        }
        $good = ($d > 0) === $upIsGood;
        return '<span class="chg ' . ($good ? 'up' : 'down') . '" title="compared with the period before"><span aria-hidden="true">' . ($d > 0 ? '&#9650;' : '&#9660;') . '</span> '
            . number_format(abs($d) * 100, abs($d) < 0.1 ? 1 : 0) . '%<span class="sr-only">' . ($d > 0 ? ' up' : ' down') . '</span></span>';
    }

    /** An address with one query value changed (null removes it) */
    public static function q(array $over): string
    {
        $q = array_merge($_GET, $over);
        foreach ($q as $k => $v) {
            if ($v === null || $v === '') {
                unset($q[$k]);
            }
        }
        $path = strtok((string) ($_SERVER['REQUEST_URI'] ?? ''), '?');
        return $path . ($q ? '?' . http_build_query($q) : '');
    }

    /**
     * A line chart as inline SVG with a crosshair tooltip. One y-axis only; every series is the same measure.
     * @param array $series list of ['name', 'color', 'dash' (bool), 'points' => [[label, value], ...]]
     */
    public static function lineChart(string $id, array $series, string $format = 'int', int $h = 240): string
    {
        $w = 960;
        $pad = ['l' => 4, 'r' => 12, 't' => 12, 'b' => 26]; // the y labels sit in a gutter outside the drawing
        $n = max(1, count($series[0]['points'] ?? []));
        $max = 0;
        foreach ($series as $s) {
            foreach ($s['points'] as $p) {
                $max = max($max, (float) $p[1]);
            }
        }
        // four equal steps of a round size (1, 2, 2.5, 5 x 10^n), whole numbers for counts
        $raw = max($max, 0.0001) / 4;
        $e = 10 ** floor(log10($raw));
        $step = 10 * $e;
        foreach ([1, 2, 2.5, 5, 10] as $m) {
            if ($m * $e >= $raw) {
                $step = $m * $e;
                break;
            }
        }
        if ($format !== 'pct' && $format !== 'dur' && $step < 1) {
            $step = 1;
        }
        if ($format === 'int' && floor($step) != $step) {
            $step = ceil($step);
        }
        $top = $step * 4;
        $iw = $w - $pad['l'] - $pad['r'];
        $ih = $h - $pad['t'] - $pad['b'];
        $x = static fn(int $i) => $pad['l'] + ($n === 1 ? $iw / 2 : $iw * $i / ($n - 1));
        $y = static fn(float $v) => $pad['t'] + $ih - ($top > 0 ? $ih * $v / $top : 0);
        $fmt = static fn(float $v) => match ($format) { 'pct' => round($v) . '%', 'dur' => self::dur($v), default => self::num($v) };
        $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" class="lc-svg" role="img" aria-label="' . htmlspecialchars($series[0]['name'] ?? 'Chart') . ' over time" preserveAspectRatio="none">';
        // labels are HTML laid over the drawing, so they stay sharp and readable when the chart is squeezed on a phone
        $labels = '';
        for ($g = 0; $g <= 4; $g++) {
            $gy = $pad['t'] + $ih * $g / 4;
            $svg .= '<line x1="' . $pad['l'] . '" x2="' . ($w - $pad['r']) . '" y1="' . round($gy, 1) . '" y2="' . round($gy, 1) . '" class="lc-grid"/>';
            $labels .= '<span class="lc-y" style="top:' . round(100 * $gy / $h, 2) . '%">' . htmlspecialchars($fmt($top * (4 - $g) / 4)) . '</span>';
        }
        $step = max(1, (int) ceil($n / 7));
        foreach (($series[0]['points'] ?? []) as $i => $p) {
            if ($i % $step === 0) {
                $labels .= '<span class="lc-xl" style="left:' . round(100 * $x($i) / $w, 2) . '%">' . htmlspecialchars((string) $p[0]) . '</span>';
            }
        }
        foreach (array_reverse($series, true) as $si => $s) {
            $pts = [];
            foreach ($s['points'] as $i => $p) {
                $pts[] = round($x($i), 1) . ',' . round($y((float) $p[1]), 1);
            }
            if ($si === 0 && $pts) {
                $svg .= '<polygon points="' . $pad['l'] . ',' . ($pad['t'] + $ih) . ' ' . implode(' ', $pts) . ' ' . round($x($n - 1), 1) . ',' . ($pad['t'] + $ih) . '" fill="' . $s['color'] . '" opacity=".08"/>';
            }
            $svg .= '<polyline points="' . implode(' ', $pts) . '" fill="none" stroke="' . $s['color'] . '" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round"' . (!empty($s['dash']) ? ' stroke-dasharray="5 4"' : '') . '/>';
        }
        $svg .= '<line class="lc-x" x1="0" x2="0" y1="' . $pad['t'] . '" y2="' . ($pad['t'] + $ih) . '" visibility="hidden"/></svg>';
        $data = ['n' => $n, 'l' => $pad['l'], 'iw' => $iw, 'w' => $w, 'fmt' => $format,
            'series' => array_map(static fn($s) => ['name' => $s['name'], 'color' => $s['color'], 'dash' => !empty($s['dash']), 'points' => $s['points']], $series)];
        $legend = '';
        if (count($series) > 1) {
            $legend = '<div class="lc-legend">';
            foreach ($series as $s) {
                $legend .= '<span><svg width="22" height="8" aria-hidden="true"><line x1="1" x2="21" y1="4" y2="4" stroke="' . $s['color'] . '" stroke-width="2"' . (!empty($s['dash']) ? ' stroke-dasharray="5 4"' : '') . '/></svg>' . htmlspecialchars($s['name']) . '</span>';
            }
            $legend .= '</div>';
        }
        return $legend . '<div class="lc" id="' . htmlspecialchars($id) . '" data-chart="' . htmlspecialchars(json_encode($data, JSON_UNESCAPED_UNICODE)) . '" style="height:' . $h . 'px">' . $svg . '<div class="lc-labels" aria-hidden="true">' . $labels . '</div><div class="lc-tip" hidden></div></div>';
    }
}
