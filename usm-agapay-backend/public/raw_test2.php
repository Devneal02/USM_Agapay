<?php
$raw = file_get_contents('php://input');
echo "Length: " . strlen($raw) . PHP_EOL;
echo "Hex: " . bin2hex($raw) . PHP_EOL;
echo "Raw: [" . $raw . "]" . PHP_EOL;
echo "Content-Type: [" . ($_SERVER['CONTENT_TYPE'] ?? 'not set') . "]" . PHP_EOL;
echo "Method: [" . $_SERVER['REQUEST_METHOD'] . "]" . PHP_EOL;
