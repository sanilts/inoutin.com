<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Things to do from Wikidata (CC0). One small query per visitor type, worldwide (a few
 * thousand rows each), instead of one heavy query per country, which times out for big
 * countries. The importer then sorts results into countries and destinations itself.
 */
final class WikidataAttractions
{
    /** Category (in priority order) => Wikidata class => label. An item in several classes takes the first category. */
    public const TYPES = [
        'family'    => ['Q43501' => 'zoo', 'Q2281788' => 'aquarium', 'Q194195' => 'amusement park', 'Q2416723' => 'theme park', 'Q740326' => 'water park'],
        'beaches'   => ['Q40080' => 'beach'],
        'museums'   => ['Q33506' => 'museum', 'Q207694' => 'art museum', 'Q16735822' => 'history museum', 'Q1970365' => 'natural history museum',
                        'Q588140' => 'science museum', 'Q3329412' => 'archaeological museum', 'Q756102' => 'open-air museum',
                        'Q2668072' => 'national museum', 'Q1007870' => 'art gallery'],
        'religious' => ['Q16970' => 'church', 'Q2977' => 'cathedral', 'Q163687' => 'basilica', 'Q32815' => 'mosque', 'Q44539' => 'temple',
                        'Q842402' => 'Hindu temple', 'Q5393308' => 'Buddhist temple', 'Q845945' => 'Shinto shrine', 'Q44613' => 'monastery',
                        'Q160742' => 'abbey', 'Q34627' => 'synagogue', 'Q180987' => 'stupa', 'Q199451' => 'pagoda', 'Q697295' => 'shrine'],
        'markets'   => ['Q37654' => 'market', 'Q132510' => 'marketplace'],
        'venues'    => ['Q24354' => 'theatre', 'Q153562' => 'opera house', 'Q1060829' => 'concert hall', 'Q483110' => 'stadium'],
        'historic'  => ['Q23413' => 'castle', 'Q16560' => 'palace', 'Q57821' => 'fortification', 'Q1785071' => 'fort', 'Q839954' => 'archaeological site',
                        'Q109607' => 'ruins', 'Q15661340' => 'ancient city', 'Q16748868' => 'city walls', 'Q381885' => 'tomb', 'Q162875' => 'mausoleum',
                        'Q12516' => 'pyramid', 'Q1081138' => 'historic site', 'Q17715832' => 'castle ruin', 'Q676050' => 'old town'],
        'nature'    => ['Q46169' => 'national park', 'Q179049' => 'nature reserve', 'Q34038' => 'waterfall', 'Q23397' => 'lake', 'Q35509' => 'cave',
                        'Q150784' => 'canyon', 'Q177380' => 'hot spring', 'Q35666' => 'glacier', 'Q22698' => 'park', 'Q22746' => 'urban park',
                        'Q1107656' => 'garden', 'Q167346' => 'botanical garden'],
        'landmarks' => ['Q570116' => 'tourist attraction', 'Q4989906' => 'monument', 'Q5003624' => 'memorial', 'Q179700' => 'statue', 'Q12518' => 'tower',
                        'Q1440300' => 'observation tower', 'Q12280' => 'bridge', 'Q11303' => 'skyscraper', 'Q174782' => 'town square', 'Q39715' => 'lighthouse'],
    ];

    /** Very common classes need more Wikipedia coverage to count (keeps village churches and small lakes out) */
    private const MIN_SITELINKS = [
        'Q16970' => 10, 'Q23397' => 12, 'Q22698' => 7, 'Q22746' => 7, 'Q483110' => 10, 'Q12518' => 7, 'Q12280' => 7, 'Q174782' => 7,
        'Q11303' => 8, 'Q1107656' => 6, 'Q5003624' => 7, 'Q179700' => 7, 'Q4989906' => 6, 'Q1081138' => 5, 'Q44613' => 5,
        'Q32815' => 5, 'Q24354' => 5, 'Q37654' => 5, 'Q132510' => 5, 'Q33506' => 4, 'Q839954' => 4, 'Q23413' => 4, 'Q179049' => 5,
    ];

    public const HERITAGE = 'WHS';

