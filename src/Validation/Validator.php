<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Validation;

use MyFlash\ImportKit\Contracts\ImportDefinition;
use MyFlash\ImportKit\Contracts\PreloadableRule;
use MyFlash\ImportKit\Contracts\ResettableRule;
use MyFlash\ImportKit\Contracts\RowValidator;
use MyFlash\ImportKit\Contracts\Rule;
use MyFlash\ImportKit\Definitions\Column;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ValidationError;
use MyFlash\ImportKit\DTO\ValidationResult;

final class Validator
{
    public function __construct(
        private readonly ImportDefinition $definition,
        private readonly ?RowValidator $customValidator = null,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function validate(array $rows, ImportContext $context): ValidationResult
    {
        $columns = $this->definition->columns();

        foreach ($this->rulesFor($columns) as $rule) {
            if ($rule instanceof ResettableRule) {
                $rule->reset();
            }

            if ($rule instanceof PreloadableRule) {
                $rule->preload($context);
            }
        }

        $this->customValidator?->preload($context);

        $validData = [];
        $errors = [];
        $validCount = 0;
        $invalidCount = 0;

        foreach ($rows as $row) {
            $rowErrors = [];

            foreach ($columns as $column) {
                $value = $row[$column->key] ?? null;

                foreach ($column->rules as $rule) {
                    $error = $rule->validate($value, $row, $context);

                    if ($error !== null) {
                        $rowErrors[] = $error->withDefaults([
                            'attribute' => $column->header,
                        ]);
                    }
                }
            }

            if ($this->customValidator !== null) {
                foreach ($this->customValidator->validate($row, $context) as $error) {
                    $rowErrors[] = $error instanceof ValidationError
                        ? $error
                        : new ValidationError((string) $error);
                }
            }

            $rowNumber = (int) ($row['_row_number'] ?? 0);

            if ($rowErrors === []) {
                $validData[] = $row;
                $validCount++;

                continue;
            }

            $errors[$rowNumber] = $rowErrors;
            $invalidCount++;
        }

        return new ValidationResult($validData, $validCount, $invalidCount, $errors);
    }

    /**
     * @param  array<int, Column>  $columns
     * @return array<int, Rule>
     */
    private function rulesFor(array $columns): array
    {
        $rules = [];

        foreach ($columns as $column) {
            foreach ($column->rules as $rule) {
                $rules[spl_object_id($rule)] = $rule;
            }
        }

        return array_values($rules);
    }
}
