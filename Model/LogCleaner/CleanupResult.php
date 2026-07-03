<?php
declare(strict_types=1);

namespace RakeshJakhar\LogCleaner\Model\LogCleaner;

class CleanupResult
{
    /**
     * @param string[] $cleanedFiles Relative paths (within var/log) that were cleaned, capped by the caller.
     * @param string[] $errors Human-readable "filename: message" entries for files that could not be cleaned.
     */
    public function __construct(
        private readonly int $scanned,
        private readonly int $cleaned,
        private readonly int $skipped,
        private readonly int $bytesFreed,
        private readonly array $cleanedFiles,
        private readonly array $errors,
        private readonly bool $dryRun,
        private readonly \DateTimeImmutable $startedAt,
        private readonly \DateTimeImmutable $finishedAt
    ) {
    }

    public function getScanned(): int
    {
        return $this->scanned;
    }

    public function getCleaned(): int
    {
        return $this->cleaned;
    }

    public function getSkipped(): int
    {
        return $this->skipped;
    }

    public function getBytesFreed(): int
    {
        return $this->bytesFreed;
    }

    /**
     * @return string[]
     */
    public function getCleanedFiles(): array
    {
        return $this->cleanedFiles;
    }

    /**
     * @return string[]
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function isDryRun(): bool
    {
        return $this->dryRun;
    }

    public function getStartedAt(): \DateTimeImmutable
    {
        return $this->startedAt;
    }

    public function getFinishedAt(): \DateTimeImmutable
    {
        return $this->finishedAt;
    }

    public function getDurationSeconds(): float
    {
        return (float) ($this->finishedAt->format('U.u') - $this->startedAt->format('U.u'));
    }

    public function getHumanReadableBytesFreed(): string
    {
        return self::formatBytes($this->bytesFreed);
    }

    public static function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 B';
        }

        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = min((int) floor(log($bytes, 1024)), count($units) - 1);
        $value = $bytes / (1024 ** $power);

        return round($value, 2) . ' ' . $units[$power];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'scanned' => $this->scanned,
            'cleaned' => $this->cleaned,
            'skipped' => $this->skipped,
            'bytes_freed' => $this->bytesFreed,
            'bytes_freed_human' => $this->getHumanReadableBytesFreed(),
            'errors' => $this->errors,
            'dry_run' => $this->dryRun,
            'started_at' => $this->startedAt->format(DATE_ATOM),
            'finished_at' => $this->finishedAt->format(DATE_ATOM),
            'duration_seconds' => $this->getDurationSeconds(),
        ];
    }
}
