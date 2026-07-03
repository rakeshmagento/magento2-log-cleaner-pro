<?php
declare(strict_types=1);

namespace RakeshJakhar\LogCleaner\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    public const MODE_TRUNCATE = 'truncate';
    public const MODE_DELETE = 'delete';

    private const XML_PATH_ENABLED = 'logcleaner/general/enabled';
    private const XML_PATH_DRY_RUN = 'logcleaner/general/dry_run';

    private const XML_PATH_RETENTION_DAYS = 'logcleaner/cleanup/retention_days';
    private const XML_PATH_MODE = 'logcleaner/cleanup/mode';
    private const XML_PATH_FILE_PATTERNS = 'logcleaner/cleanup/file_patterns';
    private const XML_PATH_INCLUDE_SUBDIRECTORIES = 'logcleaner/cleanup/include_subdirectories';
    private const XML_PATH_EXCLUDED_FILES = 'logcleaner/cleanup/excluded_files';

    private const XML_PATH_NOTIFICATION_ENABLED = 'logcleaner/notification/enabled';
    private const XML_PATH_RECIPIENT_EMAIL = 'logcleaner/notification/recipient_email';
    private const XML_PATH_SENDER = 'logcleaner/notification/sender';
    private const XML_PATH_TEMPLATE = 'logcleaner/notification/template';

    private const XML_PATH_ADMIN_EMAIL_FALLBACK = 'trans_email/ident_general/email';

    public function __construct(private readonly ScopeConfigInterface $scopeConfig)
    {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function isDryRun(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_DRY_RUN, ScopeInterface::SCOPE_STORE, $storeId);
    }

    public function getRetentionDays(?int $storeId = null): int
    {
        return max(
            0,
            (int) $this->scopeConfig->getValue(self::XML_PATH_RETENTION_DAYS, ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    public function getMode(?int $storeId = null): string
    {
        $mode = (string) $this->scopeConfig->getValue(self::XML_PATH_MODE, ScopeInterface::SCOPE_STORE, $storeId);

        return $mode === self::MODE_DELETE ? self::MODE_DELETE : self::MODE_TRUNCATE;
    }

    /**
     * @return string[]
     */
    public function getFilePatterns(?int $storeId = null): array
    {
        $patterns = $this->explodeCsv(
            (string) $this->scopeConfig->getValue(self::XML_PATH_FILE_PATTERNS, ScopeInterface::SCOPE_STORE, $storeId)
        );

        return $patterns ?: ['*.log'];
    }

    public function includeSubdirectories(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_INCLUDE_SUBDIRECTORIES,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @return string[]
     */
    public function getExcludedFiles(?int $storeId = null): array
    {
        return $this->explodeCsv(
            (string) $this->scopeConfig->getValue(self::XML_PATH_EXCLUDED_FILES, ScopeInterface::SCOPE_STORE, $storeId)
        );
    }

    public function isNotificationEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::XML_PATH_NOTIFICATION_ENABLED,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Falls back to the store's general contact email when no recipient is configured.
     */
    public function getRecipientEmail(?int $storeId = null): ?string
    {
        $email = trim(
            (string) $this->scopeConfig->getValue(self::XML_PATH_RECIPIENT_EMAIL, ScopeInterface::SCOPE_STORE, $storeId)
        );
        if ($email !== '') {
            return $email;
        }

        $fallback = trim(
            (string) $this->scopeConfig->getValue(self::XML_PATH_ADMIN_EMAIL_FALLBACK, ScopeInterface::SCOPE_STORE, $storeId)
        );

        return $fallback !== '' ? $fallback : null;
    }

    public function getSenderIdentity(?int $storeId = null): string
    {
        $sender = (string) $this->scopeConfig->getValue(self::XML_PATH_SENDER, ScopeInterface::SCOPE_STORE, $storeId);

        return $sender !== '' ? $sender : 'general';
    }

    public function getEmailTemplate(?int $storeId = null): string
    {
        $template = (string) $this->scopeConfig->getValue(self::XML_PATH_TEMPLATE, ScopeInterface::SCOPE_STORE, $storeId);

        return $template !== '' ? $template : 'logcleaner_notification_template';
    }

    /**
     * @return string[]
     */
    private function explodeCsv(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
}
