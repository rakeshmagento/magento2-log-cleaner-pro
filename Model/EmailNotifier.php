<?php
declare(strict_types=1);

namespace RakeshJakhar\LogCleaner\Model;

use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use RakeshJakhar\LogCleaner\Model\LogCleaner\CleanupResult;

class EmailNotifier
{
    public function __construct(
        private readonly TransportBuilder $transportBuilder,
        private readonly StateInterface $inlineTranslation,
        private readonly StoreManagerInterface $storeManager,
        private readonly State $appState,
        private readonly Config $config,
        private readonly LoggerInterface $logger
    ) {
    }

    public function send(CleanupResult $result): void
    {
        $recipient = $this->config->getRecipientEmail();
        if (!$recipient) {
            $this->logger->warning('[LogCleaner] Notification skipped - no recipient email configured.');
            return;
        }

        try {
            // Cron and bin/magento never set an area code the way the HTTP front controller does,
            // but the email template/design layer requires one to be set before it can render.
            try {
                $this->appState->setAreaCode(Area::AREA_FRONTEND);
            } catch (LocalizedException $e) {
                // Area code was already set by this or an earlier process in the same request - fine.
            }

            $store = $this->storeManager->getStore();

            $this->inlineTranslation->suspend();

            $this->transportBuilder->setTemplateIdentifier($this->config->getEmailTemplate())
                ->setTemplateOptions([
                    'area' => Area::AREA_FRONTEND,
                    'store' => $store->getId(),
                ])
                ->setTemplateVars([
                    'store_name' => $store->getFrontendName(),
                    'dry_run' => $result->isDryRun(),
                    'scanned' => $result->getScanned(),
                    'cleaned' => $result->getCleaned(),
                    'skipped' => $result->getSkipped(),
                    'bytes_freed_human' => $result->getHumanReadableBytesFreed(),
                    'duration_seconds' => round($result->getDurationSeconds(), 2),
                    'error_count' => count($result->getErrors()),
                    'finished_at' => $result->getFinishedAt()->format('Y-m-d H:i:s'),
                ])
                ->setFromByScope($this->config->getSenderIdentity(), $store->getId())
                ->addTo($recipient);

            $this->transportBuilder->getTransport()->sendMessage();

            $this->logger->info(sprintf('[LogCleaner] Notification email sent to %s', $recipient));
        } catch (\Throwable $e) {
            $this->logger->error(
                '[LogCleaner] Failed to send notification email: ' . $e->getMessage(),
                ['exception' => $e]
            );
        } finally {
            $this->inlineTranslation->resume();
        }
    }
}
