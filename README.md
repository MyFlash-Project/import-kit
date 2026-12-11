# MyFlash Import Kit

A reusable, storage-agnostic import engine for Laravel. It parses CSV and spreadsheet files, maps headers, validates rows, queues the import, tracks progress, and exports row errors.

The package is intentionally **engine only**:

- No routes.
- No controllers.
- No views.
- No migrations.
- No assumptions about your `Customer`, `Product`, or tenant schema.

Your application provides a small adapter that describes the columns and persists each valid row.

## Requirements

- PHP 8.2+
- Laravel 12 or 13
- `phpoffice/phpspreadsheet` is optional and only needed for XLSX/XLS files and Excel template generation

## Installation

```bash
composer require myflash-project/import-kit
```

Publish the configuration if you need to change the disk, queue, batch size, or CSV delimiters:

```bash
php artisan vendor:publish --tag=import-kit-config
```

Publish the translations to override the bundled English/Indonesian messages:

```bash
php artisan vendor:publish --tag=import-kit-lang
```

## Concepts

| Contract | Responsibility |
|---|---|
| `ImportDefinition` | Describes columns, instructions, template lookups, row transformation, and skip rules. |
| `Column` | One column: header, internal key, aliases, rules, date flag, and template lookup. |
| `RowValidator` | Optional domain-specific validation (tenant lookups, uniqueness, infrastructure checks). |
| `RowPersister` | Persists one validated row. |
| `ImportRepository` | Stores import batches and row errors in your existing tables. |
| `PayloadStore` | Stores the validated rows while the queued job runs. |

The package ships with:

- Native CSV parser (`fgetcsv`) with delimiter detection and BOM handling.
- Optional XLSX/XLS/ODS parser (PhpSpreadsheet).
- Header mapping with aliases and missing/duplicate detection.
- Rules: required, regex, numeric range, date, in-list, min/max length, unique in file, unique in database, and callbacks.
- Queued processing with per-row transactions, progress updates, and error capture.
- CSV error report writer.
- Excel template builder with a reference sheet, instructions, and dropdown validation.
- Events: `ImportStarted`, `ImportCompleted`, `ImportFailed`, `RowFailed`.

## Quick start

### 1. Describe the file

```php
use MyFlash\ImportKit\Definitions\AbstractImportDefinition;
use MyFlash\ImportKit\Definitions\Column;
use MyFlash\ImportKit\Validation\Rules\NumericRange;
use MyFlash\ImportKit\Validation\Rules\Required;

final class ProductImportDefinition extends AbstractImportDefinition
{
    public function key(): string
    {
        return 'products';
    }

    public function name(): string
    {
        return 'Product Import';
    }

    public function columns(): array
    {
        return [
            new Column('Name', 'name', 'Product name', true, [], [new Required]),
            new Column('SKU', 'sku', 'Unique SKU', true, ['Code'], [new Required]),
            new Column('Price', 'price', 'Selling price', true, [], [new Required, new NumericRange(0)]),
            new Column('Category', 'category', 'Pick a category', false, [], [], false, null, 'categories'),
        ];
    }

    public function templateLookups(): array
    {
        return [
            'categories' => ['Hardware', 'Service', 'Software'],
        ];
    }
}
```

### 2. Persist a row

```php
use MyFlash\ImportKit\Contracts\RowPersister;
use MyFlash\ImportKit\DTO\ImportContext;

final class ProductRowPersister implements RowPersister
{
    public function persist(array $row, ImportContext $context): void
    {
        Product::create([
            'tenant_id' => $context->get('tenant_id'),
            'name' => $row['name'],
            'sku' => $row['sku'],
            'price' => $row['price'],
            'category' => $row['category'] ?? null,
        ]);
    }
}
```

### 3. Store batches in your own table

The package does not own a schema. Implement `ImportRepository` against your existing table:

```php
use MyFlash\ImportKit\Contracts\ImportRepository;
use MyFlash\ImportKit\DTO\ImportBatch;
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ImportMeta;
use MyFlash\ImportKit\DTO\RowError;

final class EloquentImportRepository implements ImportRepository
{
    public function create(ImportContext $context, ImportMeta $meta): ImportBatch
    {
        $model = ImportBatchModel::create([
            'tenant_id' => $context->get('tenant_id'),
            'file_name' => $meta->fileName,
            'total_rows' => $meta->totalRows ?? 0,
            'status' => 'pending',
            'created_by' => $context->get('user_id'),
        ]);

        return $this->toBatch($model);
    }

    // Implement the remaining methods using the same table.
}
```

