<?php
/**
 * Kalem English blog — the writer's checks. The same rules run again on the server before anything is published.
 *
 *   php tools/kb.php check articles/2026-12-25-some-slug.json    problems, or OK with the word count
 *   php tools/kb.php index                                       checks every article and rewrites index.json
 *   php tools/kb.php render /tmp/out                             builds every article and the front page into a folder, to look at
 */
declare(strict_types=1);
require __DIR__ . '/kb-lib.php';
date_default_timezone_set('Europe/Istanbul');
$R = dirname(__DIR__); $cmd = $argv[1] ?? ''; $today = getenv('KB_TODAY') ?: date('Y-m-d');
function all(string $R): array {
    $o = [];
    foreach (glob("$R/articles/*.json") as $f) {
        if (!preg_match('~^(\d{4}-\d{2}-\d{2})-([a-z0-9-]{3,70})\.json$~', basename($f), $m)) { fwrite(STDERR, 'bad file name: ' . basename($f) . " (use YYYY-MM-DD-slug.json)\n"); exit(1); }
        $raw = (string)file_get_contents($f); $o[$m[2]] = ['file' => 'articles/' . basename($f), 'slug' => $m[2], 'date' => $m[1], 'sha256' => hash('sha256', $raw), 'a' => json_decode($raw, true)];
    }
    uasort($o, fn($x, $y) => [$x['date'], $x['slug']] <=> [$y['date'], $y['slug']]); return $o;
}
function problems(array $it, array $all, string $today): array {
    $a = $it['a']; if (!is_array($a)) return ['not valid JSON: ' . json_last_error_msg()];
    $e = [];
    if (($a['slug'] ?? '') !== $it['slug']) $e[] = 'slug in the file differs from the file name';
    if (($a['date'] ?? '') !== $it['date']) $e[] = 'date in the file differs from the file name';
    $known = KB_STATIC; foreach ($all as $s => $o) if ($s !== $it['slug'] && $o['date'] <= $it['date']) $known[] = "blog/$s";
    $e = array_merge($e, kb_validate($a, $known, max($today, $it['date'])));
    foreach ($all as $s => $o) if ($s !== $it['slug'] && is_array($o['a']) && (mb_strtolower($o['a']['keyword'] ?? '') === mb_strtolower((string)($a['keyword'] ?? '')) || ($o['a']['title'] ?? '') === ($a['title'] ?? null))) $e[] = "same keyword or title as $s";
    return array_values(array_unique($e));
}
$all = all($R);
if ($cmd === 'check') {
    $f = basename($argv[2] ?? ''); $it = null; foreach ($all as $o) if (basename($o['file']) === $f) $it = $o;
    if (!$it) { fwrite(STDERR, "file not found in articles/: $f\n"); exit(1); }
    $e = problems($it, $all, $today);
    if ($e) { echo "NOT READY — {$it['slug']}:\n  - " . implode("\n  - ", $e) . "\n"; exit(1); }
    echo "OK — {$it['slug']}: " . kb_words($it['a']) . ' words, ' . count($it['a']['sources']) . ' sources (' . count(array_filter($it['a']['sources'], fn($s) => kb_official($s[2]))) . " official)\n"; exit(0);
}
if ($cmd === 'index') {
    $bad = 0; foreach ($all as $it) { $e = problems($it, $all, $today); if ($e) { $bad++; echo "NOT READY — {$it['slug']}:\n  - " . implode("\n  - ", $e) . "\n"; } }
    if ($bad) { echo "index.json not changed.\n"; exit(1); }
    $ix = ['v' => 1, 'articles' => array_values(array_map(fn($o) => ['file' => $o['file'], 'slug' => $o['slug'], 'date' => $o['date'], 'sha256' => $o['sha256']], $all))];
    file_put_contents("$R/index.json", json_encode($ix, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n"); echo 'index.json: ' . count($all) . " article(s)\n"; exit(0);
}
if ($cmd === 'render') {
    $out = rtrim($argv[2] ?? '', '/'); if ($out === '') { fwrite(STDERR, "give an output folder\n"); exit(1); }
    $shellA = file_get_contents("$R/tools/shell/article.html"); $shellI = file_get_contents("$R/tools/shell/index.html"); $org = json_decode(file_get_contents("$R/tools/shell/org.json"), true);
    $posts = array_values(array_map(fn($o) => kb_meta($o['a']), array_filter($all, fn($o) => is_array($o['a']))));
    foreach ($all as $it) { if (!is_array($it['a'])) continue; $h = kb_render($it['a'], $shellA, $org, $posts, true); if (!kb_complete($h)) { echo "incomplete page: {$it['slug']}\n"; exit(1); }
        @mkdir("$out/en/blog/{$it['slug']}", 0755, true); file_put_contents("$out/en/blog/{$it['slug']}/index.html", $h); }
    @mkdir("$out/en/blog", 0755, true); file_put_contents("$out/en/blog/index.html", kb_index($posts, $shellI, $today, true)); echo 'rendered ' . count($all) . " article(s) to $out/en/blog/\n"; exit(0);
}
fwrite(STDERR, "usage: php tools/kb.php check <file> | index | render <folder>\n"); exit(1);
