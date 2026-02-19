<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class ReporteDetalladoExport implements FromCollection, WithHeadings
{
    protected $data;
    protected $header;

    public function __construct(array $data, array $header)
    {
        $this->data = $data;
        $this->header = $header;
    }

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return $this->header;
    }
}
