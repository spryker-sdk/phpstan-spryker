<?php

/**
 * MIT License
 * For full license information, please view the LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace SprykerSdk\PHPStanSpryker\Rules\Spryker;

use DOMDocument;
use DOMElement;

/**
 * Reads the Propel schema files and knows which columns are stored in a converted form
 * (ENUM as value index, ARRAY as "| a | b |" string, SET as bitmask). Schema files of the same
 * table are merged by table name, as Spryker does. The files are parsed once, on first use.
 */
final class PropelSchemaConvertedColumns
{
    /**
     * @var list<string>
     */
    private const array CONVERTED_COLUMN_TYPES = ['ENUM', 'ARRAY', 'SET'];

    /**
     * @var array<string, array<string, string>>|null
     */
    private ?array $typesByTableAndColumn = null;

    /**
     * @var array<string, string>|null
     */
    private ?array $tableNamesByPhpName = null;

    /**
     * @var array<string, array<string, string>>
     */
    private array $columnNamesByTableAndPhpName = [];

    /**
     * @param list<string> $schemaFilePatterns Glob patterns, relative to the root directory unless absolute.
     */
    public function __construct(private readonly array $schemaFilePatterns, private readonly string $rootDirectory)
    {
    }

    /**
     * @return array<string, string>|null
     */
    public function findByColumnName(string $tableName, string $columnName): ?array
    {
        $this->load();

        $type = $this->typesByTableAndColumn[$tableName][$columnName] ?? null;

        return $type === null ? null : ['table' => $tableName, 'column' => $columnName, 'type' => $type];
    }

    /**
     * @return array<string, string>|null
     */
    public function findByPhpName(string $tablePhpName, string $columnPhpName): ?array
    {
        $this->load();

        $tableName = $this->tableNamesByPhpName[$tablePhpName] ?? null;
        if ($tableName === null) {
            return null;
        }

        $columnName = $this->columnNamesByTableAndPhpName[$tableName][$columnPhpName] ?? null;

        return $columnName === null ? null : $this->findByColumnName($tableName, $columnName);
    }

    private function load(): void
    {
        if ($this->typesByTableAndColumn !== null) {
            return;
        }

        $this->typesByTableAndColumn = [];
        $this->tableNamesByPhpName = [];

        foreach ($this->findSchemaFiles() as $schemaFile) {
            $this->loadSchemaFile($schemaFile);
        }
    }

    /**
     * @return list<string>
     */
    private function findSchemaFiles(): array
    {
        $schemaFiles = [];
        foreach ($this->schemaFilePatterns as $pattern) {
            $absolutePattern = str_starts_with($pattern, '/') ? $pattern : $this->rootDirectory . '/' . $pattern;
            $matchedFiles = glob($absolutePattern);
            if ($matchedFiles !== false) {
                $schemaFiles = [...$schemaFiles, ...$matchedFiles];
            }
        }

        return array_values(array_unique($schemaFiles));
    }

    private function loadSchemaFile(string $schemaFile): void
    {
        $document = new DOMDocument();
        $previousErrorHandling = libxml_use_internal_errors(true);
        $isLoaded = $document->load($schemaFile);
        libxml_use_internal_errors($previousErrorHandling);
        if (!$isLoaded) {
            return;
        }

        foreach ($document->getElementsByTagName('table') as $tableElement) {
            $tableName = $tableElement->getAttribute('name');
            $this->tableNamesByPhpName[$this->resolvePhpName($tableElement, $tableName)] = $tableName;

            foreach ($tableElement->getElementsByTagName('column') as $columnElement) {
                $type = strtoupper($columnElement->getAttribute('type'));
                if (!in_array($type, static::CONVERTED_COLUMN_TYPES, true)) {
                    continue;
                }

                $columnName = $columnElement->getAttribute('name');
                $this->typesByTableAndColumn[$tableName][$columnName] = $type;
                $this->columnNamesByTableAndPhpName[$tableName][$this->resolvePhpName($columnElement, $columnName)] = $columnName;
            }
        }
    }

    private function resolvePhpName(DOMElement $element, string $name): string
    {
        $explicitPhpName = $element->getAttribute('phpName');
        if ($explicitPhpName !== '') {
            return $explicitPhpName;
        }

        return static::toPhpName($name);
    }

    public static function toPhpName(string $name): string
    {
        return implode('', array_map('ucfirst', explode('_', $name)));
    }
}
