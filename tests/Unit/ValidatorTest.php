<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Unit;

use MyFlash\ImportKit\Contracts\RowValidator;
use MyFlash\ImportKit\Definitions\AbstractImportDefinition;
use MyFlash\ImportKit\Definitions\Column;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;
use MyFlash\ImportKit\Tests\Fixtures\TestDefinition;
use MyFlash\ImportKit\Tests\TestCase;
use MyFlash\ImportKit\Validation\Rules\Required;
use MyFlash\ImportKit\Validation\Rules\UniqueInDatabase;
use MyFlash\ImportKit\Validation\Validator;

final class ValidatorTest extends TestCase
{
    public function test_it_validates_rows_with_built_in_rules(): void
    {
        $rows = [
            [
                '_row_number' => 2,
                'name' => 'Alice',
                'email' => 'alice@example.com',
                'age' => '30',
                'code' => 'A',
                'status' => 'active',
                'date' => '2026-05-23',
            ],
            [
                '_row_number' => 3,
                'name' => ' ',
                'email' => 'not-an-email',
                'age' => '200',
                'code' => 'A',
                'status' => 'unknown',
                'date' => 'not-a-date',
            ],
        ];

        $result = (new Validator(new TestDefinition))->validate($rows, ImportContext::make());

        $this->assertSame(1, $result->validCount);
        $this->assertSame(1, $result->invalidCount);
        $this->assertArrayNotHasKey(2, $result->errors);
        $this->assertArrayHasKey(3, $result->errors);

        $messages = implode(' | ', array_map(
            static fn (ValidationError $error): string => $error->message(),
            $result->errors[3],
        ));

        $this->assertStringContainsString('Name is required', $messages);
        $this->assertStringContainsString('Email format is invalid', $messages);
        $this->assertStringContainsString('Age must be between 0 and 150', $messages);
        $this->assertStringContainsString('Code is duplicated in the file', $messages);
        $this->assertStringContainsString('Status must be one of', $messages);
        $this->assertStringContainsString('Date must be a valid date', $messages);
    }

    public function test_it_checks_unique_values_against_the_database(): void
    {
        $definition = new class extends AbstractImportDefinition
        {
            public function key(): string
            {
                return 'unique-db';
            }

            /**
             * @return array<int, Column>
             */
            public function columns(): array
            {
                return [
                    new Column('NIK', 'nik', rules: [
                        new Required,
                        new UniqueInDatabase(static fn (): array => ['1234567890123456']),
                    ]),
                ];
            }
        };

        $rows = [
            ['_row_number' => 2, 'nik' => '1234567890123456'],
            ['_row_number' => 3, 'nik' => '9999999999999999'],
        ];

        $result = (new Validator($definition))->validate($rows, ImportContext::make());

        $this->assertSame(1, $result->invalidCount);
        $this->assertSame(1, $result->validCount);
        $this->assertSame(
            'NIK already exists.',
            $result->errors[2][0]->message(),
        );
    }

    public function test_it_runs_custom_row_validators(): void
    {
        $validator = new class implements RowValidator
        {
            public function preload(ImportContext $context): void {}

            /**
             * @return array<int, string>
             */
            public function validate(array $row, ImportContext $context): array
            {
                return ['Custom validation failed.'];
            }
        };

        $rows = [[
            '_row_number' => 2,
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'age' => '30',
            'code' => 'A',
            'status' => 'active',
            'date' => '2026-05-23',
        ]];

        $result = (new Validator(new TestDefinition, $validator))->validate($rows, ImportContext::make());

        $this->assertSame(0, $result->validCount);
        $this->assertSame('Custom validation failed.', $result->errors[2][0]->message());
    }
}
