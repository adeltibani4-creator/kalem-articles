<?php
/**
 * Kalem English blog — checks an article file and turns it into a page. 24 Dec 2026.
 * One code path: the daily writer (tools/check.php in the articles repository) and the server publisher
 * (kalem-blog-publish.php) both use this file, so an article that passes locally passes on the server.
 *
 * An article is a JSON file of plain text. No HTML is accepted anywhere: every string is escaped, and the only
 * inline marks are **bold** and [text](link). The page frame comes from blog/shell/ (built by build.php --blog).
 */
declare(strict_types=1);
mb_internal_encoding('UTF-8');

const KB_BASE = 'https://kalemuni.com';
const KB_PHONE = '905545637330';
const KB_OG = 'https://kalemuni.com/wp-content/uploads/2026/02/kalem-web-photo-1.png';
/** Countries Kalem sells, with the label shown on the page and the closest Arabic page for the language link. */
const KB_COUNTRY = [
    'turkey' => ['Turkey', '/الدراسة-في-تركيا/'], 'cyprus' => ['Northern Cyprus', '/الدراسة-في-قبرص/'], 'germany' => ['Germany', '/study-in-germany/'],
    'georgia' => ['Georgia', '/الدراسة-في-جورجيا/'], 'poland' => ['Poland', '/الدراسة-في-بولندا/'], 'canada' => ['Canada', '/الدراسة-في-كندا/'],
    'usa' => ['United States', '/الدراسة-في-امريكا/'], 'uk' => ['United Kingdom', '/الدراسة-في-بريطانيا/'], 'australia' => ['Australia', '/الدراسة-في-أستراليا/'],
    'general' => ['Study abroad', '/'],
];
/** The fixed English pages an article may link to. Blog articles already published are added by the caller. */
const KB_STATIC = ['', 'study-in-turkey', 'private-universities-in-turkey', 'study-cost-in-turkish-universities', 'study-medicine-in-turkey', 'sat-test', 'yos-test', 'tomer-exams', 'study-in-cyprus', 'why-register-with-us', 'contact-us', 'blog'];
/** Official sources: governments, embassies, universities and the public bodies that run admissions, exams and scholarships. */
const KB_OFFICIAL = '~(?:\.gov|\.gov\.[a-z]{2}|\.gouv\.fr|\.gc\.ca|\.edu|\.edu\.[a-z]{2}|\.ac\.[a-z]{2}|\.europa\.eu|\.bund\.de|\.diplo\.de)$|(?:^|\.)(?:canada\.ca|gov\.pl|gov\.ge|auswaertiges-amt\.de|daad\.de|study-in-germany\.de|make-it-in-germany\.com|uni-assist\.de|anabin\.kmk\.org|kmk\.org|hochschulkompass\.de|studierendenwerke\.de|bamf\.de|testas\.de|testdaf\.de|goethe\.de|yok\.gov\.tr|turkiyeburslari\.gov\.tr|studyinturkiye\.gov\.tr|osym\.gov\.tr|goc\.gov\.tr|nawa\.gov\.pl|study\.gov\.pl|studyinpoland\.pl|eqe\.ge|naec\.ge|matsne\.gov\.ge|studyingeorgia\.ge|educanada\.ca|ukcisa\.org\.uk|ucas\.com|britishcouncil\.org|studyaustralia\.gov\.au|educationusa\.state\.gov|collegeboard\.org|ets\.org|ielts\.org|yee\.org\.tr|oecd\.org|unesco\.org|uis\.unesco\.org)$~i';
const KB_BANNED = ['~guaranteed? (?:admission|visa|acceptance|scholarship|job)~i', '~100\s?%\s?(?:visa|success|guarantee|acceptance)~i', '~\b(?:as an ai|language model|lorem ipsum|click here now)\b~i', '~\b(?:best|no\.?\s?1|number one|leading|top) (?:consultan|agen)~i', '~\{\{|%%|\[\[|\]\]~', '~<\s*[a-zA-Z/!]~', '~ausbildung~i'];

