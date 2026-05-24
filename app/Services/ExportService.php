<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportService
{
    /**
     * Stream a CSV file download with given headers and row data.
     *
     * Uses fputcsv() with a streamed response to handle large datasets
     * without exhausting memory. Each row should be an array of values
     * matching the order of the headers.
     *
     * @param string $filename The download filename (e.g. 'transactions.csv')
     * @param array $headers Column headers for the CSV first row
     * @param iterable $rows Iterable of rows, where each row is an array of values
     * @return StreamedResponse
     */
    public function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $response = new StreamedResponse(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');

            // Write the header row
            fputcsv($handle, $headers);

            // Write each data row
            foreach ($rows as $row) {
                fputcsv($handle, is_array($row) ? $row : (array) $row);
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', "attachment; filename=\"{$filename}\"");
        $response->headers->set('Cache-Control', 'no-store, no-cache');

        return $response;
    }

    /**
     * Generate a PDF from a Blade view and return it as a download response.
     *
     * Uses barryvdh/laravel-dompdf to render the given Blade view with
     * the provided data array, then returns a download response.
     *
     * @param string $view The Blade view name (e.g. 'merchant.reports.pdf')
     * @param array $data Data to pass to the Blade view
     * @param string $filename The download filename (e.g. 'report.pdf')
     * @return Response
     */
    public function generatePdf(string $view, array $data, string $filename): Response
    {
        $pdf = Pdf::loadView($view, $data);

        return $pdf->download($filename);
    }
}
