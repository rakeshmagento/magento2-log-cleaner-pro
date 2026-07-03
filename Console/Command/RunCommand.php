<?php
declare(strict_types=1);

namespace RakeshJakhar\LogCleaner\Console\Command;

use Psr\Log\LoggerInterface;
use RakeshJakhar\LogCleaner\Model\Config;
use RakeshJakhar\LogCleaner\Model\EmailNotifier;
use RakeshJakhar\LogCleaner\Model\LogCleaner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class RunCommand extends Command
{
    private const OPTION_DRY_RUN = 'dry-run';
    private const OPTION_NOTIFY = 'notify';

    public function __construct(
        private readonly LogCleaner $logCleaner,
        private readonly EmailNotifier $emailNotifier,
        private readonly Config $config,
        private readonly LoggerInterface $logger,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('logcleaner:run')
            ->setDescription('Manually run the LogCleaner var/log cleanup')
            ->addOption(
                self::OPTION_DRY_RUN,
                null,
                InputOption::VALUE_NONE,
                'Scan and report only, without deleting or truncating any file'
            )
            ->addOption(
                self::OPTION_NOTIFY,
                null,
                InputOption::VALUE_NONE,
                'Send the notification email after cleanup, regardless of the admin configuration'
            );

        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dryRun = (bool) $input->getOption(self::OPTION_DRY_RUN);

        $output->writeln(sprintf('<info>Starting log cleanup%s...</info>', $dryRun ? ' (dry run)' : ''));

        try {
            $result = $this->logCleaner->execute($dryRun);
        } catch (\Throwable $e) {
            $this->logger->critical(
                '[LogCleaner] CLI run failed: ' . $e->getMessage(),
                ['exception' => $e]
            );
            $output->writeln('<error>Log cleanup failed: ' . $e->getMessage() . '</error>');
            $output->writeln('<error>See var/log/logcleaner.log for details.</error>');

            return Command::FAILURE;
        }

        $output->writeln(sprintf('Scanned:  %d', $result->getScanned()));
        $output->writeln(sprintf('Cleaned:  %d', $result->getCleaned()));
        $output->writeln(sprintf('Skipped:  %d', $result->getSkipped()));
        $output->writeln(sprintf('Freed:    %s', $result->getHumanReadableBytesFreed()));
        $output->writeln(sprintf('Duration: %.2fs', $result->getDurationSeconds()));

        if ($result->getErrors()) {
            $output->writeln(sprintf('<error>Errors: %d</error>', count($result->getErrors())));
            foreach ($result->getErrors() as $error) {
                $output->writeln('  - ' . $error);
            }
        }

        if ($input->getOption(self::OPTION_NOTIFY) || $this->config->isNotificationEnabled()) {
            try {
                $this->emailNotifier->send($result);
                $output->writeln('<info>Notification email dispatched.</info>');
            } catch (\Throwable $e) {
                // EmailNotifier already logs internally; this is a CLI-visibility safety net only,
                // in case something upstream of the try/catch there (e.g. DI resolution) fails.
                $this->logger->critical(
                    '[LogCleaner] CLI notification dispatch failed: ' . $e->getMessage(),
                    ['exception' => $e]
                );
                $output->writeln('<error>Notification email failed: ' . $e->getMessage() . '</error>');
            }
        }

        return $result->getErrors() ? Command::FAILURE : Command::SUCCESS;
    }
}