function kb_h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
function kb_len(string $s): int { return mb_strlen($s); }
function kb_host(string $url): string { return strtolower((string)parse_url($url, PHP_URL_HOST)); }
function kb_site(string $host): string { return preg_replace('~^www\.~', '', $host); }
function kb_official(string $url): bool { return (bool)preg_match(KB_OFFICIAL, kb_host($url)); }
function kb_date(string $iso): string { return (new DateTimeImmutable($iso))->format('j F Y'); }
function kb_isdate($s): bool { return is_string($s) && preg_match('~^\d{4}-\d{2}-\d{2}$~', $s) && ($d = DateTimeImmutable::createFromFormat('!Y-m-d', $s)) && $d->format('Y-m-d') === $s; }

/** Every [text](link) in a string → [[text, link], …]. */
function kb_links(string $s): array { preg_match_all('~\[([^\]\[]{1,160})\]\(([^()\s]{1,400})\)~u', $s, $m, PREG_SET_ORDER); return array_map(fn($x) => [$x[1], $x[2]], $m); }
/** Plain text with **bold** and [text](link) → safe HTML. */
function kb_inline(string $s): string {
    $out = kb_h($s);
    $out = preg_replace_callback('~\[([^\]\[]{1,160})\]\(([^()\s]{1,400})\)~u', function ($m) {
        $u = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return str_starts_with($u, '/en/') ? '<a href="' . kb_h($u) . '">' . $m[1] . '</a>' : '<a href="' . kb_h($u) . '" target="_blank" rel="noopener nofollow">' . $m[1] . '</a>';
    }, $out);
    return preg_replace('~\*\*([^*]{1,200})\*\*~u', '<b>$1</b>', $out);
}
/** Text as a reader sees it (marks removed), for counting words and for the FAQ and description checks. */
function kb_plain(string $s): string { return preg_replace(['~\[([^\]\[]{1,160})\]\(([^()\s]{1,400})\)~u', '~\*\*([^*]{1,200})\*\*~u'], '$1', $s); }

/** All reader-visible strings of an article, in order. */
function kb_texts(array $a): array {
    $t = [];
    foreach (['title', 'desc', 'h1', 'lead', 'name', 'keyword'] as $k) if (is_string($a[$k] ?? null)) $t[] = $a[$k];
    foreach ((array)($a['facts'] ?? []) as $f) foreach ((array)$f as $x) if (is_string($x)) $t[] = $x;
    foreach ((array)($a['sections'] ?? []) as $s) {
        if (!is_array($s)) continue;
        foreach (['nav', 'h2'] as $k) if (is_string($s[$k] ?? null)) $t[] = $s[$k];
        foreach ((array)($s['blocks'] ?? []) as $b) {
            if (!is_array($b)) continue;
            foreach (['p', 'note', 'h3'] as $k) if (is_string($b[$k] ?? null)) $t[] = $b[$k];
            foreach (['ul', 'ol'] as $k) foreach ((array)($b[$k] ?? []) as $x) if (is_string($x)) $t[] = $x;
            if (is_array($b['table'] ?? null)) { if (is_string($b['table']['caption'] ?? null)) $t[] = $b['table']['caption'];
                foreach ((array)($b['table']['head'] ?? []) as $x) if (is_string($x)) $t[] = $x;
                foreach ((array)($b['table']['rows'] ?? []) as $r) foreach ((array)$r as $x) if (is_string($x)) $t[] = $x; }
        }
    }
    foreach ((array)($a['faq'] ?? []) as $q) foreach ((array)$q as $x) if (is_string($x)) $t[] = $x;
    foreach ((array)($a['sources'] ?? []) as $q) foreach ((array)$q as $x) if (is_string($x)) $t[] = $x;
    return $t;
}
function kb_words(array $a): int {
    unset($a['sources'], $a['name'], $a['keyword']);
    $txt = implode(' ', array_map('kb_plain', kb_texts($a)));
    return count(preg_split('~\s+~u', trim($txt), -1, PREG_SPLIT_NO_EMPTY));
}

