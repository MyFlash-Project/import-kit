<?php

declare(strict_types=1);

namespace MyFlash\ImportKit\Tests\Unit;

use MyFlash\ImportKit\Support\HeaderMapper;
use MyFlash\ImportKit\Tests\Fixtures\TestDefinition;
use MyFlash\ImportKit\Tests\TestCase;

final class HeaderMapperTest extends TestCase
{
    public function test_it_maps_headers_aliases_and_case_insensitively(): void
    {
        $mapping = (new HeaderMapper)->map(
            ["\xEF\xBB\xBF Full Name ", 'E-MAIL', 'Age'],
            new TestDefinition,
        );

        $this->assertSame(['name', 'email', 'age'], $mapping->keys);
        $this->assertSame([], $mapping->missing);
        $this->assertSame([], $mapping->duplicates);
    }

    public function test_it_reports_unknown_and_missing_columns(): void
    {
        $mapping = (new HeaderMapper)->map(['Email', 'Notes'], new TestDefinition);

        $this->assertSame(['email', 'notes'], $mapping->keys);
        $this->assertSame(['Notes'], $mapping->unknown);
        $this->assertSame(['Name'], $mapping->missing);
    }

    public function test_it_reports_duplicate_mapped_columns(): void
    {
        $mapping = (new HeaderMapper)->map(['Name', 'Full Name', 'Email'], new TestDefinition);

        $this->assertSame(['name', 'name', 'email'], $mapping->keys);
        $this->assertSame(['name'], $mapping->duplicates);
    }
}
