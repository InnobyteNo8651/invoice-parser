<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Command\ParseInvoiceFile\ParseInvoiceFileCommand;
use App\Application\Command\ParseInvoiceFile\ParseInvoiceFileHandler;
use App\Application\Command\ParseInvoiceFile\ParseInvoiceResult;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:parse-invoices',
    description: 'Parse invoice files (CSV, JSON) and persist them to the database.',
)]
final class ParseInvoicesCommand extends Command
{
    public function __construct(
        private readonly ParseInvoiceFileHandler $handler,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'files',
            InputArgument::IS_ARRAY | InputArgument::REQUIRED,
            'One or more invoice files to parse (CSV or JSON), named with a client ID: invoices_{datetime}_cid_{id}.{ext}',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $files = $input->getArgument('files');
        $total = new ParseInvoiceResult();

        foreach ($files as $file) {
            $io->section(sprintf('Processing: %s', $file));

            try {
                $result = $this->handler->handle(new ParseInvoiceFileCommand($file));
            } catch (InvalidArgumentException $e) {
                $io->error($e->getMessage());
                continue;
            }

            $io->text(sprintf(
                'Inserted: %d, Updated: %d, Skipped: %d',
                $result->getInserted(),
                $result->getUpdated(),
                $result->getSkipped(),
            ));

            if ($result->hasErrors()) {
                foreach ($result->getErrors() as $error) {
                    $message = sprintf(
                        '[%s] Line %d | field: %s | %s',
                        basename($file),
                        $error['line'],
                        $error['field'],
                        $error['message'],
                    );

                    if ($error['critical']) {
                        $io->error($message);
                    } else {
                        $io->warning($message);
                    }
                }
                $io->note('See var/log/invoice.log for details.');
            }

            $total->merge($result);
        }

        $io->success(sprintf(
            'Done — inserted: %d, updated: %d, skipped: %d.',
            $total->getInserted(),
            $total->getUpdated(),
            $total->getSkipped(),
        ));

        return Command::SUCCESS;
    }
}
