<?php

declare(strict_types=1);

if (!function_exists('config')) { require_once dirname(__DIR__) . '/vendor/autoload.php'; }

use Fnlla\Php\Cache\FileCacheStore;
use Fnlla\Php\Cache\PhpCacheSerializer;
use Fnlla\Php\Queue\FileQueueStore;
use Fnlla\Php\Queue\JobEnvelope;

function bounded_check(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}

function bounded_rejects(callable $operation, string $message): void
{
    try { $operation(); } catch (RuntimeException) { return; }
    throw new RuntimeException($message);
}

$boundedRoot = sys_get_temp_dir() . '/fnlla-bounded-' . bin2hex(random_bytes(8));
mkdir($boundedRoot, 0700);
$boundedConfig = config();
try {
    $serializer = new PhpCacheSerializer();
    $ordinary = ['value' => ['name' => 'Synthetic', 'enabled' => false], 'expires_at' => time() + 60];
    bounded_check($serializer->unserialize(serialize($ordinary)) === $ordinary, 'Legacy scalar arrays must remain readable.');
    $cyclic = []; $cyclic['self'] = &$cyclic;
    bounded_check($serializer->unserialize(serialize($cyclic)) === null, 'Recursive references must be rejected.');
    $deep = 'leaf';
    for ($index = 0; $index < 70; ++$index) { $deep = [$deep]; }
    bounded_check($serializer->unserialize(serialize($deep)) === null, 'Excessive depth must be rejected.');
    $repeated = ['leaf'];
    for ($index = 0; $index < 25; ++$index) { $previous = $repeated; $repeated = [&$previous, &$previous]; unset($previous); }
    bounded_check($serializer->unserialize(serialize($repeated)) === null, 'Repeated reference graphs must have bounded traversal.');
    bounded_check($serializer->unserialize(serialize(['nested' => new stdClass()])) === null, 'Objects must remain blocked.');

    config_set('cache.file_max_bytes', 128);
    $cache = new FileCacheStore($boundedRoot . '/cache');
    $cache->put('entry', 'old');
    $cachePath = $boundedRoot . '/cache/' . sha1('entry') . '.cache';
    $before = file_get_contents($cachePath);
    bounded_rejects(static fn() => $cache->put('entry', str_repeat('x', 129)), 'Oversized writes must be rejected.');
    bounded_check(file_get_contents($cachePath) === $before, 'Rejected writes must preserve the old cache entry.');
    file_put_contents($cachePath, str_pad('{"expires_at":4102444800,"value":"boundary"}', 128));
    bounded_check($cache->get('entry') === 'boundary', 'An exactly bounded cache entry must be readable.');
    file_put_contents($cachePath, str_pad('{"expires_at":4102444800,"value":"too large"}', 129));
    bounded_check($cache->get('entry', 'miss') === 'miss', 'Oversized cache entries must be misses.');
    bounded_rejects(static fn() => $cache->increment('entry'), 'Oversized counters must fail closed.');
    bounded_check(filesize($cachePath) === 129, 'Failed counters must preserve the original entry.');
    foreach ([0, -1, PHP_INT_MAX, '128'] as $invalidLimit) {
        config_set('cache.file_max_bytes', $invalidLimit);
        bounded_rejects(static fn() => new FileCacheStore($boundedRoot . '/cache'), 'Invalid byte limits must be rejected.');
    }
    config_set('cache.file_max_bytes', 8388608);
    $queue = new FileQueueStore($boundedRoot . '/queue');
    $read = new ReflectionMethod(FileQueueStore::class, 'read');
    $jobPath = $boundedRoot . '/queue/bounded.job';
    $envelope = JobEnvelope::create('bounded', 'SyntheticJob', []);
    $json = json_encode($envelope, JSON_THROW_ON_ERROR);
    file_put_contents($jobPath, str_pad($json, 2097152));
    bounded_check($read->invoke($queue, $jobPath)['id'] === 'bounded', 'The existing 2 MiB queue boundary must remain accepted.');
    file_put_contents($jobPath, str_pad($json, 2097153));
    bounded_rejects(static fn() => $read->invoke($queue, $jobPath), 'Oversized jobs must be rejected before decoding.');
    $receipt = new ReflectionMethod(FileQueueStore::class, 'readIdempotency');
    $receiptPath = $boundedRoot . '/queue/receipt.json';
    file_put_contents($receiptPath, str_pad('{"state":"completed"}', 65536));
    bounded_check($receipt->invoke($queue, $receiptPath)['state'] === 'completed', 'Exactly bounded receipts must remain readable.');
    file_put_contents($receiptPath, str_pad('{"state":"completed"}', 65537));
    bounded_rejects(static fn() => $receipt->invoke($queue, $receiptPath), 'Oversized idempotency records must fail closed.');
    mkdir($boundedRoot . '/queue/idempotency');
    $completedPath = $boundedRoot . '/queue/idempotency/' . str_repeat('a', 64) . '.json';
    $cursorPath = $boundedRoot . '/queue/.idempotency-prune-cursor';
    $completed = '{"state":"completed","expires_at":1}';
    file_put_contents($completedPath, $completed);
    $validCursor = str_repeat('b', 64) . ".json\n";
    file_put_contents($cursorPath, $validCursor . 'x');
    bounded_rejects(static fn() => $queue->pruneCompletedIdempotency(1, 2), 'A valid cursor prefix must not hide oversized content.');
    bounded_check(file_get_contents($completedPath) === $completed, 'Rejected housekeeping must preserve receipts.');
    bounded_check(file_get_contents($cursorPath) === $validCursor . 'x', 'Rejected housekeeping must preserve the cursor.');
    file_put_contents($cursorPath, $validCursor);
    bounded_check($queue->pruneCompletedIdempotency(1, 2) === 1, 'An exactly bounded cursor must retain housekeeping behavior.');
    echo "Bounded storage: cyclic/deep/shared references, legacy compatibility, exact byte limits, counter and write preservation passed.\n";
} finally {
    $GLOBALS['fnlla_config'] = $GLOBALS['fnlla_php_config'] = $boundedConfig;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($boundedRoot, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($iterator as $entry) {
        if ($entry->isDir() && !$entry->isLink()) { rmdir($entry->getPathname()); }
        else { unlink($entry->getPathname()); }
    }
    rmdir($boundedRoot);
}