Bind the contract in a service provider:

```php
$this->app->bind(ImportRepository::class, EloquentImportRepository::class);
```

### 4. Use the service

```php
use MyFlash\ImportKit\DTO\ImportContext;
use MyFlash\ImportKit\DTO\ImportMeta;
use MyFlash\ImportKit\Services\ImportService;
use Illuminate\Http\Request;

final class ImportController
{
    public function preview(Request $request, ImportService $imports)
    {
        $context = ImportContext::make([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
        ]);

        return response()->json(
            $imports->preview($request->file('file'), new ProductImportDefinition, $context)->toArray(),
        );
    }

    public function store(Request $request, ImportService $imports)
    {
        $context = ImportContext::make([
            'tenant_id' => $request->user()->tenant_id,
            'user_id' => $request->user()->id,
        ]);

        $result = $imports->start(
            file: $request->file('file'),
            definition: new ProductImportDefinition,
            context: $context,
            persister: new ProductRowPersister,
            meta: new ImportMeta($request->file('file')->getClientOriginalName()),
        );

        return response()->json([
            'import_id' => $result->batch->id,
            'valid_rows' => $result->validRows,
            'invalid_rows' => $result->invalidRows,
        ]);
    }

    public function status(int $id, ImportService $imports)
    {
        return response()->json($imports->status($id));
    }

    public function errors(int $id, ImportService $imports)
    {
        return response($imports->errorReportCsv($id), 200, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
```

## Template generation

```php
use MyFlash\ImportKit\Contracts\TemplateBuilder;
use MyFlash\ImportKit\DTO\ImportContext;

public function template(TemplateBuilder $builder)
{
    $contents = $builder->build(new ProductImportDefinition, ImportContext::make());

    return response($contents, 200, [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition' => 'attachment; filename="product-import.xlsx"',
    ]);
}
```

## Context serialization

`ImportContext` is serialized into the queued job. Store only scalar values or arrays (for example `tenant_id`, `branch_id`, `user_id`), not Eloquent models or closures.

## Events

Listen to these events to send notifications or update your UI:

- `MyFlash\ImportKit\Events\ImportStarted`
- `MyFlash\ImportKit\Events\ImportCompleted`
- `MyFlash\ImportKit\Events\ImportFailed`
- `MyFlash\ImportKit\Events\RowFailed`

## Error handling

```php
use MyFlash\ImportKit\Exceptions\InvalidImportException;
use MyFlash\ImportKit\Exceptions\NoValidRowsException;

try {
    $imports->start(...);
} catch (InvalidImportException $exception) {
    // Missing or duplicate headers.
    $errors = $exception->validation->errorMessages();
} catch (NoValidRowsException $exception) {
    // Every parsed row failed validation.
    $errors = $exception->validation->errorMessages();
}
```

## Configuration

| Key | Default | Description |
|---|---|---|
| `disk` | `local` | Filesystem disk for payload files. |
| `payload_path` | `import-kit/payloads` | Directory for queued payloads. |
| `queue` | `default` | Queue used by `ProcessImportJob`. |
| `batch_size` | `100` | Rows processed per progress update. |
| `preview_limit` | `10` | Rows returned by `preview()`. |
| `use_transactions` | `true` | Wrap each row in a database transaction. |
| `csv.delimiters` | `[",", ";", "|", "\t"]` | Delimiters considered during detection. |
| `csv.sample_bytes` | `4096` | Bytes used to detect the delimiter. |
| `spreadsheet.enabled` | `true` | Register the spreadsheet parser. |
| `error_report.headers` | `["Row Number", "Error Message", "Raw Data"]` | CSV error report headers. |

## CSV and spreadsheet notes

- CSV parsing uses native `fgetcsv`, not a third-party CSV package.
- XLSX/XLS/ODS support requires `phpoffice/phpspreadsheet`. The package suggests it rather than requiring it so CSV-only projects stay lean.
- Excel serial dates are normalized to `Y-m-d` when a column is marked with `date: true`.
- Header matching is case-insensitive, trims BOM/whitespace, and accepts aliases.

## Testing

```bash
composer install
vendor/bin/phpunit
vendor/bin/pint --test
```

## License

MIT. See [LICENSE.md](LICENSE.md).
