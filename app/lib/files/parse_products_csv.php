<?php
declare(strict_types=1);

/**
 * Purpose: Parse and validate an uploaded products CSV file with row-by-row error reporting and formula-injection guards.
 * Inputs: $filePath (string temp upload path), $maxRows (int limit).
 * Outputs: Array with keys valid_rows, errors, total_rows, header_error.
 * Security notes: Checks file readability and UTF-8 BOM; rejects missing required headers; guards text cells against formula prefixes.
 * Uses: parse_naira_to_kobo, clean_csv_import_text.
 */

/**
 * Parse a products CSV file into validated rows and detailed per-row error entries.
 *
 * @param string $filePath Absolute path to the uploaded CSV temporary file.
 * @param int $maxRows Maximum number of data rows allowed per import batch.
 * @return array{header_error: string, total_rows: int, valid_rows: array<int, array<string, mixed>>, errors: array<int, array{row: int, message: string, raw: string}>}
 */
function parse_products_csv(string $filePath, int $maxRows = 250): array
{
    $fh = @fopen($filePath, 'rb');
    if ($fh === false) {
        return ['header_error' => 'Could not read the uploaded CSV file.', 'total_rows' => 0, 'valid_rows' => [], 'errors' => []];
    }

    $rawHeaders = fgetcsv($fh, 0, ',', '"', '\\');
    if (!is_array($rawHeaders) || $rawHeaders === []) {
        fclose($fh);
        return ['header_error' => 'The CSV file appears to be empty.', 'total_rows' => 0, 'valid_rows' => [], 'errors' => []];
    }

    // Remove UTF-8 BOM if exported from Excel and normalize header names.
    $rawHeaders[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $rawHeaders[0]) ?? (string) $rawHeaders[0];
    $headers = array_map(static fn($h): string => strtolower(trim((string) $h)), $rawHeaders);

    foreach (['name', 'price_naira'] as $required) {
        if (!in_array($required, $headers, true)) {
            fclose($fh);
            return ['header_error' => 'Missing required column: ' . $required . '. Download the template for the exact headers.', 'total_rows' => 0, 'valid_rows' => [], 'errors' => []];
        }
    }

    $validRows = [];
    $errors = [];
    $rowNum = 1;
    $totalRows = 0;

    while (($cells = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
        $rowNum++;
        if ($cells === [null] || implode('', array_map('trim', array_map('strval', $cells))) === '') {
            continue;
        }
        $totalRows++;
        if ($totalRows > $maxRows) {
            $errors[] = ['row' => $rowNum, 'message' => 'Maximum of ' . $maxRows . ' rows per import exceeded.', 'raw' => ''];
            break;
        }

        $assoc = [];
        foreach ($headers as $i => $col) {
            $assoc[$col] = isset($cells[$i]) ? (string) $cells[$i] : '';
        }

        $nameRaw = trim((string) ($assoc['name'] ?? ''));
        $rawSnippet = mb_substr($nameRaw !== '' ? $nameRaw : implode(', ', array_slice($cells, 0, 3)), 0, 80);

        if ($nameRaw === '' || mb_strlen($nameRaw) < 2) {
            $errors[] = ['row' => $rowNum, 'message' => 'Product name is required (at least 2 characters).', 'raw' => $rawSnippet];
            continue;
        }
        if (mb_strlen($nameRaw) > 120) {
            $errors[] = ['row' => $rowNum, 'message' => 'Product name must be 120 characters or fewer.', 'raw' => $rawSnippet];
            continue;
        }

        $priceRaw = trim((string) ($assoc['price_naira'] ?? ''));
        $priceKobo = parse_naira_to_kobo($priceRaw);
        if ($priceKobo === null || $priceKobo <= 0) {
            $errors[] = ['row' => $rowNum, 'message' => 'Invalid price_naira ("' . mb_substr($priceRaw, 0, 24) . '"). Use a positive number like 15000.', 'raw' => $rawSnippet];
            continue;
        }

        $compareRaw = trim((string) ($assoc['compare_at_naira'] ?? ''));
        $compareKobo = null;
        if ($compareRaw !== '') {
            $compareKobo = parse_naira_to_kobo($compareRaw);
            if ($compareKobo === null || $compareKobo < 0) {
                $errors[] = ['row' => $rowNum, 'message' => 'Invalid compare_at_naira ("' . mb_substr($compareRaw, 0, 24) . '").', 'raw' => $rawSnippet];
                continue;
            }
        }

        $stockRaw = trim((string) ($assoc['stock_qty'] ?? ''));
        $stockQty = null;
        if ($stockRaw !== '') {
            if (!preg_match('/^\d+$/', $stockRaw) || (int) $stockRaw > 100000) {
                $errors[] = ['row' => $rowNum, 'message' => 'Invalid stock_qty ("' . mb_substr($stockRaw, 0, 20) . '"). Must be a whole number 0-100000.', 'raw' => $rawSnippet];
                continue;
            }
            $stockQty = (int) $stockRaw;
        }

        $availRaw = strtolower(trim((string) ($assoc['is_available'] ?? '1')));
        $featRaw = strtolower(trim((string) ($assoc['is_featured'] ?? '0')));
        $isAvailable = in_array($availRaw, ['', '1', 'yes', 'true', 'in stock'], true) ? 1 : 0;
        $isFeatured = in_array($featRaw, ['1', 'yes', 'true'], true) ? 1 : 0;

        $formulaFlag = in_array($nameRaw[0], ['=', '+', '-', '@'], true);
        $validRows[] = [
            'row' => $rowNum,
            'name' => mb_substr(clean_csv_import_text($nameRaw), 0, 120),
            'price_kobo' => $priceKobo,
            'compare_at_kobo' => $compareKobo,
            'category' => mb_substr(clean_csv_import_text((string) ($assoc['category'] ?? '')), 0, 80),
            'description' => mb_substr(clean_csv_import_text((string) ($assoc['description'] ?? '')), 0, 3000),
            'variants_text' => mb_substr(clean_csv_import_text((string) ($assoc['variants'] ?? '')), 0, 400),
            'stock_qty' => $stockQty,
            'is_available' => $isAvailable,
            'is_featured' => $isFeatured,
            'formula_guarded' => $formulaFlag,
        ];
    }

    fclose($fh);
    return ['header_error' => '', 'total_rows' => $totalRows, 'valid_rows' => $validRows, 'errors' => $errors];
}
