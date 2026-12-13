<?php

declare(strict_types=1);

namespace Fnlla\Php\Queue;

use RuntimeException;

/** Local-disk, at-least-once queue. Persist the reservation before work begins. */
final class FileQueueStore implements ReliableQueueStoreInterface
{
    public function __construct(private string $directory)
    {
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException("Cannot create queue directory.");
        }
        $this->directory = (string) realpath($directory);
    }

    public function push(string $jobClass, array $payload = []): string
    {
        return $this->pushWithMetadata($jobClass, $payload);
    }

    public function pushWithMetadata(string $jobClass, array $payload = [], array $metadata = []): string
    {
        return $this->locked(function () use ($jobClass, $payload, $metadata): string {
            $id = gmdate("YmdHis") . "_" . bin2hex(random_bytes(8));
            $this->write($this->path($id), [...JobEnvelope::create($id, $jobClass, $payload, $metadata),
                "attempts" => 0, "max_attempts" => max(1, (int) config("queue.max_attempts", 1)),
                "available_at" => time(), "state" => "pending"]);
            return $id;
        });
    }

    public function pop(): ?array
    {
        return $this->locked(function (): ?array {
            $files = glob($this->directory . "/*.job") ?: [];
            sort($files);
            foreach ($files as $file) {
                try {
                    $payload = $this->read($file);
                } catch (QueuePayloadException $exception) {
                    $this->quarantine($file, "poison");
                    continue;
                }
                if (($payload["state"] ?? "pending") === "failed") {
                    $this->quarantine($file);
                    continue;
                }
                if ((int) ($payload["available_at"] ?? 0) > time()
                    || (int) ($payload["reserved_until"] ?? 0) > time()) {
                    continue;
                }
                $attempts = (int) ($payload["attempts"] ?? 0);
                $maximum = max(1, (int) ($payload["max_attempts"] ?? config("queue.max_attempts", 1)));
                if ($attempts >= $maximum) {
                    $payload["state"] = "failed";
                    $payload["last_error"] = 'attempts_exhausted';
                    $this->write($file, $payload);
                    $this->quarantine($file);
                    continue;
                }
                $payload["attempts"] = $attempts + 1;
                $payload["max_attempts"] = $maximum;
                $payload["state"] = "reserved";
                unset($payload["idempotency_claimed"]);
                $payload["reservation"] = bin2hex(random_bytes(16));
                $payload["reserved_until"] = time() + max(1, (int) config("queue.visibility_timeout_seconds", 300));
                $this->write($file, $payload);
                return array_merge($payload, ["id" => pathinfo($file, PATHINFO_FILENAME), "source" => $file]);
            }
            return null;
        });
    }

    public function complete(array $job): void
    {
        $this->locked(function () use ($job): void {
            [$file] = $this->owned($job);
            if (!unlink($file)) { throw new RuntimeException("Cannot acknowledge queued job."); }
        });
    }

    public function fail(array $job): string
    {
        return $this->locked(function () use ($job): string {
            [$file, $payload] = $this->owned($job);
            $payload["last_error"] = QueueFailure::code((string) ($job["last_error"] ?? 'job_failed'));
            unset($payload["reservation"], $payload["reserved_until"]);
            $payload["state"] = $payload["attempts"] < $payload["max_attempts"] ? "pending" : "failed";
            $payload["available_at"] = time() + max(1, (int) config("queue.retry_backoff_seconds", 30));
            $this->write($file, $payload);
            return $payload["state"] === "failed" ? $this->quarantine($file) : $file;
        });
    }

    public function reject(array $job, string $reason): string
    {
        return $this->locked(function () use ($job, $reason): string {
            [$file, $payload] = $this->owned($job);
            $payload["last_error"] = QueueFailure::code($reason);
            $payload["state"] = "failed";
            unset($payload["reservation"], $payload["reserved_until"]);
            $this->write($file, $payload);
            return $this->quarantine($file, "rejected");
        });
    }

    public function owns(array $job): bool
    {
        return $this->locked(function () use ($job): bool {
            try {
                $this->owned($job);
                return true;
            } catch (\Throwable) {
                return false;
            }
        });
    }

    public function renew(array $job, int $leaseSeconds): array
    {
        return $this->locked(function () use ($job, $leaseSeconds): array {
            [$file, $payload] = $this->owned($job);
            $payload["reserved_until"] = max((int) $payload["reserved_until"], time() + max(1, $leaseSeconds));
            if (($payload["idempotency_claimed"] ?? false) === true) {
                $path = $this->idempotencyPath((string) $this->idempotencyKey($payload));
                $record = $this->readIdempotency($path);
                $this->assertIdempotencyOwned($payload, $record);
                $record["expires_at"] = $payload["reserved_until"];
                // Persist the duplicate guard first: a failed lease write must never
                // leave a live lease whose duplicate guard expires earlier.
                $this->writeIdempotency($path, $record);
            }
            $this->write($file, $payload);
            return array_merge($payload, [
                "id" => (string) $job["id"],
                "source" => $file,
            ]);
        });
    }

    public function beginIdempotent(array $job): string
    {
        $key = $this->idempotencyKey($job);
        if ($key === null) {
            return "untracked";
        }
        return $this->locked(function () use ($job, $key): string {
            [$file, $payload] = $this->owned($job);
            $path = $this->idempotencyPath($key);
            $record = $this->readIdempotency($path);
            if (($record["state"] ?? null) === "completed" && (int) ($record["expires_at"] ?? 0) > time()) {
                return "completed";
            }
            if (($record["state"] ?? null) === "processing" && (int) ($record["expires_at"] ?? 0) > time()) {
                return "busy";
            }
            $this->writeIdempotency($path, [
                "state" => "processing",
                "reservation" => (string) ($job["reservation"] ?? ""),
                "expires_at" => (int) $payload["reserved_until"],
            ]);
            $payload["idempotency_claimed"] = true;
            $this->write($file, $payload);
            return "claimed";
        });
    }

    public function completeIdempotent(array $job): void
    {
        $key = $this->idempotencyKey($job);
        if ($key === null) {
            return;
        }
        $this->locked(function () use ($job, $key): void {
            $this->owned($job);
            $path = $this->idempotencyPath($key);
            $record = $this->readIdempotency($path);
            $this->assertIdempotencyOwned($job, $record);
            $this->writeIdempotency($path, [
                "state" => "completed",
                "expires_at" => time() + max(1, (int) config("queue.idempotency_ttl_seconds", 86400)),
            ]);
        });
    }

    public function releaseIdempotent(array $job): void
    {
        $key = $this->idempotencyKey($job);
        if ($key === null) {
            return;
        }
        $this->locked(function () use ($job, $key): void {
            $path = $this->idempotencyPath($key);
            $record = $this->readIdempotency($path);
            if (($record["state"] ?? null) === "processing"
                && hash_equals((string) ($record["reservation"] ?? ""), (string) ($job["reservation"] ?? ""))) {
                @unlink($path);
            }
        });
    }

    public function pendingCount(): int
    {
        return $this->locked(function (): int {
            return count(array_filter(glob($this->directory . "/*.job") ?: [],
                fn (string $file): bool => ($this->read($file)["state"] ?? "pending") !== "failed"));
        });
    }

    public function failedCount(): int
    {
        return $this->locked(function (): int {
            $count = count(glob($this->directory . "/failed/*.failed.job") ?: []);
            foreach (glob($this->directory . "/*.job") ?: [] as $file) {
                if (($this->read($file)["state"] ?? "pending") === "failed") { $count++; }
            }
            return $count;
        });
    }

    private function owned(array $job): array
    {
        $file = $this->path((string) ($job["id"] ?? ""));
        $payload = is_file($file) ? $this->read($file) : [];
        if (($payload["state"] ?? "") !== "reserved" || !is_string($job["reservation"] ?? null)
            || !hash_equals((string) ($payload["reservation"] ?? ""), $job["reservation"])
            || (int) ($payload["reserved_until"] ?? 0) <= time()) {
            throw new RuntimeException("Queue reservation is missing, expired or owned by another worker.");
        }
        return [$file, $payload];
    }

    private function path(string $id): string
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/D', $id) !== 1) { throw new RuntimeException("Invalid queued job ID."); }
        return $this->directory . DIRECTORY_SEPARATOR . $id . ".job";
    }

    private function read(string $file): array
    {
        if (is_link($file)) { throw new QueuePayloadException("Unsafe queued job file."); }
        $contents = @file_get_contents($file, false, null, 0, 2097153);
        if (!is_string($contents) || strlen($contents) > 2097152) {
            throw new QueuePayloadException("Unsafe queued job file.");
        }
        try {
            $payload = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new QueuePayloadException("Invalid queued job JSON.", 0, $exception);
        }
        if (!is_array($payload)) {
            throw new QueuePayloadException("Invalid queued job payload.");
        }
        return JobEnvelope::normalize(
            $payload,
            (bool) config("queue.accept_legacy_payloads", true),
            pathinfo($file, PATHINFO_FILENAME)
        );
    }

    private function write(string $file, array $payload): void
    {
        if (is_link($file)) { throw new RuntimeException("Queue files cannot be symbolic links."); }
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (strlen($json) > 2097152) { throw new RuntimeException("Queued job exceeds 2 MiB."); }
        $temporary = tempnam($this->directory, ".job-");
        if ($temporary === false) { throw new RuntimeException("Cannot stage queued job."); }
        try {
            if (file_put_contents($temporary, $json) !== strlen($json) || !rename($temporary, $file)) {
                throw new RuntimeException("Cannot persist queued job.");
            }
        } finally {
            if (is_file($temporary)) { unlink($temporary); }
        }
    }

    private function quarantine(string $file, string $suffix = "failed"): string
    {
        $directory = $this->directory . "/failed";
        if (is_link($directory)) { throw new RuntimeException("Failed queue directory cannot be a symbolic link."); }
        if (!is_dir($directory) && !mkdir($directory, 0700) && !is_dir($directory)) {
            throw new RuntimeException("Cannot create failed queue directory.");
        }
        $destination = $directory . "/" . pathinfo($file, PATHINFO_FILENAME) . "." . $suffix . ".failed.job";
        if (file_exists($destination) || !rename($file, $destination)) {
            throw new RuntimeException("Cannot quarantine queued job.");
        }
        return $destination;
    }

    private function locked(callable $operation): mixed
    {
        $path = $this->directory . "/.queue.lock";
        if (is_link($path)) { throw new RuntimeException("Queue lock cannot be a symbolic link."); }
        $lock = fopen($path, "c+b");
        if ($lock === false) { throw new RuntimeException("Cannot open queue lock."); }
        try {
            if (!flock($lock, LOCK_EX)) { throw new RuntimeException("Cannot lock queue."); }
            clearstatcache();
            return $operation();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function idempotencyKey(array $job): ?string
    {
        $value = $job["context"]["idempotency_key"] ?? null;
        if (!is_string($value) || $value === "") {
            return null;
        }
        return hash("sha256", implode("\0", [
            (string) ($job["job_type"] ?? ""),
            (string) ($job["job_version"] ?? ""),
            (string) ($job["context"]["tenant_id"] ?? ""),
            $value,
        ]));
    }

    /** Delete only expired completion receipts, under the same lock as workers. */
    public function pruneCompletedIdempotency(int $limit = 100, ?int $now = null): int
    {
        $limit = max(1, min(1000, $limit));
        $now ??= time();
        return $this->locked(function () use ($limit, $now): int {
            $directory = $this->directory . DIRECTORY_SEPARATOR . "idempotency";
            if (!is_dir($directory)) { return 0; }
            if (is_link($directory)) { throw new RuntimeException("Unsafe idempotency directory."); }
            $files = glob($directory . "/*.json") ?: [];
            sort($files);
            $cursorPath = $this->directory . DIRECTORY_SEPARATOR . ".idempotency-prune-cursor";
            if (is_link($cursorPath)) { throw new RuntimeException("Unsafe housekeeping cursor."); }
            $cursorBytes = is_file($cursorPath) ? @file_get_contents($cursorPath, false, null, 0, 71) : '';
            if (!is_string($cursorBytes) || strlen($cursorBytes) > 70) {
                throw new RuntimeException('Housekeeping cursor exceeds the size limit or is unreadable.');
            }
            $cursor = trim($cursorBytes);
            if ($cursor !== '' && preg_match('/^[a-f0-9]{64}\.json$/D', $cursor) !== 1) {
                throw new RuntimeException('Invalid housekeeping cursor.');
            }
            $remaining = array_values(array_filter($files, static fn (string $file): bool => basename($file) > $cursor));
            $batch = array_slice($remaining === [] ? $files : $remaining, 0, $limit);
            $removed = 0;
            foreach ($batch as $file) {
                if (is_link($file) || preg_match('/^[a-f0-9]{64}\.json$/D', basename($file)) !== 1) { continue; }
                $record = $this->readIdempotency($file);
                // Never delete processing reservations, unknown formats or locks.
                if (($record["state"] ?? null) === "completed" && is_int($record["expires_at"] ?? null)
                    && $record["expires_at"] <= $now && unlink($file)) { ++$removed; }
            }
            $cursor = $batch === [] ? "" : basename($batch[array_key_last($batch)]);
            if (file_put_contents($cursorPath, $cursor, LOCK_EX) !== strlen($cursor)) {
                throw new RuntimeException("Cannot persist housekeeping cursor.");
            }
            return $removed;
        });
    }

    private function assertIdempotencyOwned(array $job, array $record): void
    {
        if (($record["state"] ?? null) !== "processing"
            || (int) ($record["expires_at"] ?? 0) <= time()
            || !hash_equals((string) ($record["reservation"] ?? ""), (string) ($job["reservation"] ?? ""))) {
            throw new RuntimeException("Queue idempotency claim is expired, missing or owned by another worker.");
        }
    }

    private function idempotencyPath(string $key): string
    {
        $directory = $this->directory . DIRECTORY_SEPARATOR . "idempotency";
        if (is_link($directory)) {
            throw new RuntimeException("Queue idempotency directory cannot be a symbolic link.");
        }
        if (!is_dir($directory) && !mkdir($directory, 0700) && !is_dir($directory)) {
            throw new RuntimeException("Cannot create queue idempotency directory.");
        }
        return $directory . DIRECTORY_SEPARATOR . $key . ".json";
    }

    private function readIdempotency(string $path): array
    {
        if (!is_file($path) || is_link($path)) {
            return [];
        }
        $contents = @file_get_contents($path, false, null, 0, 65537);
        if (!is_string($contents) || strlen($contents) > 65536) {
            throw new RuntimeException('Queue idempotency record exceeds the size limit or is unreadable.');
        }
        $record = json_decode($contents, true);
        return is_array($record) ? $record : [];
    }

    private function writeIdempotency(string $path, array $record): void
    {
        $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        if (strlen($json) > 65536) { throw new RuntimeException('Queue idempotency record exceeds the size limit.'); }
        $temporary = tempnam(dirname($path), ".idempotency-");
        if ($temporary === false) {
            throw new RuntimeException("Cannot stage queue idempotency record.");
        }
        try {
            if (file_put_contents($temporary, $json) !== strlen($json) || !rename($temporary, $path)) {
                throw new RuntimeException("Cannot persist queue idempotency record.");
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
