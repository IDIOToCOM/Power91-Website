<?php

$source = __DIR__ . '/../assets/styles/app.monolith.css';
if (!is_file($source)) {
    copy(__DIR__ . '/../assets/styles/app.css', $source);
}
$src = file($source, FILE_IGNORE_NEW_LINES);
$n = count($src);
$outDir = __DIR__ . '/../public/styles';
$assetsDir = __DIR__ . '/../assets/styles';
if (!is_dir($outDir)) {
    mkdir($outDir, 0777, true);
}

$files = [
    'app.css' => [[1, 71]],
    'layout.css' => [[72, 231], [233, 515], [940, 981]],
    'components.css' => [[517, 787], [832, 850]],
    'home.css' => [[1618, 1708]],
    'schedule.css' => [[793, 830]],
    'team.css' => [[789, 792], [852, 870]],
    'about.css' => [[872, 901]],
    'contact.css' => [[903, 938]],
    'news.css' => [[1710, 2108], [1988, 1994]],
    'login.css' => [[983, 1052]],
    'admin_sidebar.css' => [[1054, 1230], [1580, 1612]],
    'adminpanel.css' => [[1232, 1578], [1614, 1616]],
    'responsive.css' => [[2110, $n]],
];

$covered = [];
foreach ($files as $name => $ranges) {
    $chunks = [];
    foreach ($ranges as [$a, $b]) {
        for ($i = $a; $i <= $b; ++$i) {
            $covered[$i] = true;
        }
        $chunks[] = implode("\n", array_slice($src, $a - 1, $b - $a + 1));
    }
    $content = implode("\n\n", $chunks) . "\n";
    file_put_contents($outDir . '/' . $name, $content);
    file_put_contents($assetsDir . '/' . $name, $content);
}

$missing = [];
for ($i = 1; $i <= $n; ++$i) {
    if (empty($covered[$i]) && trim($src[$i - 1]) !== '') {
        $missing[] = $i;
    }
}

fwrite(STDOUT, "lines: {$n}\n");
fwrite(STDOUT, 'uncovered non-empty: ' . implode(', ', $missing) . "\n");