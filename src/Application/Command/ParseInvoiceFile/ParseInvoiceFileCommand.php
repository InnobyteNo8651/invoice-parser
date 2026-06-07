<?php

declare(strict_types=1);

namespace App\Application\Command\ParseInvoiceFile;

use InvalidArgumentException;

final class ParseInvoiceFileCommand
{
    public function __construct(
        public readonly string $filePath,
    ) {
        if (trim($filePath) === '') {
            throw new InvalidArgumentException('File path cannot be empty.');
        }

        if (!is_file($filePath)) {
            throw new InvalidArgumentException(sprintf('File not found or invalid: "%s".', $filePath));
        }

        if (!is_readable($filePath)) {
            throw new InvalidArgumentException(sprintf('File is not readable: "%s".', $filePath));
        }
    }
}
