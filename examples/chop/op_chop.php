<?php declare(strict_types=1);

use FiiSoft\Jackdaw\Consumer\Consumers;
use FiiSoft\Jackdaw\Stream;

require_once  __DIR__ .'/../../vendor/autoload.php';

$timeStart = microtime(true);
$memoryStart = memory_get_usage();

$chunkSize = 120;

$stream = Stream::prototype(__DIR__.'/../../var/chopfile.txt')->trim();

//-----------------------------------------------------------------------------------------

//this is a good solution!
$stream = $stream->chop($chunkSize);

//this is a bad solution
//$stream = $stream->iterate(static fn(string $line): array => str_split($line))->chunk($chunkSize)->concat();

//this is a very bad solution
//$stream = $stream->map('str_split')->flat(1)->chunk($chunkSize)->concat();

//this is a horribly bad solution
//$stream = $stream->flatMap('str_split')->chunk($chunkSize)->concat();

//-----------------------------------------------------------------------------------------

$last = $stream->callOnce(Consumers::sendValueTo($first))->countIn($count)->last()->get();

echo PHP_EOL, 'number of chunks: ', $count, PHP_EOL, 'first: ', $first, PHP_EOL, 'last: ', $last, PHP_EOL;

$memoryStop = memory_get_usage();
$timeStop = microtime(true);

echo 'memory usage: ', number_format($memoryStop - $memoryStart, 0, '.', '_')
, ' (peak: ', number_format(memory_get_peak_usage(), 0, '.', '_'), ')', PHP_EOL
, 'execution time: ', ($timeStop - $timeStart), PHP_EOL;