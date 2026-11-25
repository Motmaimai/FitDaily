<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Food;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

final class ImportFoodCatalog extends Command
{
    protected $signature = 'fitdaily:import-foods {file : UTF-8 CSV from a source approved for reuse} {--preview : Validate and display the first rows without writing}';

    protected $description = 'Import sourced catalog entries as private drafts for editorial review';

    public function handle(): int
    {
        $filename = $this->argument('file');
        if (! is_file($filename) || filesize($filename) > 5 * 1024 * 1024) {
            $this->error('Select a CSV file no larger than 5 MiB.');

            return self::INVALID;
        }
        $file = fopen($filename, 'rb');
        if ($file === false) {
            $this->error('Unable to open the CSV.');

            return self::INVALID;
        }
        $required = ['name', 'slug', 'kind', 'basis', 'source_label', 'source_url'];
        try {
            $header = fgetcsv($file, null, ',', '"', '');
            if (! is_array($header)) {
                throw new InvalidArgumentException('CSV header is missing.');
            }
            $header[0] = ltrim((string) $header[0], "\xef\xbb\xbf");
            if (array_diff($required, $header) || array_diff($header, [...$required, 'description', 'barcode', ...Food::NUTRIENTS])
                || count(array_unique($header)) !== count($header)) {
                throw new InvalidArgumentException('CSV contains missing, duplicate, or unsupported columns.');
            }
            $preview = (bool) $this->option('preview');
            $rows = [];
            $imported = DB::transaction(function () use ($file, $header, $preview, &$rows): int {
                $updated = 0;
                $seenSlugs = [];
                $seenBarcodes = [];
                for ($row = 2; ($values = fgetcsv($file, null, ',', '"', '')) !== false; $row++) {
                    if ($values === [null]) {
                        continue;
                    }
                    if (count($values) !== count($header) || $row > 5001) {
                        throw new InvalidArgumentException("CSV row {$row} is invalid or exceeds the 5000-row limit.");
                    }
                    $input = array_map(fn ($value) => $value === null || trim($value) === '' ? null : trim($value),
                        array_combine($header, $values));
                    $check = Validator::make($input, [
                        'name' => ['required', 'string', 'max:140'],
                        'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:140', Rule::notIn(Food::RESERVED_SLUGS)],
                        'kind' => ['required', Rule::in(['dish', 'ingredient', 'packaged'])],
                        'basis' => ['required', Rule::in(['g', 'ml'])],
                        'source_label' => ['required', 'string', 'max:255'],
                        'source_url' => ['required', 'url:http,https', 'max:255'],
                        'description' => ['nullable', 'string', 'max:4000'],
                        'barcode' => ['nullable', 'regex:/^[0-9]{8,32}$/'],
                        ...array_fill_keys(Food::NUTRIENTS, ['nullable', 'numeric', 'between:0,10000']),
                    ]);
                    if ($check->fails()) {
                        throw new InvalidArgumentException("CSV row {$row} failed validation: ".implode(', ', $check->errors()->keys()));
                    }
                    $slug = $input['slug'];
                    $barcode = $input['barcode'] ?? null;
                    if (isset($seenSlugs[$slug]) || ($barcode !== null && isset($seenBarcodes[$barcode]))) {
                        throw new InvalidArgumentException("CSV row {$row} duplicates a slug or barcode in the file.");
                    }
                    $seenSlugs[$slug] = true;
                    if ($barcode !== null) {
                        $seenBarcodes[$barcode] = true;
                    }
                    $food = Food::query()->where('slug', $input['slug'])->lockForUpdate()->first();
                    if ($food?->status === 'verified') {
                        continue;
                    }
                    if ($barcode !== null && Food::query()->where('barcode', $barcode)->where('slug', '!=', $slug)->exists()) {
                        throw new InvalidArgumentException("CSV row {$row} uses a barcode already assigned to another food.");
                    }
                    if ($preview) {
                        if (count($rows) < 12) {
                            $rows[] = [$row, $input['name'], $slug, $food ? 'Update draft' : 'New draft'];
                        }
                    } else {
                        ($food ?? new Food)->fill([...$check->validated(), 'status' => 'draft'])->save();
                    }
                    $updated++;
                }

                return $updated;
            });
        } catch (InvalidArgumentException $error) {
            $this->error($error->getMessage());

            return self::INVALID;
        } finally {
            fclose($file);
        }
        if ($preview) {
            $this->table(['Row', 'Food', 'Slug', 'Action'], $rows);
            $this->info("Validated {$imported} food drafts. Database unchanged.");
        } else {
            $this->info("Imported {$imported} food drafts.");
        }

        return self::SUCCESS;
    }
}
