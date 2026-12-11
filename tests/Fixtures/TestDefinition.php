<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Fixtures;

use MyFlash\ImportKit\Definitions\AbstractImportDefinition;
use MyFlash\ImportKit\Definitions\Column;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\Validation\Rules\DateRule;
use MyFlash\ImportKit\Validation\Rules\InList;
use MyFlash\ImportKit\Validation\Rules\NumericRange;
use MyFlash\ImportKit\Validation\Rules\Regex;
use MyFlash\ImportKit\Validation\Rules\Required;
use MyFlash\ImportKit\Validation\Rules\UniqueInFile;

final class TestDefinition extends AbstractImportDefinition
{
    public function key(): string
    {
        return 'test';
    }

    public function name(): string
    {
        return 'Test Import';
    }

    /**
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [
            new Column('Name', 'name', 'Full name', true, ['Full Name'], [new Required]),
            new Column('Email', 'email', 'Email address', true, ['E-mail'], [
                new Required,
                new Regex('/^[^@\s]+@[^@\s]+\.[^@\s]+$/'),
            ]),
            new Column('Age', 'age', 'Age', false, [], [new NumericRange(0, 150)]),
            new Column('Code', 'code', 'Unique code', false, [], [new UniqueInFile]),
            new Column('Status', 'status', 'Status', false, [], [
                new InList(['active', 'inactive']),
            ], false, null, 'statuses'),
            new Column('Date', 'date', 'Date', false, [], [new DateRule], true),
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function templateLookups(): array
    {
        return [
            'statuses' => ['active', 'inactive'],
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function shouldSkipRow(array $row, int $rowNumber): bool
    {
        return ($row['name'] ?? null) === '[Wajib]';
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    public function transform(array $row, ImportContext $context): array
    {
        if (isset($row['name']) && is_string($row['name'])) {
            $row['name'] = trim($row['name']);
        }

        return $row;
    }
}