/**
 * Returns the list of problems (empty = the article may be published).
 * $known: paths under /en/ that exist, e.g. ['', 'sat-test', 'blog/some-article'].  $today: YYYY-MM-DD.
 */
function kb_validate($a, array $known, string $today): array {
    $e = [];
    if (!is_array($a)) return ['the file is not a JSON object'];
    $str = function (string $k, int $min, int $max) use ($a, &$e) {
        $v = $a[$k] ?? null;
        if (!is_string($v)) { $e[] = "$k is missing"; return ''; }
        $n = kb_len(kb_plain($v)); if ($n < $min || $n > $max) $e[] = "$k is $n characters (allowed $min–$max)";
        return $v;
    };
    if (($a['v'] ?? null) !== 1) $e[] = 'v must be 1';
    $slug = $a['slug'] ?? '';
    if (!is_string($slug) || !preg_match('~^[a-z0-9]+(?:-[a-z0-9]+){1,9}$~', $slug) || strlen($slug) > 70) $e[] = 'slug must be 2–10 lower-case words joined by hyphens, at most 70 characters';
    foreach (['date', 'checked'] as $k) if (!kb_isdate($a[$k] ?? null)) $e[] = "$k must be a real date, YYYY-MM-DD";
    if (isset($a['updated']) && !kb_isdate($a['updated'])) $e[] = 'updated must be a real date, YYYY-MM-DD';
    if (!$e) {
        if ($a['date'] > $today) $e[] = "date {$a['date']} is in the future";
        if ($a['checked'] > $today) $e[] = 'checked is in the future';
        $ref = $a['updated'] ?? $a['date'];
        if ((new DateTimeImmutable($ref))->diff(new DateTimeImmutable($a['checked']))->days > 5 && $a['checked'] < $ref) $e[] = 'the facts were checked more than 5 days before the publishing date';
    }
    if (!isset(KB_COUNTRY[$a['country'] ?? ''])) $e[] = 'country must be one of: ' . implode(', ', array_keys(KB_COUNTRY));
    $str('name', 3, 40); $str('keyword', 3, 80); $str('title', 40, 65); $str('desc', 120, 160); $str('h1', 20, 95); $str('lead', 120, 420);
    foreach (['title', 'desc', 'h1', 'name', 'keyword'] as $k) if (is_string($a[$k] ?? null) && $a[$k] !== kb_plain($a[$k])) $e[] = "$k must be plain text (no bold, no links)";

    $facts = $a['facts'] ?? null;
    if (!is_array($facts) || count($facts) < 3 || count($facts) > 4) $e[] = 'facts: give 3 or 4';
    else foreach ($facts as $i => $f) if (!is_array($f) || count($f) !== 2 || !is_string($f[0]) || !is_string($f[1]) || kb_len($f[0]) < 1 || kb_len($f[0]) > 28 || kb_len($f[1]) < 3 || kb_len($f[1]) > 60) $e[] = 'fact ' . ($i + 1) . ': [value up to 28 characters, label 3–60 characters]';

    $ids = []; $secs = $a['sections'] ?? null;
    if (!is_array($secs) || count($secs) < 4 || count($secs) > 9) $e[] = 'sections: give 4 to 9';
    else foreach ($secs as $i => $s) {
        $n = 'section ' . ($i + 1);
        if (!is_array($s)) { $e[] = "$n is not an object"; continue; }
        $id = $s['id'] ?? '';
        if (!is_string($id) || !preg_match('~^[a-z][a-z0-9-]{1,24}$~', $id) || in_array($id, ['faq', 'sources', 'main', 'mob'], true) || preg_match('~^pop\d~', $id) || isset($ids[$id])) $e[] = "$n: id must be unique, lower-case letters, and not faq/sources/main/mob";
        $ids[$id] = 1;
        if (!is_string($s['nav'] ?? null) || kb_len($s['nav']) < 2 || kb_len($s['nav']) > 22) $e[] = "$n: nav label 2–22 characters";
        if (!is_string($s['h2'] ?? null) || kb_len($s['h2']) < 10 || kb_len($s['h2']) > 90) $e[] = "$n: h2 10–90 characters";
        $bl = $s['blocks'] ?? null;
        if (!is_array($bl) || count($bl) < 1 || count($bl) > 12) { $e[] = "$n: 1 to 12 blocks"; continue; }
        foreach ($bl as $j => $b) {
            $m = "$n, block " . ($j + 1);
            if (!is_array($b) || count($b) !== 1) { $e[] = "$m: one key per block (p, ul, ol, table, note or h3)"; continue; }
            $k = array_key_first($b); $v = $b[$k];
            if ($k === 'p' || $k === 'note') { if (!is_string($v) || kb_len(kb_plain($v)) < 40 || kb_len(kb_plain($v)) > 900) $e[] = "$m: $k must be 40–900 characters"; }
            elseif ($k === 'h3') { if (!is_string($v) || kb_len($v) < 5 || kb_len($v) > 80 || $v !== kb_plain($v)) $e[] = "$m: h3 must be 5–80 characters of plain text"; }
            elseif ($k === 'ul' || $k === 'ol') { if (!is_array($v) || count($v) < 2 || count($v) > 10 || array_filter($v, fn($x) => !is_string($x) || kb_len(kb_plain($x)) < 3 || kb_len(kb_plain($x)) > 400)) $e[] = "$m: $k needs 2–10 items of 3–400 characters"; }
            elseif ($k === 'table') {
                $hd = $v['head'] ?? null; $rw = $v['rows'] ?? null;
                if (!is_array($v) || !is_array($hd) || count($hd) < 2 || count($hd) > 6 || !is_array($rw) || count($rw) < 2 || count($rw) > 20) { $e[] = "$m: table needs head (2–6 columns) and 2–20 rows"; continue; }
                foreach (array_merge([$hd], $rw) as $r) if (!is_array($r) || count($r) !== count($hd) || array_filter($r, fn($x) => !is_string($x) || kb_len($x) > 220)) { $e[] = "$m: every table row needs " . count($hd) . ' text cells of at most 220 characters'; break; }
                if (isset($v['caption']) && (!is_string($v['caption']) || kb_len($v['caption']) > 120)) $e[] = "$m: caption up to 120 characters";
                if (isset($v['num']) && (!is_array($v['num']) || array_filter($v['num'], fn($x) => !is_int($x) || $x < 1 || $x >= count($hd)))) $e[] = "$m: num lists right-aligned column numbers (1 = second column)";
                if (array_diff(array_keys($v), ['caption', 'head', 'rows', 'num'])) $e[] = "$m: unknown table key";
            } else $e[] = "$m: unknown block type $k";
        }
        if (array_diff(array_keys($s), ['id', 'nav', 'h2', 'blocks'])) $e[] = "$n: unknown key";
    }

    $faq = $a['faq'] ?? null;
    if (!is_array($faq) || count($faq) < 3 || count($faq) > 6) $e[] = 'faq: give 3 to 6 questions';
    else foreach ($faq as $i => $q) if (!is_array($q) || count($q) !== 2 || !is_string($q[0]) || !is_string($q[1]) || kb_len($q[0]) < 12 || kb_len($q[0]) > 130 || !str_ends_with($q[0], '?') || kb_len($q[1]) < 40 || kb_len($q[1]) > 520 || $q[1] !== kb_plain($q[1]) || $q[0] !== kb_plain($q[0])) $e[] = 'faq ' . ($i + 1) . ': [question ending in ?, plain answer of 40–520 characters]';

    $src = $a['sources'] ?? null; $hosts = []; $off = 0;
    if (!is_array($src) || count($src) < 3 || count($src) > 10) $e[] = 'sources: give 3 to 10';
    else foreach ($src as $i => $q) {
        if (!is_array($q) || count($q) !== 3 || array_filter($q, fn($x) => !is_string($x)) || kb_len($q[0]) < 5 || kb_len($q[0]) > 120 || kb_len($q[1]) < 5 || kb_len($q[1]) > 170 || !preg_match('~^https://[a-z0-9.-]+\.[a-z]{2,}(?:/[^\s"<>]*)?$~i', $q[2])) { $e[] = 'source ' . ($i + 1) . ': [name, what it supports, https link]'; continue; }
        $hosts[kb_site(kb_host($q[2]))] = 1; if (kb_official($q[2])) $off++;
    }
    if (is_array($src) && $off < 2) $e[] = "only $off official source(s); at least 2 must be government, embassy, university or the body that runs the programme";

    $int = 0;
    foreach (kb_texts($a) as $t) {
        foreach (kb_links($t) as [$txt, $u]) {
            if (str_starts_with($u, '/en/')) {
                $p = trim(substr(explode('#', $u)[0], 4), '/');
                if (!str_ends_with(explode('#', $u)[0], '/')) $e[] = "internal link must end with /: $u";
                elseif (!in_array($p, $known, true)) $e[] = "internal link to a page that does not exist: $u";
                else $int++;
            } elseif (preg_match('~^https://[a-z0-9.-]+\.[a-z]{2,}(?:/[^\s"<>]*)?$~i', $u)) { if (!isset($hosts[kb_site(kb_host($u))])) $e[] = "link to a site that is not in the sources list: $u"; }
            else $e[] = "link must start with /en/ or https://: $u";
        }
        foreach (KB_BANNED as $re) if (preg_match($re, $t, $m)) $e[] = 'not allowed in the text: "' . trim($m[0]) . '"';
        if (preg_match('~\]\(|\*\*|\]\[|^\s*#|`~u', kb_plain($t))) $e[] = 'leftover formatting marks (a broken link or bold): "' . mb_substr($t, 0, 50) . '…"';
        if (preg_match('~[\x{0600}-\x{06FF}]~u', $t)) $e[] = 'Arabic letters in an English article';
        if (preg_match('~[\x{0000}-\x{0008}\x{000B}\x{000C}\x{000E}-\x{001F}]~u', $t)) $e[] = 'control characters in the text';
    }
    foreach (['title', 'desc', 'h1', 'name', 'keyword'] as $k) if (is_string($a[$k] ?? null) && kb_links($a[$k])) $e[] = "$k must not contain a link";
    foreach ((array)$faq as $q) foreach ((array)$q as $x) if (is_string($x) && kb_links($x)) $e[] = 'faq must not contain links';
    if ($int < 2) $e[] = "only $int internal link(s) in the text; link to at least 2 existing /en/ pages";
    $w = kb_words($a); if ($w < 700 || $w > 2200) $e[] = "the article is $w words (allowed 700–2,200)";
    if (isset($a['related']) && (!is_array($a['related']) || count($a['related']) > 5 || array_filter($a['related'], fn($x) => !is_string($x) || !in_array($x, $known, true) || $x === ''))) $e[] = 'related: up to 5 existing page paths, e.g. "study-in-turkey" or "blog/some-article"';
    if (array_diff(array_keys($a), ['v', 'slug', 'date', 'updated', 'checked', 'country', 'name', 'keyword', 'title', 'desc', 'h1', 'lead', 'facts', 'sections', 'faq', 'sources', 'related'])) $e[] = 'unknown key at the top level: ' . implode(', ', array_diff(array_keys($a), ['v', 'slug', 'date', 'updated', 'checked', 'country', 'name', 'keyword', 'title', 'desc', 'h1', 'lead', 'facts', 'sections', 'faq', 'sources', 'related']));
    return array_values(array_unique($e));
}

