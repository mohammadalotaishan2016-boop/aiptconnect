<?php

namespace Modules\POA\Tests\Unit;

use Modules\POA\Services\POAApplicantLookupService;
use Modules\POA\Services\POAApplicantResolver;
use Tests\TestCase;

class POAApplicantResolverTest extends TestCase
{
    public function test_maps_en_aliases_once(): void
    {
        $resolver = new POAApplicantResolver($this->createMock(POAApplicantLookupService::class));

        $data = $resolver->normalizeFieldNames([
            'applicant_name_en' => 'Acme Ltd',
            'applicant_address_en' => 'Cairo',
        ]);

        $this->assertSame('Acme Ltd', $data['applicant_name']);
        $this->assertSame('Cairo', $data['applicant_address']);
    }

    public function test_canonical_name_wins_over_en_alias(): void
    {
        $resolver = new POAApplicantResolver($this->createMock(POAApplicantLookupService::class));

        $data = $resolver->normalizeFieldNames([
            'applicant_name' => 'Kept',
            'applicant_name_en' => 'Ignored',
            'applicant_address' => 'Kept address',
            'applicant_address_en' => 'Ignored address',
        ]);

        $this->assertSame('Kept', $data['applicant_name']);
        $this->assertSame('Kept address', $data['applicant_address']);
    }

    public function test_typed_address_is_kept_when_master_address_is_empty(): void
    {
        $lookup = $this->createMock(POAApplicantLookupService::class);
        $lookup->method('documentFields')->willReturn([
            'applicant_name' => 'SAMER AL GADDAH INTERNATIONAL GENERAL TRADING CO. L.L.C.',
            'applicant_name_ar' => null,
            'applicant_address' => '',
            'applicant_address_ar' => null,
        ]);

        $data = (new POAApplicantResolver($lookup))->resolve([
            'applicant_mode' => 'existing',
            'source_module' => 'trademarks',
            'applicant_id' => 1,
            'applicant_name' => 'SAMER AL GADDAH INTERNATIONAL GENERAL TRADING CO. L.L.C.',
            'applicant_address' => 'fdgfdgfdg',
        ]);

        $this->assertSame('fdgfdgfdg', $data['applicant_address']);
    }

    public function test_blank_typed_address_is_filled_from_the_master_record(): void
    {
        $lookup = $this->createMock(POAApplicantLookupService::class);
        $lookup->method('documentFields')->willReturn([
            'applicant_name' => 'Acme',
            'applicant_name_ar' => null,
            'applicant_address' => 'Dubai',
            'applicant_address_ar' => null,
        ]);

        $data = (new POAApplicantResolver($lookup))->resolve([
            'applicant_mode' => 'existing',
            'source_module' => 'trademarks',
            'applicant_id' => 1,
            'applicant_name' => '',
            'applicant_address' => '',
        ]);

        $this->assertSame('Acme', $data['applicant_name']);
        $this->assertSame('Dubai', $data['applicant_address']);
    }
}
