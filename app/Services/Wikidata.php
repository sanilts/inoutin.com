<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Wikidata Query Service (CC0 data). Used only by the CLI importer, never on page load.
 */
final class Wikidata
{
    private const ENDPOINT = 'https://query.wikidata.org/sparql';

    /** Continent choice for countries that Wikidata places on more than one */
    private const CONTINENT_OVERRIDE = [
        'RU' => 'Europe', 'TR' => 'Europe', 'CY' => 'Europe', 'KZ' => 'Asia', 'AZ' => 'Asia', 'GE' => 'Asia',
        'AM' => 'Asia', 'EG' => 'Africa', 'ID' => 'Asia', 'TL' => 'Asia', 'PA' => 'North America', 'TT' => 'North America',
    ];

    /**
     * Fixes for countries where the item that carries the ISO code is not the one travellers mean.
     * NL: the code sits on "Kingdom of the Netherlands" (Q29999); Dutch places point to Q55.
     */
    /**
     * Things that have a Wikivoyage page and a map position but are not places to visit:
     * languages (Wikivoyage phrasebooks), scripts, cuisines, religions, peoples, festivals.
     */
    public const NOT_PLACES = ['Q34770', 'Q1288568', 'Q33742', 'Q25295', 'Q436240', 'Q45762', 'Q8192', 'Q1778821', 'Q9174', 'Q41710', 'Q132241', 'Q17376908'];

    /** The same, as stored type labels (for cleaning rows imported before the filter existed) */
    public const NOT_PLACE_LABELS = ['language', 'modern language', 'natural language', 'language family', 'ancient language', 'dead language',
        'extinct language', 'writing system', 'cuisine', 'religion', 'ethnic group', 'festival', 'languoid', 'dialect', 'macrolanguage'];

    private const COUNTRY_OVERRIDE = [
        'NL' => ['qid' => 'Q55', 'name' => 'Netherlands', 'slug' => 'netherlands'],
        'CN' => ['name' => 'China', 'slug' => 'china'],
    ];

    public static function sparql(string $query, int $tries = 3): ?array
    {
        // offline testing only: IMPORT_FIXTURES=/dir serves countries.json / dest-Q123.json
        if ($dir = getenv('IMPORT_FIXTURES')) {
            $file = match (true) {
                str_starts_with($query, '#inoutin admin')                                 => "{$dir}/admin.json",
                str_starts_with($query, '#inoutin photos')                                => "{$dir}/photos.json",
                str_starts_with($query, '#inoutin restaurants')                           => "{$dir}/restaurants.json",
                (bool) preg_match('/^#inoutin nearby dest=(Q[0-9A-Z]+)/', $query, $m)  => "{$dir}/nearby-{$m[1]}.json",
                (bool) preg_match('/^#inoutin attractions type=(\w+) min=(\d+)/', $query, $m) => "{$dir}/attr-type-{$m[1]}.json",
                (bool) preg_match('/VALUES \?item \{ wd:(Q\d+) \}/', $query, $m) => "{$dir}/self-{$m[1]}.json",
                (bool) preg_match('/wdt:P131\+ wd:(Q\d+)/', $query, $m)         => "{$dir}/dest-deep-{$m[1]}.json",
                (bool) preg_match('/wdt:P17 wd:(Q\d+)/', $query, $m)             => "{$dir}/dest-{$m[1]}.json",
                default                                                       => "{$dir}/countries.json",
            };
            return is_file($file) ? (json_decode((string) file_get_contents($file), true)['results']['bindings'] ?? []) : [];
        }
        for ($i = 1; $i <= $tries; $i++) {
            [$code, $body] = Http::get(self::ENDPOINT, ['Accept: application/sparql-results+json'], 75, true, ['query' => $query]);
            if ($code === 200) {
                $data = json_decode($body, true);
                return $data['results']['bindings'] ?? null;
            }
            $why = preg_match('/(\w+(?:Exception|Error)[^\n]{0,90})/', $body, $em) ? ' ' . $em[1] : '';
            fwrite(STDERR, "  wikidata HTTP {$code}{$why}, retry {$i}/{$tries}\n");
            sleep($code === 429 ? 30 : 5 * $i);
        }
        return null;
    }

