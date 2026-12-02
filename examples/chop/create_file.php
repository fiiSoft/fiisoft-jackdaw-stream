<?php declare(strict_types=1);

use FiiSoft\Jackdaw\Producer\Producers;

require_once __DIR__.'/../../vendor/autoload.php';

$minLineLength = 1;
$maxLineLength = 100_000;
$numberOfRows = 10_000;
$showDotEvery = $numberOfRows / 100;

$pattern = 'qwertyuiopasdfghjklzxcvbnmQWERTYUIOPASDFGHJKLZXCVBNM';
$pattern = \str_repeat($pattern, (int) ceil($maxLineLength / strlen($pattern)));
$pattern = substr($pattern, 0, $maxLineLength);

$file = fopen(__DIR__.'/../../var/chopfile.txt', 'wb');
$count = 0;

Producers::sequentialInt()
    ->stream()
    ->map(static fn(): int => \mt_rand($minLineLength, $maxLineLength))
    ->map(fn(int $length): string => substr($pattern, 0, $length))
    ->call(static function (string $record) use ($file) {
        fwrite($file, $record."\n");
    })
    ->call(static function () use (&$count, $showDotEvery) {
        if (++$count === $showDotEvery) {
            $count = 0;
            echo '.';
        }
    })
    ->limit($numberOfRows)
    ->run();

fclose($file);

echo PHP_EOL;