function kb_table(array $t): string {
    $num = $t['num'] ?? [];
    $h = '<div class="tbl"><table>' . (isset($t['caption']) ? '<caption>' . kb_h($t['caption']) . '</caption>' : '') . '<thead><tr>';
    foreach ($t['head'] as $i => $c) $h .= '<th' . (in_array($i, $num, true) ? ' class="num"' : '') . '>' . kb_h($c) . '</th>';
    $h .= '</tr></thead><tbody>';
    foreach ($t['rows'] as $r) { $h .= '<tr>'; foreach ($r as $i => $c) $h .= $i === 0 ? '<th scope="row">' . kb_inline($c) . '</th>' : '<td' . (in_array($i, $num, true) ? ' class="num"' : '') . '>' . kb_inline($c) . '</td>'; $h .= '</tr>'; }
    return $h . '</tbody></table></div>';
}
function kb_body(array $a): string {
    $h = '';
    foreach ($a['sections'] as $s) {
        $h .= '<section id="' . kb_h($s['id']) . '"><h2>' . kb_h($s['h2']) . "</h2>\n";
        foreach ($s['blocks'] as $b) { $k = array_key_first($b); $v = $b[$k];
            $h .= match ($k) {
                'p' => '<p>' . kb_inline($v) . '</p>', 'h3' => '<h3>' . kb_h($v) . '</h3>', 'note' => '<div class="note"><p>' . kb_inline($v) . '</p></div>',
                'ul' => '<ul>' . implode('', array_map(fn($x) => '<li>' . kb_inline($x) . '</li>', $v)) . '</ul>',
                'ol' => '<ol class="steps">' . implode('', array_map(fn($x) => '<li>' . kb_inline($x) . '</li>', $v)) . '</ol>',
                'table' => kb_table($v),
            } . "\n"; }
        $h .= "</section>\n";
    }
    $h .= '<section id="faq"><h2>Common questions</h2>' . implode('', array_map(fn($q) => '<details><summary>' . kb_h($q[0]) . '</summary><p>' . kb_h($q[1]) . '</p></details>', $a['faq'])) . "</section>\n";
    $h .= '<section id="sources" class="src"><h2>Sources</h2><ul>' . implode('', array_map(fn($x) => '<li><a href="' . kb_h($x[2]) . '" target="_blank" rel="noopener nofollow">' . kb_h($x[0]) . '</a><br><span>' . kb_h($x[1]) . '</span></li>', $a['sources'])) . '</ul>'
        . '<p>Rules and fees change. We checked every figure against these sources on ' . kb_date($a['checked']) . '. Confirm on the official page before you pay or apply.</p></section>';
    return $h;
}
function kb_schema(array $a, array $org): string {
    $url = KB_BASE . '/en/blog/' . $a['slug'] . '/'; $o = KB_BASE . '/#organization'; $mod = $a['updated'] ?? $a['date'];
    $g = $org;
    $g[] = ['@type' => 'WebPage', '@id' => "$url#webpage", 'url' => $url, 'name' => $a['title'], 'description' => $a['desc'], 'inLanguage' => 'en', 'datePublished' => $a['date'], 'dateModified' => $mod,
        'isPartOf' => ['@id' => KB_BASE . '/#website'], 'breadcrumb' => ['@id' => "$url#breadcrumb"], 'publisher' => ['@id' => $o]];
    $g[] = ['@type' => 'Article', '@id' => "$url#article", 'headline' => $a['h1'], 'description' => $a['desc'], 'inLanguage' => 'en', 'datePublished' => $a['date'], 'dateModified' => $mod, 'image' => KB_OG,
        'mainEntityOfPage' => ['@id' => "$url#webpage"], 'author' => ['@id' => $o], 'publisher' => ['@id' => $o], 'about' => KB_COUNTRY[$a['country']][0], 'citation' => array_map(fn($s) => $s[2], $a['sources'])];
    $g[] = ['@type' => 'BreadcrumbList', '@id' => "$url#breadcrumb", 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => KB_BASE . '/en/'], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => KB_BASE . '/en/blog/'], ['@type' => 'ListItem', 'position' => 3, 'name' => $a['name'], 'item' => $url]]];
    $g[] = ['@type' => 'FAQPage', '@id' => "$url#faq", 'inLanguage' => 'en', 'mainEntity' => array_map(fn($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], $a['faq'])];
    return json_encode(['@context' => 'https://schema.org', '@graph' => $g], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_HEX_TAG);
}
/** Links for the «Read next» box: what the article names, then newer articles on the same country, then the two hubs. */
function kb_related(array $a, array $posts): string {
    $titles = ['study-in-turkey' => 'Study in Turkey: requirements and steps', 'private-universities-in-turkey' => 'Private universities in Turkey, with fees', 'study-cost-in-turkish-universities' => 'Tuition and living costs in Turkey',
        'study-medicine-in-turkey' => 'Medicine, dentistry and pharmacy in Turkey', 'sat-test' => 'SAT in Turkey: test centers and dates', 'yos-test' => 'TR-YÖS: dates, format and scores', 'tomer-exams' => 'TÖMER levels, duration and fees',
        'study-in-cyprus' => 'Study in Northern Cyprus', 'why-register-with-us' => 'About Kalem', 'contact-us' => 'Contact and offices', 'blog' => 'All guides and news'];
    $by = []; foreach ($posts as $p) $by['blog/' . $p['slug']] = $p;
    $pick = [];
    foreach ((array)($a['related'] ?? []) as $r) $pick[$r] = 1;
    $same = array_filter($posts, fn($p) => $p['country'] === $a['country'] && $p['slug'] !== $a['slug']); usort($same, fn($x, $y) => strcmp($y['date'], $x['date']));
    foreach (array_slice($same, 0, 3) as $p) $pick['blog/' . $p['slug']] = 1;
    foreach (($a['country'] === 'cyprus' ? ['study-in-cyprus'] : ($a['country'] === 'turkey' ? ['study-in-turkey', 'private-universities-in-turkey'] : [])) as $r) $pick[$r] = 1;
    $pick['blog'] = 1; unset($pick['blog/' . $a['slug']]);
    $h = '';
    foreach (array_slice(array_keys($pick), 0, 6) as $r) { $t = $by[$r]['name'] ?? ($titles[$r] ?? null); if ($t !== null) $h .= '<a href="/en/' . kb_h($r) . '/">' . kb_h($t) . '</a>'; }
    return '<nav aria-label="Related guides"><h2>Read next</h2>' . $h . '</nav>';
}
function kb_arurl(string $path): string { return KB_BASE . implode('/', array_map('rawurlencode', explode('/', $path))); }

