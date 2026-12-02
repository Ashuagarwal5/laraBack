<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

/**
 * One Excel sheet from a database query: the column titles, and a function that
 * turns a record into a row. Return numbers as int or float; text stays text.
 */
class SheetExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithCustomValueBinder, ShouldAutoSize
{
    protected $query;
    protected $headings;
    protected $row;

    public function __construct($query, array $headings, callable $row)
    {
        $this->query    = $query;
        $this->headings = $headings;
        $this->row      = $row;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return $this->headings;
    }

    public function map($record): array
    {
        return call_user_func($this->row, $record);
    }

    /**
     * Names and notes can be typed by app users, so text that begins with "="
     * must never run as a formula, and mobile numbers must not become numbers.
     */
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
