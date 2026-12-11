<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Parsers;

use MyFlash\ImportKit\Contracts\Parser;
use MyFlash\ImportKit\Exceptions\UnsupportedFileTypeException;

final class ParserFactory
{
    /**
     * @param  array<int, Parser>  $parsers
     */
    public function __construct(private readonly array $parsers) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public static function fromConfig(array $config): self
    {
        $csv = $config['csv'] ?? [];
        $parsers = [
            new CsvParser(
                delimiters: $csv['delimiters'] ?? [',', ';', '|', "\t"],
                sampleBytes: (int) ($csv['sample_bytes'] ?? 4096),
            ),
        ];

        if (($config['spreadsheet']['enabled'] ?? true) === true) {
            $parsers[] = new SpreadsheetParser;
        }

        return new self($parsers);
    }

    public function forExtension(string $extension): Parser
    {
        $extension = strtolower($extension);

        foreach ($this->parsers as $parser) {
            if ($parser->supports($extension)) {
                return $parser;
            }
        }

        throw UnsupportedFileTypeException::make($extension);
    }
}
