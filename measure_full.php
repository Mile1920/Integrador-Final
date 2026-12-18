<?php
$ch = curl_init('http://127.0.0.1:8000/login');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
$res = curl_exec($ch);
$info = curl_getinfo($ch);
curl_close($ch);
echo "total_time: " . $info['total_time'] . "\n";
echo "http_code: " . $info['http_code'] . "\n";
echo "size_download: " . $info['size_download'] . "\n";
echo "primary_ip: " . $info['primary_ip'] . "\n";
$bodyStart = strpos($res, "\r\n\r\n");
if ($bodyStart !== false) {
    $body = substr($res, $bodyStart + 4);
    // count assets
    preg_match_all('/<(link|script|img)[^>]+/i', $body, $m);
    echo "tags: " . count($m[0]) . "\n";
    preg_match_all('/(https?:\/\/[^\s"\'>]+)/i', $body, $ext);
    echo "external: " . count($ext[0]) . "\n";
    foreach ($ext[0] as $e) {
        echo "EXT: $e\n";
    }
}