    /** @return array<int, array{0:string,1:string,2:string,3:int}> [class or WHS, category, label, min sitelinks] in priority order */
    public static function plan(): array
    {
        $out = [];
        foreach (self::TYPES as $cat => $classes) {
            foreach ($classes as $q => $label) {
                $out[] = [$q, $cat, $label, self::MIN_SITELINKS[$q] ?? 3];
            }
        }
        $out[] = [self::HERITAGE, '', 'UNESCO World Heritage Site', 1];
        return $out;
    }

    public static function query(string $type, int $minSitelinks): string
    {
        $whs = $type === self::HERITAGE;
        $match = $whs ? '?item wdt:P1435 wd:Q9259 .' : '?item wdt:P31 wd:' . preg_replace('/[^Q0-9]/', '', $type) . ' .';
        $typesSel = $whs ? '(GROUP_CONCAT(DISTINCT CONCAT(STRAFTER(STR(?t), "/entity/"), "~", COALESCE(?tl, "")); separator="|") AS ?types)' : '';
        $typesPart = $whs ? 'OPTIONAL { ?item wdt:P31 ?t . OPTIONAL { ?t rdfs:label ?tl . FILTER(LANG(?tl) = "en") } }' : '';
        $min = max(1, $minSitelinks);
        return <<<SPARQL
#inoutin attractions type={$type} min={$min}
SELECT ?item (SAMPLE(?cty) AS ?country) (SAMPLE(?label) AS ?name) (SAMPLE(?desc) AS ?description) (SAMPLE(?coord) AS ?coords)
       (SAMPLE(?image) AS ?img) (MAX(?sl) AS ?sitelinks) (SAMPLE(?wpTitle) AS ?wp) (SAMPLE(?site) AS ?website) {$typesSel} WHERE {
  {$match}
  ?item wikibase:sitelinks ?sl .
  FILTER(?sl >= {$min})
  ?item wdt:P17 ?cty ; wdt:P625 ?coord .
  FILTER NOT EXISTS { ?item wdt:P576 ?gone }
  ?item rdfs:label ?label . FILTER(LANG(?label) = "en")
  OPTIONAL { ?item schema:description ?desc . FILTER(LANG(?desc) = "en") }
  OPTIONAL { ?item wdt:P18 ?image }
  OPTIONAL { ?item wdt:P856 ?site }
  OPTIONAL { ?wpa schema:about ?item ; schema:isPartOf <https://en.wikipedia.org/> ; schema:name ?wpTitle }
  {$typesPart}
}
GROUP BY ?item
SPARQL;
    }

    /**
     * Places to visit within $km of a point, of any listed type, including the less famous ones
     * (one small query per destination; the importer applies per-type minimums afterwards).
     */
    public static function nearbyQuery(string $destQid, float $lat, float $lon, float $km): string
    {
        $values = [];
        foreach (self::TYPES as $classes) {
            foreach (array_keys($classes) as $q) {
                $values[] = 'wd:' . $q;
            }
        }
        $vals = implode(' ', $values);
        $point = sprintf('Point(%F %F)', $lon, $lat);
        $r = sprintf('%.1F', $km);
        return <<<SPARQL
#inoutin nearby dest={$destQid}
SELECT ?item ?type (SAMPLE(?cty) AS ?country) (SAMPLE(?label) AS ?name) (SAMPLE(?desc) AS ?description) (SAMPLE(?c) AS ?coords)
       (SAMPLE(?image) AS ?img) (MAX(?sl) AS ?sitelinks) (SAMPLE(?wpTitle) AS ?wp) (SAMPLE(?site) AS ?website) (SAMPLE(?h) AS ?whs) WHERE {
  SERVICE wikibase:around { ?item wdt:P625 ?c . bd:serviceParam wikibase:center "{$point}"^^geo:wktLiteral . bd:serviceParam wikibase:radius "{$r}" . }
  VALUES ?type { {$vals} }
  ?item wdt:P31 ?type ; wikibase:sitelinks ?sl .
  FILTER NOT EXISTS { ?item wdt:P576 ?gone }
  ?item rdfs:label ?label . FILTER(LANG(?label) = "en")
  OPTIONAL { ?item wdt:P17 ?cty }
  OPTIONAL { ?item schema:description ?desc . FILTER(LANG(?desc) = "en") }
  OPTIONAL { ?item wdt:P18 ?image }
  OPTIONAL { ?item wdt:P856 ?site }
  OPTIONAL { ?item wdt:P1435 ?h . FILTER(?h = wd:Q9259) }
  OPTIONAL { ?wpa schema:about ?item ; schema:isPartOf <https://en.wikipedia.org/> ; schema:name ?wpTitle }
}
GROUP BY ?item ?type
LIMIT 600
SPARQL;
    }

    /** Fewest Wikipedia editions a nearby place needs: 1, or more for very common kinds (parish churches, ponds) */
    public static function nearbyMin(string $classQid): int
    {
        return ['Q16970' => 3, 'Q23397' => 3, 'Q12280' => 3, 'Q11303' => 4, 'Q483110' => 3, 'Q12518' => 2, 'Q22698' => 2, 'Q22746' => 2,
                'Q5003624' => 2, 'Q179700' => 2, 'Q44613' => 2, 'Q32815' => 2][$classQid] ?? 1;
    }

    /** Category and label for a class id, by the priority order of TYPES */
    public static function classInfo(string $classQid): ?array
    {
        foreach (self::TYPES as $cat => $classes) {
            if (isset($classes[$classQid])) {
                return [$cat, $classes[$classQid], array_search($cat, array_keys(self::TYPES), true)];
            }
        }
        return null;
    }

    /** @return array<string, array> qid => item */
    public static function parse(array $rows, string $category, string $typeLabel): array
    {
        $out = [];
        foreach ($rows as $r) {
            $qid = Wikidata::qid($r['item']['value'] ?? '');
            $name = (string) ($r['name']['value'] ?? '');
            if ($qid === '' || $name === '' || preg_match('/^Q\d+$/', $name)) {
                continue;
            }
            $labels = $category !== '' ? [$typeLabel] : [];
            $cat = $category;
            if ($category === '') { // World Heritage list: category from the item's own classes
                $ids = [];
                foreach (array_filter(explode('|', (string) ($r['types']['value'] ?? ''))) as $pair) {
                    [$tid, $tl] = array_pad(explode('~', $pair, 2), 2, '');
                    $ids[] = $tid;
                    if ($tl !== '' && !preg_match('/^Q\d+$/', $tl)) {
                        $labels[] = $tl;
                    }
                }
                $cat = self::category($ids, $labels);
            }
            $img = (string) ($r['img']['value'] ?? '');
            $site = (string) ($r['website']['value'] ?? '');
            $out[$qid] = [
                'qid'         => $qid,
                'country_qid' => Wikidata::qid($r['country']['value'] ?? ''),
                'name'        => mb_substr($name, 0, 190),
                'description' => isset($r['description']['value']) ? mb_substr($r['description']['value'], 0, 255) : null,
                'sitelinks'   => (int) ($r['sitelinks']['value'] ?? 0),
                'wikipedia'   => isset($r['wp']['value']) ? mb_substr($r['wp']['value'], 0, 255) : null,
                'website'     => preg_match('~^https?://~i', $site) && strlen($site) <= 255 ? $site : null,
                'image_file'  => $img !== '' ? rawurldecode(basename(parse_url($img, PHP_URL_PATH) ?: '')) : null,
                'labels'      => $labels,
                'category'    => $cat,
                'heritage'    => $category === '' ? 1 : 0,
            ] + Wikidata::point($r['coords']['value'] ?? '');
        }
        return $out;
    }

    /** Merge a later (lower priority) result into what we have: first category wins, labels and heritage add up */
    public static function merge(array &$all, array $items): void
    {
        foreach ($items as $q => $it) {
            if (!isset($all[$q])) {
                $all[$q] = $it;
                continue;
            }
            $all[$q]['labels'] = array_values(array_unique(array_merge($all[$q]['labels'], $it['labels'])));
            $all[$q]['heritage'] = max($all[$q]['heritage'], $it['heritage']);
        }
    }

    /** Category from class IDs (used for World Heritage items that matched no listed class) */
    public static function category(array $typeIds, array $labels): string
    {
        foreach (self::TYPES as $cat => $ids) {
            if (array_intersect($typeIds, array_keys($ids))) {
                return $cat;
            }
        }
        $t = strtolower(implode(' ', $labels));
        foreach (['nature' => ['park', 'forest', 'reserve', 'mountain', 'lake', 'island', 'reef', 'river', 'desert', 'cave'],
                  'religious' => ['church', 'temple', 'monastery', 'mosque', 'cathedral', 'shrine']] as $cat => $words) {
            foreach ($words as $w) {
                if (str_contains($t, $w)) {
                    return $cat;
                }
            }
        }
        return 'historic';
    }
}