/** One article → the full page. $posts: every published article's [slug, date, country, name, …], this one included. */
function kb_render(array $a, string $shell, array $org, array $posts, bool $preview = false): string {
    $url = KB_BASE . '/en/blog/' . $a['slug'] . '/'; [$cname, $ar] = KB_COUNTRY[$a['country']];
    $mod = $a['updated'] ?? $a['date'];
    $rev = 'Published ' . kb_date($a['date']) . ($mod !== $a['date'] ? '. Updated ' . kb_date($mod) : '') . '. Facts checked against official sources on ' . kb_date($a['checked']) . '.';
    $facts = '<div class="facts"><div class="wrap"><dl>' . implode('', array_map(fn($f) => '<div><dt>' . kb_h($f[1]) . '</dt><dd>' . kb_h($f[0]) . '</dd></div>', $a['facts'])) . '</dl></div></div>';
    $toc = '<nav class="toc" aria-label="On this page"><div class="wrap">' . implode('', array_map(fn($s) => '<a href="#' . kb_h($s['id']) . '">' . kb_h($s['nav']) . '</a>', $a['sections'])) . '<a href="#faq">Questions</a><a href="#sources">Sources</a></div></nav>';
    $wa = rawurlencode('Hello, I read your article "' . $a['name'] . '" and I have a question' . "\n\n(Page: EN Blog " . $a['name'] . ')');
    $h = strtr($shell, [
        '%%SCHEMA%%' => kb_schema($a, $org), '%%URL%%' => $url, '%%AR%%' => kb_arurl($ar), '%%TITLE%%' => kb_h($a['title']), '%%DESC%%' => kb_h($a['desc']), '%%CRUMB%%' => kb_h($a['name']),
        '%%H1%%' => kb_h($a['h1']), '%%LEAD%%' => kb_inline($a['lead']), '%%REV%%' => kb_h($rev), '%%FACTS%%' => $facts, '%%TOC%%' => $toc, '%%BODY%%' => kb_body($a), '%%RELATED%%' => kb_related($a, $posts), '%%WATEXT%%' => kb_h($wa),
    ]);
    if ($preview) $h = kb_preview($h);
    return $h;
}
/** The blog's front page: newest first, grouped under the page frame. */
function kb_index(array $posts, string $shell, string $today, bool $preview = false): string {
    usort($posts, fn($x, $y) => [$y['date'], $x['slug']] <=> [$x['date'], $y['slug']]);
    $list = '<section id="latest"><h2>Latest articles</h2>';
    if (!$posts) $list .= '<p>The first articles are being checked and will appear here shortly.</p>';
    else { $list .= '<div class="tbl"><table class="stack"><thead><tr><th>Article</th><th>Country</th><th>Date</th></tr></thead><tbody>';
        foreach ($posts as $p) $list .= '<tr><th scope="row"><a href="/en/blog/' . kb_h($p['slug']) . '/">' . kb_h($p['h1']) . '</a><small>' . kb_h($p['desc']) . '</small></th><td>' . kb_h(KB_COUNTRY[$p['country']][0]) . '</td><td>' . kb_h(kb_date($p['updated'] ?? $p['date'])) . '</td></tr>';
        $list .= '</tbody></table></div>'; }
    $list .= '</section>';
    $last = $posts ? max(array_map(fn($p) => $p['updated'] ?? $p['date'], $posts)) : $today;
    $h = strtr($shell, ['%%LIST%%' => $list, '%%ISO%%' => $last, '%%DATE%%' => kb_date($last)]);
    return $preview ? kb_preview($h) : $h;
}
/** Preview copy: hidden from search engines and without the tracking scripts. */
function kb_preview(string $h): string {
    $h = preg_replace('~<meta name="robots" content="[^"]*">~', '<meta name="robots" content="noindex,nofollow">', $h, 1);
    return preg_replace('~<script>(?:/\* kalem-delay|__kDelay|!function\(f,b,e,v,n,t,s\)).*?</script>\n?~s', '', $h);
}
/** A finished page must be complete: closed, tokens filled, structured data readable. */
function kb_complete(string $h): bool {
    return str_ends_with($h, "</html>\n") && !preg_match('~%%[A-Z]+%%|\{\{[^}]*\}\}~', $h) && substr_count($h, '<h1') === 1
        && preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $h, $m) && is_array(json_decode($m[1], true));
}
/** What the index and the «Read next» boxes need to remember about a published article. */
function kb_meta(array $a): array { return array_intersect_key($a, array_flip(['slug', 'date', 'updated', 'country', 'name', 'h1', 'desc', 'keyword'])); }

