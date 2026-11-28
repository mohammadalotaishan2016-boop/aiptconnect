<?php

namespace Modules\TradeMarks\Tests\Unit;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Mockery;
use Modules\TradeMarks\Services\TrademarkTicketImageService;
use Tests\TestCase;

class TrademarkTicketImageServiceTest extends TestCase
{
    public function test_update_logo_saves_image_and_updates_ticket_paths(): void
    {
        $directory = sys_get_temp_dir() . '/tm-image-test-' . uniqid();
        mkdir($directory, 0755, true);
        $builder = Mockery::mock();
        $builder->shouldReceive('where')->once()->with('id', 17)->andReturnSelf();
        $builder->shouldReceive('update')->once()->with([
            'img_paths' => 'trademark_17.png',
            'imageexport' => 'trademark_17.png',
        ])->andReturn(1);
        DB::shouldReceive('table')->once()->with('trade_mark_tickets')->andReturn($builder);

        try {
            $result = app(TrademarkTicketImageService::class)->updateLogo(
                17,
                UploadedFile::fake()->createWithContent('logo.png', 'image-bytes'),
                null,
                $directory
            );

            $this->assertNull($result);
            $this->assertSame('image-bytes', file_get_contents($directory . '/trademark_17.png'));
        } finally {
            if (file_exists($directory . '/trademark_17.png')) {
                unlink($directory . '/trademark_17.png');
            }
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }
}