    public static function countriesQuery(): string
    {
        return <<<SPARQL
SELECT ?c ?iso2 ?name ?sitelinks (GROUP_CONCAT(DISTINCT ?contName; separator="|") AS ?continents)
       (SAMPLE(?capName) AS ?capital) (SAMPLE(?coord) AS ?coords) WHERE {
  ?c wdt:P297 ?iso2 ; wikibase:sitelinks ?sitelinks ; rdfs:label ?name .
  FILTER(LANG(?name) = "en")
  FILTER NOT EXISTS { ?c wdt:P576 ?ended }
  FILTER NOT EXISTS { ?c wdt:P31 wd:Q3024240 }
  OPTIONAL { ?c wdt:P30 ?cont . ?cont rdfs:label ?contName . FILTER(LANG(?contName) = "en") }
  OPTIONAL { ?c wdt:P36 ?cap . ?cap rdfs:label ?capName . FILTER(LANG(?capName) = "en") }
  OPTIONAL { ?c wdt:P625 ?coord }
}
GROUP BY ?c ?iso2 ?name ?sitelinks
SPARQL;
    }

    /**
     * Top destinations in a country: items with an English Wikivoyage guide, ranked by Wikipedia sitelinks.
     * $scope: 'country' = places whose country is this item (the normal case)
     *         'deep'    = also places inside it or part of it (territories and city-states whose places point to the parent country)
     *         'self'    = the item itself (Monaco, Vatican City: the country is the destination)
     */
    public static function destinationsQuery(string $countryQid, int $limit, string $scope = 'country'): string
    {
        $qid = preg_replace('/[^Q0-9]/', '', $countryQid);
        $where = match ($scope) {
            'self'  => "VALUES ?item { wd:{$qid} }",
            'deep'  => "{ ?item wdt:P131+ wd:{$qid} } UNION { ?item wdt:P17 wd:{$qid} } UNION { ?item wdt:P361 wd:{$qid} }",
            default => "?item wdt:P17 wd:{$qid} .",
        };
        $notPlaces = implode(' ', array_map(static fn($q) => 'wd:' . $q, self::NOT_PLACES));
        $filters = "FILTER(!CONTAINS(LCASE(?voyTitle), \"phrasebook\"))\n  FILTER NOT EXISTS { ?item wdt:P31 ?np . VALUES ?np { {$notPlaces} } }";
        if ($scope !== 'self') {
            $filters .= "\n  FILTER NOT EXISTS { ?item wdt:P31 wd:Q6256 }\n  FILTER NOT EXISTS { ?item wdt:P31 wd:Q3624078 }\n  FILTER(?item != wd:{$qid})";
        }
        return <<<SPARQL
SELECT ?item (SAMPLE(?label) AS ?name) (SAMPLE(?desc) AS ?description) (SAMPLE(?coord) AS ?coords)
       (SAMPLE(?image) AS ?img) (MAX(?sl) AS ?sitelinks) (SAMPLE(?voyTitle) AS ?voyage)
       (GROUP_CONCAT(DISTINCT ?typeLabel; separator="|") AS ?types) WHERE {
  {$where}
  ?item wdt:P625 ?coord ; wikibase:sitelinks ?sl .
  ?voy schema:about ?item ; schema:isPartOf <https://en.wikivoyage.org/> ; schema:name ?voyTitle .
  ?item rdfs:label ?label . FILTER(LANG(?label) = "en")
  OPTIONAL { ?item schema:description ?desc . FILTER(LANG(?desc) = "en") }
  OPTIONAL { ?item wdt:P18 ?image }
  OPTIONAL { ?item wdt:P31 ?t . ?t rdfs:label ?typeLabel . FILTER(LANG(?typeLabel) = "en") }
  {$filters}
}
GROUP BY ?item
ORDER BY DESC(?sitelinks)
LIMIT {$limit}
SPARQL;
    }

    /** Every administrative area each item sits in (district, state...), for filing attractions under the right place */
    public static function adminQuery(array $qids): string
    {
        $values = implode(' ', array_map(static fn($q) => 'wd:' . preg_replace('/[^Q0-9]/', '', $q), $qids));
        return "#inoutin admin\nSELECT ?item ?anc WHERE { VALUES ?item { {$values} } ?item wdt:P131+ ?anc . }";
    }