/** Add or refresh <url> entries. Returns the new XML, or throws when the result would not be a valid, larger-or-equal sitemap. */
function kb_sitemap(string $xml, array $urls): string {
    $before = substr_count($xml, '<loc>'); $out = $xml;
    foreach ($urls as $loc => $lastmod) {
        $q = preg_quote($loc, '~');
        if (preg_match("~<url>\s*<loc>$q</loc>.*?</url>~s", $out)) $out = preg_replace("~(<url>\s*<loc>$q</loc>)(?:\s*<lastmod>[^<]*</lastmod>)?~s", '$1<lastmod>' . $lastmod . '</lastmod>', $out, 1);
        else { if (substr_count($out, '</urlset>') !== 1) throw new RuntimeException('sitemap has no single </urlset>'); $out = str_replace('</urlset>', "  <url><loc>$loc</loc><lastmod>$lastmod</lastmod></url>\n</urlset>", $out); }
    }
    if (substr_count($out, '<loc>') < $before || substr_count($out, '<url>') !== substr_count($out, '</url>')) throw new RuntimeException('sitemap would lose entries');
    if (function_exists('simplexml_load_string')) { $prev = libxml_use_internal_errors(true); $ok = simplexml_load_string($out); libxml_use_internal_errors($prev); if ($ok === false) throw new RuntimeException('sitemap would not be valid XML'); }
    return $out;
}
