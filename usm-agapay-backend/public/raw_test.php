<?php
echo "POST: " . json_encode($_POST) . PHP_EOL;
echo "RAW: " . file_get_contents('php://input') . PHP_EOL;
echo "Content-Type: " . ($_SERVER['CONTENT_TYPE'] ?? 'not set') . PHP_EOL;
echo "Method: " . $_SERVER['REQUEST_METHOD'] . PHP_EOL;
