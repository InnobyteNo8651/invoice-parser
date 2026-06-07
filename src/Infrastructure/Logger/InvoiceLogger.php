<?php

declare(strict_types=1);

namespace App\Infrastructure\Logger;

use DateTimeImmutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class InvoiceLogger
{
    private string $path;

    public function __construct(
        #[Autowire('%kernel.logs_dir%')]
        string $logDir,
    ) {
        $this->path = $logDir . '/invoice.log';
    }

    public function warning(string $file, int $line, string $field, string $message): void
    {
        $this->write('WARNING', $file, $line, $field, $message);
    }

    public function error(string $file, int $line, string $field, string $message): void
    {
        $this->write('ERROR', $file, $line, $field, $message);
    }

    private function write(string $level, string $file, int $line, string $field, string $message): void
    {
        file_put_contents(
            $this->path,
            sprintf(
                "[%s] [%-7s] [%s] Line %d | field: %s | %s\n",
                (new DateTimeImmutable())->format('Y-m-d H:i:s'),
                $level,
                basename($file),
                $line,
                $field,
                $message,
            ),
            FILE_APPEND,
        );
    }
}
