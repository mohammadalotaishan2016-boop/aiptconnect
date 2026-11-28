<?php

namespace Modules\Accounting\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ClientsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    protected $clients;

    public function __construct($clients)
    {
        $this->clients = $clients;
    }

    public function collection()
    {
        return $this->clients;
    }

    public function headings(): array
    {
        return [
            'Reference',
            'Name',
            'Email',
            'Phone',
            'Billing Address',
            'Country',
            'Client Type',
        ];
    }

    public function map($client): array
    {
        return [
            $client->reference,
            $client->name,
            $client->email ?? '',
            $client->phone ?? '',
            $client->billing_address ?? '',
            $client->country ? $client->country->country_name : '',
            $client->client_type ?? '',
        ];
    }
}
