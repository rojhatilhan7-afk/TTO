<?php

namespace App\Http\Controllers\Veri;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DataCategory;
use App\Models\DataRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataTransferController extends Controller
{
    public function template(DataCategory $kategori): StreamedResponse
    {
        $kategori->load('fields');
        $headers = array_merge(['Başlık'], $kategori->fields->pluck('label')->all());
        $filename = Str::slug($kategori->name).'-sablon.csv';

        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM (Excel'de Türkçe karakter uyumu için)
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importForm(Request $request): View
    {
        $categories = DataCategory::query()->where('is_active', true)->with('fields')->orderBy('name')->get();
        $selectedCategory = $request->filled('kategori')
            ? $categories->firstWhere('id', $request->integer('kategori'))
            : $categories->first();

        return view('veri.ice-aktar', compact('categories', 'selectedCategory'));
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'data_category_id' => ['required', 'exists:data_categories,id'],
            'file' => ['required', 'file', 'max:5120', 'mimes:csv,txt,xlsx'],
        ], [
            'data_category_id.required' => 'Kategori seçimi zorunludur.',
            'file.required' => 'Lütfen bir Excel (.xlsx) veya CSV dosyası seçin.',
            'file.max' => 'Dosya boyutu en fazla 5 MB olabilir.',
            'file.mimes' => 'Yalnızca .xlsx ve .csv dosyaları desteklenir.',
        ]);

        $category = DataCategory::with('fields')->findOrFail($request->integer('data_category_id'));
        $uploaded = $request->file('file');
        $ext = strtolower($uploaded->getClientOriginalExtension());
        $path = $uploaded->getRealPath();

        if (! in_array($ext, ['csv', 'xlsx'], true)) {
            return back()->withErrors(['file' => 'Yalnızca .xlsx ve .csv dosyaları desteklenir.'])->withInput();
        }

        $rows = $this->readSpreadsheetRows($path, $ext);
        if (count($rows) < 2) {
            return back()->withErrors(['file' => 'Dosyada başlık satırı dışında içe aktarılacak veri bulunamadı.'])->withInput();
        }

        $headerRow = array_map(fn ($v) => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $v)), $rows[0]);

        // Başlık sütunlarını eşle: title + alan key/label
        $titleIndex = null;
        $fieldMap = []; // columnIndex => DataField
        $fieldsByNorm = [];

        foreach ($category->fields as $field) {
            $fieldsByNorm[mb_strtolower($field->key)] = $field;
            $fieldsByNorm[mb_strtolower($field->label)] = $field;
        }

        foreach ($headerRow as $idx => $colName) {
            $norm = mb_strtolower($colName);
            if ($titleIndex === null && in_array($norm, ['başlık', 'baslik', 'title', 'ad', 'kayıt başlığı', 'kayit basligi'], true)) {
                $titleIndex = $idx;

                continue;
            }
            if (isset($fieldsByNorm[$norm])) {
                $fieldMap[$idx] = $fieldsByNorm[$norm];
            }
        }

        if ($titleIndex === null) {
            return back()
                ->withErrors(['file' => 'Dosyada "Başlık" (veya "title") sütunu bulunamadı.'])
                ->withInput();
        }

        $validPayloads = [];
        $rowErrors = [];
        $userId = Auth::id();

        foreach (array_slice($rows, 1) as $offset => $rawRow) {
            $lineNo = $offset + 2;

            // Tamamen boş satırları atla
            $nonEmpty = array_filter($rawRow, fn ($cell) => trim((string) $cell) !== '');
            if (empty($nonEmpty)) {
                continue;
            }

            $title = trim((string) ($rawRow[$titleIndex] ?? ''));
            $fieldInput = [];

            foreach ($fieldMap as $colIdx => $field) {
                $rawVal = $rawRow[$colIdx] ?? null;
                if ($rawVal instanceof \DateTimeInterface) {
                    $rawVal = $rawVal->format('Y-m-d');
                } elseif (is_string($rawVal)) {
                    $rawVal = trim($rawVal);
                }

                if ($field->type === 'boolean' && $rawVal !== null && $rawVal !== '') {
                    $low = mb_strtolower((string) $rawVal);
                    if (in_array($low, ['evet', 'true', '1', 'yes', 'e'], true)) {
                        $rawVal = true;
                    } elseif (in_array($low, ['hayır', 'hayir', 'false', '0', 'no', 'h'], true)) {
                        $rawVal = false;
                    }
                } elseif ($rawVal === '') {
                    $rawVal = null;
                }

                $fieldInput[$field->key] = $rawVal;
            }

            $rules = ['title' => ['required', 'string', 'max:255']];
            $attributes = ['title' => 'Başlık'];
            foreach ($category->fields as $field) {
                $rules["fields.{$field->key}"] = $field->validationRules();
                $attributes["fields.{$field->key}"] = $field->label;
            }

            $validator = Validator::make(
                ['title' => $title, 'fields' => $fieldInput],
                $rules,
                [
                    'required' => ':attribute zorunludur.',
                    'numeric' => ':attribute sayı olmalıdır.',
                    'date' => ':attribute geçerli tarih olmalıdır.',
                    'email' => ':attribute geçerli e-posta olmalıdır.',
                    'url' => ':attribute geçerli URL olmalıdır.',
                    'in' => ':attribute geçersiz seçenek içeriyor.',
                    'boolean' => ':attribute Evet/Hayır olmalıdır.',
                ],
                $attributes
            );

            if ($validator->fails()) {
                $rowErrors[] = "Satır {$lineNo}: ".implode(' ', $validator->errors()->all());

                continue;
            }

            $normalizedData = [];
            foreach ($category->fields as $field) {
                $val = $fieldInput[$field->key] ?? null;
                if ($field->type === 'boolean') {
                    $normalizedData[$field->key] = $val === null ? false : (bool) $val;
                } elseif ($field->type === 'number' && $val !== null) {
                    $normalizedData[$field->key] = (float) $val;
                } else {
                    $normalizedData[$field->key] = $val;
                }
            }

            $validPayloads[] = [
                'data_category_id' => $category->id,
                'title' => $title,
                'data' => $normalizedData,
                'status' => 'aktif',
                'created_by' => $userId,
                'updated_by' => $userId,
            ];
        }

        $importedCount = 0;
        if (! empty($validPayloads)) {
            DB::transaction(function () use ($validPayloads, &$importedCount) {
                foreach ($validPayloads as $payload) {
                    DataRecord::withoutEvents(fn () => DataRecord::create($payload));
                    $importedCount++;
                }
            });
        }

        AuditLog::record(
            'veri',
            'import',
            "{$category->name} kategorisine {$importedCount} kayıt içe aktarıldı (".count($rowErrors).' hatalı satır).',
            $category,
            null,
            ['imported' => $importedCount, 'errors' => count($rowErrors), 'file' => $uploaded->getClientOriginalName()]
        );

        $redirect = redirect()->route('veri.ice-aktar.form', ['kategori' => $category->id]);

        if (! empty($rowErrors)) {
            $redirect->with('import_errors', $rowErrors);
            if ($importedCount > 0) {
                return $redirect->with('warning', "{$importedCount} kayıt içe aktarıldı, ".count($rowErrors).' satırda hata oluştu.');
            }

            return $redirect->with('error', 'Hiçbir kayıt içe aktarılamadı. Aşağıdaki satır hatalarını kontrol edin.');
        }

        return redirect()
            ->route('veri.kayit.index', ['kategori' => $category->id])
            ->with('success', "{$importedCount} kayıt başarıyla içe aktarıldı.");
    }

    public function export(Request $request): BinaryFileResponse|RedirectResponse
    {
        $request->validate([
            'kategori' => ['required', 'exists:data_categories,id'],
            'format' => ['nullable', 'in:xlsx,csv'],
        ]);

        $category = DataCategory::with('fields')->findOrFail($request->integer('kategori'));
        $format = $request->query('format', 'xlsx');
        $status = $request->query('durum', 'aktif');
        $q = trim((string) $request->query('q', ''));

        $records = DataRecord::query()
            ->where('data_category_id', $category->id)
            ->when(in_array($status, ['aktif', 'arsiv'], true), fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->search($q))
            ->latest('updated_at')
            ->get();

        $headers = array_merge(
            ['Başlık', 'Durum'],
            $category->fields->pluck('label')->all(),
            ['Oluşturulma']
        );

        $tempDir = storage_path('app/private/exports');
        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $tempFile = $tempDir.'/export_'.Str::random(16).'.'.$format;

        $writer = $format === 'csv' ? new CsvWriter() : new XlsxWriter();
        $writer->openToFile($tempFile);
        $writer->addRow(Row::fromValues($headers));

        foreach ($records as $record) {
            $rowValues = [
                $record->title,
                $record->status === 'arsiv' ? 'Arşiv' : 'Aktif',
            ];
            foreach ($category->fields as $field) {
                $val = $record->data[$field->key] ?? null;
                $rowValues[] = $val === null ? '' : $field->formatValue($val);
            }
            $rowValues[] = $record->created_at?->format('d.m.Y H:i') ?? '';
            $writer->addRow(Row::fromValues($rowValues));
        }
        $writer->close();

        AuditLog::record(
            'veri',
            'export',
            "{$category->name} kategorisinden {$records->count()} kayıt ({$format}) dışa aktarıldı.",
            $category,
            null,
            ['count' => $records->count(), 'format' => $format]
        );

        $downloadName = Str::slug($category->name).'-'.date('Ymd-His').'.'.$format;

        return response()->download($tempFile, $downloadName)->deleteFileAfterSend(true);
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function readSpreadsheetRows(string $path, string $ext): array
    {
        if ($ext === 'csv') {
            $firstLine = fgets(fopen($path, 'r')) ?: '';
            $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
            $options = new CsvReaderOptions();
            $options->FIELD_DELIMITER = $delimiter;
            $reader = new CsvReader($options);
        } else {
            $reader = new XlsxReader();
        }

        $reader->open($path);
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break; // İlk sayfa
        }
        $reader->close();

        return $rows;
    }
}
