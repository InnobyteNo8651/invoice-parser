<?php

declare(strict_types=1);

namespace App\Application\Command\ParseInvoiceFile;

use App\Domain\Entity\Invoice;
use App\Domain\Parser\InvoiceParserResolverInterface;
use App\Domain\Repository\InvoiceRepositoryInterface;
use App\Infrastructure\Logger\InvoiceLogger;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Throwable;

final class ParseInvoiceFileHandler
{
    public function __construct(
        private readonly InvoiceParserResolverInterface $parserResolver,
        private readonly InvoiceRepositoryInterface $invoiceRepository,
        private readonly ValidatorInterface $validator,
        private readonly InvoiceLogger $logger,
    ) {}

    public function handle(ParseInvoiceFileCommand $command): ParseInvoiceResult
    {
        $result = new ParseInvoiceResult();
        $file = $command->filePath;
        $parser = $this->parserResolver->getParser($file);

        if ($parser === null) {
            $message = sprintf('No parser found for file: "%s".', basename($file));
            $result->addError(0, 'parser', $message, true);
            $this->logger->error($file, 0, 'parser', $message);
            return $result;
        }

        try {
            $rows = $parser->parse($file);
        } catch (Throwable $e) {
            $result->addError(0, 'parse', $e->getMessage(), true);
            $this->logger->error($file, 0, 'parse', $e->getMessage());
            return $result;
        }

        /** @var array<string, Invoice> */
        $invoiceCache = [];

        foreach ($rows as $index => $row) {
            $line = $index + 1;

            if ($row instanceof Throwable) {
                $result->addError($line, 'parse', $row->getMessage());
                $result->incrementSkipped();
                $this->logger->warning($file, $line, 'parse', $row->getMessage());
                continue;
            }

            $violations = $this->validator->validate($row);
            if (count($violations) > 0) {
                foreach ($violations as $violation) {
                    $field = $violation->getPropertyPath();
                    $message = (string) $violation->getMessage();
                    $result->addError($line, $field, $message);
                    $this->logger->warning($file, $line, $field, $message);
                }
                $result->incrementSkipped();
                continue;
            }

            try {
                $key = $row->getName() . '|' . $row->getDate()->format('Y-m-d');
                $existing = $invoiceCache[$key] ?? $this->invoiceRepository->findByNameAndDate($row->getName(), $row->getDate());

                if ($existing !== null) {
                    $existing->updateAmountAndCurrency($row->getAmount(), $row->getCurrency());
                    $this->invoiceRepository->update($existing);
                    $result->incrementUpdated();
                } else {
                    $this->invoiceRepository->create($row);
                    $result->incrementInserted();
                    $invoiceCache[$key] = $row;
                }
            } catch (Throwable $e) {
                $result->addError($line, 'database', $e->getMessage());
                $result->incrementSkipped();
                $this->logger->error($file, $line, 'database', $e->getMessage());
            }
        }

        try {
            $this->invoiceRepository->flush();
        } catch (Throwable $e) {
            $this->logger->error($file, 0, 'flush', $e->getMessage());
            throw $e;
        }

        return $result;
    }
}
