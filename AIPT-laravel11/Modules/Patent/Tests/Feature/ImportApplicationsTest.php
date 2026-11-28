<?php

namespace Modules\Patent\Tests\Feature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use DB;

class ImportApplicationsTest extends TestCase
{
    use RefreshDatabase; // تعمل Reset للقاعدة لكل Test

    public function test_import_applications_excel_validation_and_insert()
    {
        Excel::fake();

        $file = UploadedFile::fake()->createWithContent(
            'applications.xlsx',
            implode("\n", [
                'route,service,client_ref,aipt_ref,,application_title,,pct no,pct_date,filing_date,filing no,,associate_name,,applicants,procedure_name,status,methode_name',
                'R1,S1,CR1,AR1,,App1,,PCT001,2025-11-15,2025-11-15,FIL001,,Assoc1,,Applicant1,Proc1,Active,M1',
            ])
        );

        $country = DB::table('pt_countries')->insertGetId(['name' => 'Egypt', 'created_at' => now(), 'updated_at' => now()]);

        $response = $this->post('/import-applications', [
            'file' => $file,
            'country_id' => $country,
        ]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('pt_patent_tkts', ['pct_no' => 'PCT001']);
        $this->assertDatabaseHas('pt_country_details_tkts', ['filing_no' => 'FIL001', 'country_id' => $country]);
    }

    public function test_import_applications_with_wrong_excel_header()
    {
        $file = UploadedFile::fake()->createWithContent(
            'bad.xlsx',
            "wrong,columns,here\nvalue1,value2"
        );

        $country = DB::table('pt_countries')->insertGetId(['name' => 'Egypt', 'created_at' => now(), 'updated_at' => now()]);

        $response = $this->post('/import-applications', [
            'file' => $file,
            'country_id' => $country,
        ]);

        $response->assertSessionHas('error', 'Error: Please check the Excel file .');
    }
}
