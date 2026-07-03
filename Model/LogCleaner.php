<?php
declare(strict_types=1);

namespace RakeshJakhar\LogCleaner\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Driver\File as FileDriver;
use Psr\Log\LoggerInterface;
use RakeshJakhar\LogCleaner\Model\LogCleaner\CleanupResult;

/**
 * Scans var/log for files matching the configured patterns and either truncates or deletes
 * the ones older than the configured retention period.
 */
class LogCleaner
{
    private const MAX_TRACKED_FILES = 200;

    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly FileDriver $fileDriver,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * @param bool|null $forceDryRun Overrides the admin "Dry Run" setting for this run only (used by the CLI command).
     */
    public function execute(?bool $forceDryRun = null): CleanupResult
    {
        $startedAt = new \DateTimeImmutable();

        $logDir = rtrim($this->filesystem->getDirectoryRead(DirectoryList::LOG)->getAbsolutePath(), '/');
        $dryRun = $forceDryRun ?? $this->config->isDryRun();
        $retentionSeconds = $this->config->getRetentionDays() * 86400;
        $patterns = $this->config->getFilePatterns();
        // logcleaner.log is always excluded so the module never truncates its own run log mid-execution.
        $excluded = array_merge($this->config->getExcludedFiles(), ['logcleaner.log']);
        $recursive = $this->config->includeSubdirectories();
        $mode = $this->config->getMode();

        $scanned = 0;
        $cleaned = 0;
        $skipped = 0;
        $bytesFreed = 0;
        $cleanedFiles = [];
        $errors = [];

        $this->logger->info(sprintf(
            '[LogCleaner] Starting cleanup dir=%s dryRun=%s retentionDays=%d mode=%s patterns=%s recursive=%s',
            $logDir,
            $dryRun ? 'yes' : 'no',
            $this->config->getRetentionDays(),
            $mode,
            implode(',', $patterns),
            $recursive ? 'yes' : 'no'
        ));

        foreach ($this->collectFiles($logDir, $recursive, $patterns) as $filePath) {
            $scanned++;
            $baseName = basename($filePath);

            if (in_array($baseName, $excluded, true)) {
                $skipped++;
                continue;
            }

            try {
                $stat = $this->fileDriver->stat($filePath);
            } catch (\Throwable $e) {
                $errors[] = $baseName . ': ' . $e->getMessage();
                $this->logger->error(
                    sprintf('[LogCleaner] Failed to stat %s: %s', $filePath, $e->getMessage()),
                    ['exception' => $e]
                );
                continue;
            }

            $age = time() - (int) ($stat['mtime'] ?? time());
            if ($age < $retentionSeconds) {
                $skipped++;
                continue;
            }

            $size = (int) ($stat['size'] ?? 0);

            try {
                if (!$dryRun) {
                    if ($mode === Config::MODE_DELETE) {
                        $this->fileDriver->deleteFile($filePath);
                    } else {
                        $this->fileDriver->filePutContents($filePath, '');
                    }
                }

                $cleaned++;
                $bytesFreed += $size;
                if (count($cleanedFiles) < self::MAX_TRACKED_FILES) {
                    $cleanedFiles[] = ltrim(substr($filePath, strlen($logDir)), '/');
                }
            } catch (\Throwable $e) {
                $errors[] = $baseName . ': ' . $e->getMessage();
                $this->logger->error(
                    sprintf('[LogCleaner] Failed to %s %s: %s', $mode, $filePath, $e->getMessage()),
                    ['exception' => $e]
                );
            }
        }

        $finishedAt = new \DateTimeImmutable();

        $result = new CleanupResult(
            $scanned,
            $cleaned,
            $skipped,
            $bytesFreed,
            $cleanedFiles,
            $errors,
            $dryRun,
            $startedAt,
            $finishedAt
        );

        $this->logger->info(sprintf(
            '[LogCleaner] Finished cleanup scanned=%d cleaned=%d skipped=%d bytesFreed=%s errors=%d duration=%.2fs',
            $scanned,
            $cleaned,
            $skipped,
            $result->getHumanReadableBytesFreed(),
            count($errors),
            $result->getDurationSeconds()
        ));

        if ($errors) {
            $this->logger->warning('[LogCleaner] Errors encountered: ' . implode('; ', $errors));
        }

        return $result;
    }

    /**
     * @param string[] $patterns
     * @return iterable<string>
     */
    private function collectFiles(string $dir, bool $recursive, array $patterns): iterable
    {
        if (!$this->fileDriver->isDirectory($dir)) {
            return;
        }

        try {
            $entries = $this->fileDriver->readDirectory($dir);
        } catch (\Throwable $e) {
            // A single unreadable subdirectory (permissions, race with log rotation, etc.) should
            // not abort the whole scan - skip it and keep going.
            $this->logger->warning(
                sprintf('[LogCleaner] Failed to read directory %s: %s', $dir, $e->getMessage()),
                ['exception' => $e]
            );

            return;
        }

        foreach ($entries as $path) {
            if ($this->fileDriver->isDirectory($path)) {
                if ($recursive) {
                    yield from $this->collectFiles($path, $recursive, $patterns);
                }
                continue;
            }

            if ($this->matchesPatterns(basename($path), $patterns)) {
                yield $path;
            }
        }
    }

    /**
     * @param string[] $patterns
     */
    private function matchesPatterns(string $fileName, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $fileName)) {
                return true;
            }
        }

        return false;
    }
}
