<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

final class FeedController
{
    public function __invoke(string $format)
    {
        abort_unless(in_array($format, ['csv', 'json', 'xml'], true), 404);
        $rows = Product::query()->orderBy('id')->cursor();
        if ($format === 'json') {
            return response()->stream(function () use ($rows) {
                echo '[';
                $first = true;
                foreach ($rows as $row) {
                    echo ($first ? '' : ',').json_encode($row->only(['sku', 'name', 'stock']), JSON_THROW_ON_ERROR);
                    $first = false;
                }
                echo ']';
            }, 200, ['Content-Type' => 'application/json']);
        }
        return response()->stream(function () use ($rows, $format) {
            if ($format === 'csv') {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['sku', 'name', 'stock'], ',', '"', '');
                foreach ($rows as $row) {
                    $safe = fn ($value) => preg_match('/^[=+@\-\t\r\n]/', $value) ? "'".$value : $value;
                    fputcsv($out, [$safe($row->sku), $safe($row->name), $row->stock], ',', '"', '');
                }
                fclose($out);
            } else {
                echo '<?xml version="1.0" encoding="UTF-8"?><products>';
                foreach ($rows as $row) {
                    echo '<product><sku>'.htmlspecialchars($row->sku, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</sku><name>'.htmlspecialchars($row->name, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</name><stock>'.(int) $row->stock.'</stock></product>';
                }
                echo '</products>';
            }
        }, 200, ['Content-Type' => $format === 'csv' ? 'text/csv' : 'application/xml']);
    }
}
