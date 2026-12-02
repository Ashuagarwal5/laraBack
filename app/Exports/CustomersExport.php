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
 * The customer list as an Excel sheet, for the "Export Customer Data" button.
 * Bank details and identity documents are deliberately not included.
 */
class CustomersExport extends DefaultValueBinder implements FromQuery, WithHeadings, WithMapping, WithCustomValueBinder, ShouldAutoSize
{
    protected $query;

    public function __construct($query)
    {
        $this->query = $query;
    }

    public function query()
    {
        return $this->query;
    }

    public function headings(): array
    {
        return [
            'User ID', 'Name', 'Mobile No', 'Email', 'Address', 'Address Line 2', 'City', 'State', 'Pincode',
            'Dealer', 'Profile Status', 'Account Status', 'Created Date',
        ];
    }

    public function map($customer): array
    {
        return [
            $customer->id,
            $customer->full_name,
            $customer->mobileno,
            $customer->email,
            $customer->address,
            $customer->address_line2,
            $customer->city,
            $customer->state,
            $customer->pincode,
            $customer->dealer_name,
            $customer->profile_status,
            $customer->status,
            $customer->created_at ? date('d-m-Y', strtotime($customer->created_at)) : '',
        ];
    }

    /**
     * Text stays text. Names and addresses are typed by app users, so one that
     * begins with "=" must never run as a formula, and mobile numbers and
     * pincodes must not be turned into numbers.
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