    /** @return array<int, array> one row per ISO code (most notable item wins) */
    public static function parseCountries(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $iso = strtoupper($r['iso2']['value'] ?? '');
            if (!preg_match('/^[A-Z]{2}$/', $iso)) {
                continue;
            }
            $row = [
                'qid'       => self::qid($r['c']['value'] ?? ''),
                'iso2'      => $iso,
                'name'      => $r['name']['value'] ?? $iso,
                'sitelinks' => (int) ($r['sitelinks']['value'] ?? 0),
                'continent' => self::continent($iso, (string) ($r['continents']['value'] ?? '')),
                'capital'   => $r['capital']['value'] ?? null,
            ] + self::point($r['coords']['value'] ?? '');
            if (!isset($out[$iso]) || $row['sitelinks'] > $out[$iso]['sitelinks']) {
                $out[$iso] = $row;
            }
        }
        foreach (self::COUNTRY_OVERRIDE as $iso => $fix) {
            if (isset($out[$iso])) {
                $out[$iso] = $fix + $out[$iso];
            }
        }
        return array_values($out);
    }

    public static function parseDestinations(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $types = array_values(array_filter(explode('|', (string) ($r['types']['value'] ?? ''))));
            $img = (string) ($r['img']['value'] ?? '');
            $out[] = [
                'qid'         => self::qid($r['item']['value'] ?? ''),
                'name'        => $r['name']['value'] ?? '',
                'description' => isset($r['description']['value']) ? mb_substr($r['description']['value'], 0, 255) : null,
                'sitelinks'   => (int) ($r['sitelinks']['value'] ?? 0),
                'voyage'      => $r['voyage']['value'] ?? null,
                'image_file'  => $img !== '' ? rawurldecode(basename(parse_url($img, PHP_URL_PATH) ?: '')) : null,
                'type_label'  => $types ? mb_substr(implode(', ', array_slice($types, 0, 3)), 0, 190) : null,
                'category'    => self::category($types),
            ] + self::point($r['coords']['value'] ?? '');
        }
        return array_values(array_filter($out, static fn($d) => $d['qid'] !== '' && $d['name'] !== '' && !preg_match('/^Q\d+$/', $d['name'])
            && !self::isNotPlace((string) $d['voyage'], (string) $d['type_label'])));
    }

    /** Phrasebook guide, or typed as a language, script, cuisine and so on */
    public static function isNotPlace(string $voyageTitle, string $typeLabel): bool
    {
        if (stripos($voyageTitle, 'phrasebook') !== false) {
            return true;
        }
        $labels = array_map('trim', explode(',', strtolower($typeLabel)));
        return (bool) array_intersect($labels, self::NOT_PLACE_LABELS);
    }

    /** Pick one browsing category from the item's "instance of" labels, by priority */
    public static function category(array $types): string
    {
        $t = ' ' . strtolower(implode(' | ', $types)) . ' ';
        $rules = [
            'islands'   => ['island', 'archipelago', 'atoll', 'islet'],
            'nature'    => ['national park', 'nature reserve', 'protected area', 'wildlife', 'sanctuary', 'biosphere', 'forest', 'geopark', 'park'],
            'beaches'   => ['beach', 'coast', 'bay', 'lagoon', 'seaside resort'],
            'mountains' => ['mountain', 'hill station', 'hill', 'peak', 'volcano', 'valley', 'glacier', 'range', 'ski resort', 'plateau'],
            'cities'    => ['city', 'capital', 'town', 'metropolis', 'megacity', 'municipality', 'village', 'commune', 'borough', 'urban', 'human settlement', 'port settlement'],
            'regions'   => ['region', 'state', 'province', 'district', 'county', 'prefecture', 'territory', 'department', 'governorate', 'division', 'oblast', 'canton', 'emirate', 'area'],
        ];
        foreach ($rules as $cat => $words) {
            foreach ($words as $w) {
                if (str_contains($t, $w)) {
                    return $cat;
                }
            }
        }
        return 'sights';
    }

    private static function continent(string $iso, string $list): string
    {
        if (isset(self::CONTINENT_OVERRIDE[$iso])) {
            return self::CONTINENT_OVERRIDE[$iso];
        }
        $norm = [];
        foreach (array_filter(explode('|', $list)) as $c) {
            $c = trim($c);
            if (stripos($c, 'oceania') !== false || stripos($c, 'australia') !== false) {
                $c = 'Oceania';
            }
            if (in_array($c, ['Africa', 'Asia', 'Europe', 'North America', 'South America', 'Oceania', 'Antarctica'], true)) {
                $norm[] = $c;
            }
        }
        if (!$norm) {
            return 'Other';
        }
        foreach (['Africa', 'Europe', 'Asia', 'South America', 'North America', 'Oceania', 'Antarctica'] as $pref) {
            if (in_array($pref, $norm, true)) {
                return $pref;
            }
        }
        return $norm[0];
    }

    public static function qid(string $uri): string
    {
        return preg_match('~/(Q\d+)$~', $uri, $m) ? $m[1] : '';
    }

    /** "Point(lon lat)" -> lat/lon */
    public static function point(string $wkt): array
    {
        if (preg_match('/Point\(([-\d.eE]+)\s+([-\d.eE]+)\)/', $wkt, $m)) {
            return ['lat' => round((float) $m[2], 6), 'lon' => round((float) $m[1], 6)];
        }
        return ['lat' => null, 'lon' => null];
    }
}
