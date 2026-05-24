<?php

namespace Tests\Unit;

use App\Services\ExportService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class ExportServiceTest extends TestCase
{
    private ExportService $exportService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->exportService = new ExportService();
    }

    public function test_stream_csv_returns_streamed_response(): void
    {
        $headers = ['Name', 'Email', 'Amount'];
        $rows = [
            ['John Doe', 'john@example.com', '100.00'],
            ['Jane Smith', 'jane@example.com', '250.50'],
        ];

        $response = $this->exportService->streamCsv('test.csv', $headers, $rows);

        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertEquals('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('test.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_stream_csv_outputs_correct_content(): void
    {
        $headers = ['Name', 'Email'];
        $rows = [
            ['John Doe', 'john@example.com'],
            ['Jane Smith', 'jane@example.com'],
        ];

        $response = $this->exportService->streamCsv('export.csv', $headers, $rows);

        // Capture the streamed output
        ob_start();
        $response->sendContent();
        $output = ob_get_clean();

        $lines = array_filter(explode("\n", trim($output)));
        $this->assertCount(3, $lines); // 1 header + 2 data rows
        $this->assertStringContainsString('Name', $lines[0]);
        $this->assertStringContainsString('Email', $lines[0]);
        $this->assertStringContainsString('John Doe', $lines[1]);
        $this->assertStringContainsString('Jane Smith', $lines[2]);
    }

    public function test_stream_csv_handles_empty_rows(): void
    {
        $headers = ['Name', 'Email'];
        $rows = [];

        $response = $this->exportService->streamCsv('empty.csv', $headers, $rows);

        ob_start();
        $response->sendContent();
        $output = ob_get_clean();

        $lines = array_filter(explode("\n", trim($output)));
        $this->assertCount(1, $lines); // Only the header row
    }

    public function test_stream_csv_handles_iterable_generator(): void
    {
        $headers = ['ID', 'Value'];

        // Use a generator as the iterable
        $rows = (function () {
            yield ['1', 'first'];
            yield ['2', 'second'];
            yield ['3', 'third'];
        })();

        $response = $this->exportService->streamCsv('generator.csv', $headers, $rows);

        ob_start();
        $response->sendContent();
        $output = ob_get_clean();

        $lines = array_filter(explode("\n", trim($output)));
        $this->assertCount(4, $lines); // 1 header + 3 data rows
    }

    public function test_stream_csv_sets_no_cache_header(): void
    {
        $response = $this->exportService->streamCsv('test.csv', ['Col'], []);

        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
    }
}
