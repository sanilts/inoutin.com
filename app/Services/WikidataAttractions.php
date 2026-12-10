<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Things to do from Wikidata (CC0): items of well-known visitor types, plus every
 * UNESCO World Heritage Site, ranked by how many Wikipedia language editions cover them.
 * Used only by the CLI importer.
 */
final class WikidataAttractions
{
    /** Browsing category => Wikidata "instance of" classes. Matched by ID, so labels in other languages do not matter. */
    public const TYPES = [
        'family'    => ['Q43501', 'Q2281788', 'Q194195', 'Q2416723', 'Q740326'],          // zoo, public aquarium, amusement park, theme park, water park
        'beaches'   => ['Q40080'],                                                          // beach
        'museums'   => ['Q33506', 'Q207694', 'Q16735822', 'Q1970365', 'Q588140', 'Q3329412', 'Q756102', 'Q2668072', 'Q1007870'],
                       // museum, art museum, history museum, natural history museum, science museum, archaeological museum, open-air museum, national museum, art gallery
        'religious' => ['Q16970', 'Q2977', 'Q163687', 'Q32815', 'Q44539', 'Q842402', 'Q5393308', 'Q845945', 'Q44613', 'Q160742', 'Q34627', 'Q180987', 'Q199451', 'Q697295'],
                       // church building, cathedral, basilica, mosque, temple, Hindu temple, Buddhist temple, Shinto shrine, monastery, abbey, synagogue, stupa, pagoda, shrine
        'markets'   => ['Q37654', 'Q132510'],                                               // market, marketplace
        'venues'    => ['Q24354', 'Q153562', 'Q1060829', 'Q483110'],                        // theatre, opera house, concert hall, stadium
        'historic'  => ['Q23413', 'Q16560', 'Q57821', 'Q1785071', 'Q839954', 'Q109607', 'Q15661340', 'Q16748868', 'Q381885', 'Q162875', 'Q12516', 'Q1081138', 'Q17715832', 'Q676050'],
                       // castle, palace, fortification, fort, archaeological site, ruins, ancient city, city walls, tomb, mausoleum, pyramid, historic site, castle ruin, old town
        'nature'    => ['Q46169', 'Q179049', 'Q34038', 'Q23397', 'Q35509', 'Q150784', 'Q177380', 'Q35666', 'Q22698', 'Q22746', 'Q1107656', 'Q167346'],
                       // national park, nature reserve, waterfall, lake, cave, canyon, hot spring, glacier, park, urban park, garden, botanical garden
        'landmarks' => ['Q570116', 'Q4989906', 'Q5003624', 'Q179700', 'Q12518', 'Q1440300', 'Q12280', 'Q11303', 'Q174782', 'Q39715'],
                       // tourist attraction, monument, memorial, statue, tower, observation tower, bridge, skyscraper, town square, lighthouse
    ];

    private const WORLD_HERITAGE = 'Q9259';

    public static function query(string $countryQid, int $limit, ?string $onlyCategory = null): string
    {
        $qid = preg_replace('/[^Q0-9]/', '', $countryQid);
        $types = $onlyCategory ? self::TYPES[$onlyCategory] : array_merge(...array_values(self::TYPES));
        $values = implode(' ', array_map(static fn($q) => 'wd:' . $q, $types));
        $whs = $onlyCategory ? '' : 'UNION { ?item wdt:P1435 wd:' . self::WORLD_HERITAGE . ' . }';
        $whsQ = self::WORLD_HERITAGE;
        return <<<SPARQL
#inoutin attractions
SELECT ?item (SAMPLE(?label) AS ?name) (SAMPLE(?desc) AS ?description) (SAMPLE(?coord) AS ?coords)
       (SAMPLE(?image) AS ?img) (MAX(?sl) AS ?sitelinks) (SAMPLE(?wpTitle) AS ?wp) (SAMPLE(?site) AS ?website)
       (GROUP_CONCAT(DISTINCT CONCAT(STRAFTER(STR(?t), "/entity/"), "~", COALESCE(?tl, "")); separator="|") AS ?types)
       (MAX(?w) AS ?whs) WHERE {
  {
    SELECT ?item (MAX(?s) AS ?sl) WHERE {
      { VALUES ?type { {$values} } ?item wdt:P31 ?type . } {$whs}
      ?item wdt:P17 wd:{$qid} ; wikibase:sitelinks ?s .
      FILTER(?s >= 3)
      FILTER NOT EXISTS { ?item wdt:P576 ?gone }
    } GROUP BY ?item ORDER BY DESC(?sl) LIMIT {$limit}
  }
  ?item wdt:P625 ?coord ; rdfs:label ?label . FILTER(LANG(?label) = "en")
  OPTIONAL { ?item schema:description ?desc . FILTER(LANG(?desc) = "en") }
  OPTIONAL { ?item wdt:P18 ?image }
  OPTIONAL { ?item wdt:P856 ?site }
  OPTIONAL { ?wpa schema:about ?item ; schema:isPartOf <https://en.wikipedia.org/> ; schema:name ?wpTitle }
  OPTIONAL { ?item wdt:P31 ?t . OPTIONAL { ?t rdfs:label ?tl . FILTER(LANG(?tl) = "en") } }
  BIND(IF(EXISTS { ?item wdt:P1435 wd:{$whsQ} }, 1, 0) AS ?w)
}
GROUP BY ?item
SPARQL;
    }

    public static function parse(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            $qid = Wikidata::qid($r['item']['value'] ?? '');
            $name = (string) ($r['name']['value'] ?? '');
            if ($qid === '' || $name === '' || preg_match('/^Q\d+$/', $name)) {
                continue;
            }
            $typeIds = [];
            $labels = [];
            foreach (array_filter(explode('|', (string) ($r['types']['value'] ?? ''))) as $pair) {
                [$tid, $tl] = array_pad(explode('~', $pair, 2), 2, '');
                $typeIds[] = $tid;
                if ($tl !== '' && !preg_match('/^Q\d+$/', $tl)) {
                    $labels[] = $tl;
                }
            }
            $img = (string) ($r['img']['value'] ?? '');
            $site = (string) ($r['website']['value'] ?? '');
            $out[$qid] = [
                'qid'         => $qid,
                'name'        => mb_substr($name, 0, 190),
                'description' => isset($r['description']['value']) ? mb_substr($r['description']['value'], 0, 255) : null,
                'sitelinks'   => (int) ($r['sitelinks']['value'] ?? 0),
                'wikipedia'   => isset($r['wp']['value']) ? mb_substr($r['wp']['value'], 0, 255) : null,
                'website'     => preg_match('~^https?://~i', $site) && strlen($site) <= 255 ? $site : null,
                'image_file'  => $img !== '' ? rawurldecode(basename(parse_url($img, PHP_URL_PATH) ?: '')) : null,
                'type_label'  => $labels ? mb_substr(implode(', ', array_slice(array_unique($labels), 0, 2)), 0, 190) : null,
                'category'    => self::category($typeIds, $labels),
                'heritage'    => (int) ($r['whs']['value'] ?? 0) === 1 ? 1 : 0,
            ] + Wikidata::point($r['coords']['value'] ?? '');
        }
        return array_values($out);
    }

    /** First matching category in TYPES order (zoo before park, museum before palace, and so on) */
    public static function category(array $typeIds, array $labels): string
    {
        foreach (self::TYPES as $cat => $ids) {
            if (array_intersect($typeIds, $ids)) {
                return $cat;
            }
        }
        // only on the World Heritage list: guess from the type names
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
