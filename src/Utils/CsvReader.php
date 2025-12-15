<?php

declare(strict_types=1);

namespace App\Utils;

use InvalidArgumentException;
use RuntimeException;

class CsvReader
{
    private string $filePath;
    private string $delimiter;
    private string $enclosure;
    private string $escape;

    /**
     * @param string $filePath
     * @param string $delimiter
     * @param string $enclosure
     * @param string $escape
     */
    public function __construct(
        string $filePath,
        string $delimiter = ',',
        string $enclosure = '"',
        string $escape = '\\'
    ) {
        $this->filePath = $filePath;
        $this->delimiter = $delimiter;
        $this->enclosure = $enclosure;
        $this->escape = $escape;
    }

    /**
     * @return bool
     */
    public function isValid(): bool
    {
        return file_exists($this->filePath) && is_readable($this->filePath);
    }

    /**
     * Read CSV file with headers and return array of associative arrays
     *
     * @param bool $skipEmptyLines Skip empty lines (default: true)
     * @return array<int, array<string, string>> Array of rows as associative arrays
     * @throws InvalidArgumentException If file doesn't exist or isn't readable
     * @throws RuntimeException If file cannot be opened
     */
    public function readWithHeaders(bool $skipEmptyLines = true): array
    {
        if (!$this->isValid()) {
            throw new InvalidArgumentException(
                "File '{$this->filePath}' does not exist or is not readable"
            );
        }

        $handle = fopen($this->filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Cannot open file '{$this->filePath}'");
        }

        $result = [];
        $headers = null;
        $lineNumber = 0;

        while (($row = fgetcsv($handle, 0, $this->delimiter, $this->enclosure, $this->escape)) !== false) {
            $lineNumber++;

            // Skip empty lines if requested
            if ($skipEmptyLines && $this->isEmptyRow($row)) {
                continue;
            }

            // First non-empty line is headers
            if ($headers === null) {
                $headers = array_map('trim', $row);
                continue;
            }

            // Combine headers with values
            $rowData = [];
            foreach ($headers as $index => $header) {
                $rowData[$header] = isset($row[$index]) ? trim($row[$index]) : '';
            }

            $result[] = $rowData;
        }

        fclose($handle);

        return $result;
    }

    /**
     * Read CSV file without headers, return array of arrays
     *
     * @param bool $skipEmptyLines Skip empty lines (default: true)
     * @return array<int, array<int, string>> Array of rows as indexed arrays
     * @throws InvalidArgumentException If file doesn't exist or isn't readable
     * @throws RuntimeException If file cannot be opened
     */
    public function readWithoutHeaders(bool $skipEmptyLines = true): array
    {
        if (!$this->isValid()) {
            throw new InvalidArgumentException(
                "File '{$this->filePath}' does not exist or is not readable"
            );
        }

        $handle = fopen($this->filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Cannot open file '{$this->filePath}'");
        }

        $result = [];

        while (($row = fgetcsv($handle, 0, $this->delimiter, $this->enclosure, $this->escape)) !== false) {
            // Skip empty lines if requested
            if ($skipEmptyLines && $this->isEmptyRow($row)) {
                continue;
            }

            $result[] = array_map('trim', $row);
        }

        fclose($handle);

        return $result;
    }

    /**
     * @return string[]
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function getHeaders(): array
    {
        if (!$this->isValid()) {
            throw new InvalidArgumentException(
                "File '{$this->filePath}' does not exist or is not readable"
            );
        }

        $handle = fopen($this->filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Cannot open file '{$this->filePath}'");
        }

        $headers = fgetcsv($handle, 0, $this->delimiter, $this->enclosure, $this->escape);
        fclose($handle);

        if ($headers === false) {
            throw new RuntimeException("File '{$this->filePath}' is empty");
        }

        return array_map('trim', $headers);
    }

    /**
     * @param bool $skipEmptyLines
     * @return int
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function countRows(bool $skipEmptyLines = true): int
    {
        if (!$this->isValid()) {
            throw new InvalidArgumentException(
                "File '{$this->filePath}' does not exist or is not readable"
            );
        }

        $handle = fopen($this->filePath, 'r');
        if ($handle === false) {
            throw new RuntimeException("Cannot open file '{$this->filePath}'");
        }

        $count = 0;
        $isFirstLine = true;

        while (($row = fgetcsv($handle, 0, $this->delimiter, $this->enclosure, $this->escape)) !== false) {
            // Skip header line
            if ($isFirstLine) {
                $isFirstLine = false;
                continue;
            }

            // Skip empty lines if requested
            if ($skipEmptyLines && $this->isEmptyRow($row)) {
                continue;
            }

            $count++;
        }

        fclose($handle);

        return $count;
    }

    /**
     * @param array<int, string|null> $row
     * @return bool
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim($value) !== '') {
                return false;
            }
        }
        return true;
    }

    /**
     * @return string
     */
    public function getFilePath(): string
    {
        return $this->filePath;
    }
}
