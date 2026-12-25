<?php

namespace Webkul\Admin\Exports;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Webkul\Core\Traits\Sanitizer;

class ReportingExport implements FromCollection
{
    use Sanitizer;

    /**
     * Create a new instance.
     *
     * @param  array  $records
     */
    public function __construct(protected $records = []) {}

    /**
     * Build the rows of the export, starting with the column labels.
     */
    public function collection(): Collection
    {
        $rows[] = Arr::pluck($this->records['columns'], 'label');

        foreach ($this->records['records'] as $record) {
            $data = [];

            foreach ($this->records['columns'] as $column) {
                $data[$column['label']] = $this->sanitizeSpreadsheetValue($record[$column['key']] ?? null);
            }

            $rows[] = (object) $data;
        }

        return collect($rows);
    }
}
