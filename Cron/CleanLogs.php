<?php
declare(strict_types=1);

namespace RakeshJakhar\LogCleaner\Cron;

use Psr\Log\LoggerInterface;
use RakeshJakhar\LogCleaner\Model\Config;
use RakeshJakhar\LogCleaner\Model\EmailNotifier;
use RakeshJakhar\LogCleaner\Model\LogCleaner;

class CleanLogs
{
    public function __construct(
        private readonly Config $config,
        private readonly LogCleaner $logCleaner,
        private readonly EmailNotifier $emailNotifier,
        private readonly LoggerInterface $logger
    ) {
    }

    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            $this->logger->info('[LogCleaner] Cron skipped - module disabled in configuration.');
            return;
        }

        try {
            $result = $this->logCleaner->execute();

            if ($this->config->isNotificationEnabled()) {
                $this->emailNotifier->send($result);
            }
        } catch (\Throwable $e) {
            $this->logger->critical(
                '[LogCleaner] Cron run failed: ' . $e->getMessage(),
                ['exception' => $e]
            );

            // Rethrow so Magento's own cron schedule (System > Cron Schedule) also records the
            // failure instead of silently showing a successful run that did nothing.
            throw $e;
        }
    }
}
