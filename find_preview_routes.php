<?php
$c = file_get_contents('routes.json');
$c = trim($c);
$c = mb_convert_encoding($c, 'UTF-8', 'UTF-16');
$data = json_decode($c, true);
if (is_array($data)) {
    foreach ($data as $r) {
        $uri = $r['uri'] ?? '';
        if (strpos($uri, 'resources/') === 0 && strpos($uri, 'preview') !== false) {
            echo $r['method'] . ' ' . $uri . ' -> ' . ($r['name'] ?? 'no name') . ' | middleware: ' . implode(',', $r['middleware'] ?? []) . ' | action: ' . ($r['action'] ?? 'no action') . PHP_EOL;
        }
    }
}
