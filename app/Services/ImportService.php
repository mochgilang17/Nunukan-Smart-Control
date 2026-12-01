<?php

namespace App\Services;

use App\Models\Realization;
use App\Models\Survey;
use App\Models\Team;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImportService
{
    private const HEADER_ALIASES = [
        'kode' => 'kode',
        'kode_survei' => 'kode',
        'nama' => 'nama',
        'nama_kegiatan' => 'nama',
        'nama_survei' => 'nama',
        'deskripsi' => 'deskripsi',
        'uraian' => 'deskripsi',
        'tim' => 'tim',
        'tim_penanggung_jawab' => 'tim',
        'kode_tim' => 'tim',
        'ketua' => 'ketua',
        'ketua_tim' => 'ketua',
        'jenis' => 'jenis',
        'jenis_survei' => 'jenis',
        'kategori' => 'jenis',
        'tahun' => 'tahun',
        'periode' => 'tahun',
        'target' => 'target',
        'satuan' => 'satuan',
        'satuan_target' => 'satuan',
        'realisasi' => 'realisasi',
        'indikator' => 'indikator',
        'indikator_keberhasilan' => 'indikator',
        'tanggal_mulai' => 'tanggal_mulai',
        'mulai' => 'tanggal_mulai',
        'start_date' => 'tanggal_mulai',
        'deadline' => 'deadline',
        'batas_waktu' => 'deadline',
        'status' => 'status',
        'catatan' => 'catatan',
        'catatan_perkembangan' => 'catatan',
        'progress_notes' => 'catatan',
        'tim_pendukung' => 'tim_pendukung',
    ];

    private const STATUS_ALIASES = [
        'selesai' => Survey::STATUS_COMPLETED,
        'completed' => Survey::STATUS_COMPLETED,
        'berjalan' => Survey::STATUS_RUNNING,
        'running' => Survey::STATUS_RUNNING,
        'direncanakan' => Survey::STATUS_PLANNED,
        'planned' => Survey::STATUS_PLANNED,
        'dibatalkan' => Survey::STATUS_CANCELLED,
        'cancelled' => Survey::STATUS_CANCELLED,
        'batal' => Survey::STATUS_CANCELLED,
    ];

    /**
     * @return array{created: int, updated: int, failed: int, errors: array<int, string>, warnings: array<int, string>}
     */
    public function import(string $path, ?User $actor = null): array
    {
        $result = ['created' => 0, 'updated' => 0, 'failed' => 0, 'errors' => [], 'warnings' => []];

        try {
            $spreadsheet = IOFactory::load($path);
        } catch (\Throwable $e) {
            $result['failed'] = 1;
            $result['errors'][] = 'File tidak dapat dibaca. Pastikan format file Excel (.xlsx/.xls) atau CSV.';

            return $result;
        }

        $rows = $spreadsheet->getSheet(0)->toArray(null, true, false, false);
        $headerIndex = null;
        $columns = [];

        foreach (array_slice($rows, 0, 15, true) as $index => $row) {
            $normalized = array_map(fn ($value) => $this->normalizeHeader((string) $value), $row);

            if (in_array('kode', $normalized, true) && (in_array('nama', $normalized, true) || in_array('nama_kegiatan', $normalized, true))) {
                $headerIndex = $index;
                foreach ($normalized as $columnIndex => $header) {
                    if (isset(self::HEADER_ALIASES[$header])) {
                        $columns[self::HEADER_ALIASES[$header]] = $columnIndex;
                    }
                }
                break;
            }
        }

        if ($headerIndex === null) {
            $result['failed'] = 1;
            $result['errors'][] = 'Baris header tidak ditemukan. Pastikan file memiliki kolom "Kode" dan "Nama".';

            return $result;
        }

        $teams = Team::query()->get();
        $users = User::query()->where('is_active', true)->get();

        foreach (array_slice($rows, $headerIndex + 1, null, true) as $index => $row) {
            $rowNumber = $index + 1;
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $get = function (string $key, $default = null) use ($row, $columns) {
                if (! array_key_exists($key, $columns)) {
                    return $default;
                }

                $value = $row[$columns[$key]] ?? null;

                return is_string($value) ? trim($value) : $value;
            };

            $code = strtoupper(trim((string) $get('kode')));
            $name = trim((string) $get('nama'));

            if ($code === '' || $name === '') {
                $result['failed']++;
                $result['errors'][] = 'Baris '.$rowNumber.': kode dan nama kegiatan wajib diisi.';

                continue;
            }

            $existing = Survey::withTrashed()->where('code', $code)->first();

            $team = $this->resolveTeam($get('tim'), $teams);
            if (! $team && ! $existing) {
                $result['failed']++;
                $result['errors'][] = 'Baris '.$rowNumber.': tim "'.$get('tim').'" tidak ditemukan. Gunakan kode tim yang terdaftar.';

                continue;
            }

            $targetRaw = $get('target');
            $target = $this->toNumber($targetRaw);

            if (! $existing && ($target === null || $target < 0)) {
                $result['failed']++;
                $result['errors'][] = 'Baris '.$rowNumber.': target wajib berupa angka dan tidak boleh negatif.';

                continue;
            }

            $unit = trim((string) $get('satuan')) ?: ($existing?->unit ?? 'unit');
            $category = strtolower(trim((string) $get('jenis')));
            if (! array_key_exists($category, Survey::CATEGORIES)) {
                $category = $existing?->category ?? 'survei';
            }

            $startDate = $this->toDate($get('tanggal_mulai'));
            $deadline = $this->toDate($get('deadline'));

            if ($startDate && $deadline && $deadline->lt($startDate)) {
                $result['failed']++;
                $result['errors'][] = 'Baris '.$rowNumber.': deadline tidak boleh sebelum tanggal mulai.';

                continue;
            }

            $period = (int) ($get('tahun') ?: ($existing?->period ?? ($deadline?->year ?? now()->year)));
            if ($period < 2020 || $period > 2100) {
                $period = (int) ($deadline?->year ?? now()->year);
            }

            $statusRaw = strtolower(trim((string) $get('status')));
            $status = self::STATUS_ALIASES[$statusRaw] ?? null;

            $realisationRaw = $get('realisasi');
            $realisation = $this->toNumber($realisationRaw);
            $previousRealisation = (float) ($existing?->realisasi ?? 0);
            $newRealisation = $realisation ?? $previousRealisation;

            if ($status === null) {
                $status = $this->inferStatus(
                    $target ?? (float) ($existing?->target ?? 0),
                    $newRealisation,
                    $startDate,
                    $existing
                );
            }

            if ($status === Survey::STATUS_COMPLETED) {
                $completedAt = $existing?->completed_at ?? $deadline ?? now();
            } else {
                $completedAt = null;
            }

            $leader = $this->resolveUser($get('ketua'), $users);

            $attributes = [
                'name' => $name,
                'description' => $this->emptyToNull($get('deskripsi')) ?? $existing?->description,
                'team_id' => $team?->id ?? $existing?->team_id,
                'leader_id' => $leader?->id ?? $existing?->leader_id,
                'target' => $target ?? (float) ($existing?->target ?? 0),
                'realisasi' => $newRealisation,
                'unit' => $unit,
                'indicator' => $this->emptyToNull($get('indikator')) ?? $existing?->indicator,
                'start_date' => $startDate?->toDateString() ?? $existing?->start_date?->toDateString(),
                'deadline' => $deadline?->toDateString() ?? $existing?->deadline?->toDateString(),
                'completed_at' => $completedAt?->toDateString(),
                'status' => $status,
                'category' => $category,
                'period' => $period,
                'progress_notes' => $this->emptyToNull($get('catatan')) ?? $existing?->progress_notes,
                'created_by' => $existing?->created_by ?? $actor?->id,
            ];

            $wasExisting = (bool) $existing;

            try {
                DB::transaction(function () use ($existing, $attributes, $code, $realisation, $previousRealisation, $get, $teams, $actor) {
                    if ($existing) {
                        if ($existing->trashed()) {
                            $existing->restore();
                        }
                        $existing->update($attributes);
                        $survey = $existing;
                    } else {
                        $survey = Survey::create($attributes + ['code' => $code]);
                    }

                    if ($realisation !== null && abs($realisation - $previousRealisation) > 0.001) {
                        Realization::create([
                            'survey_id' => $survey->id,
                            'team_id' => $survey->team_id,
                            'user_id' => $actor?->id,
                            'value' => $realisation - $previousRealisation,
                            'previous_total' => $previousRealisation,
                            'new_total' => $realisation,
                            'realization_date' => now()->toDateString(),
                            'notes' => 'Penyesuaian realisasi melalui import Excel.',
                        ]);
                    }

                    $supporting = $this->emptyToNull($get('tim_pendukung'));
                    if ($supporting) {
                        foreach (preg_split('/[,;]/', (string) $supporting) as $teamCode) {
                            $supportTeam = $this->resolveTeam(trim($teamCode), $teams);
                            if ($supportTeam && $supportTeam->id !== $survey->team_id) {
                                $survey->assignments()->updateOrCreate(
                                    ['team_id' => $supportTeam->id],
                                    ['role' => 'pendukung']
                                );
                            }
                        }
                    }
                });

                if ($wasExisting) {
                    $result['updated']++;
                } else {
                    $result['created']++;
                }
            } catch (\Throwable $e) {
                report($e);
                $result['failed']++;
                $result['errors'][] = 'Baris '.$rowNumber.': gagal menyimpan data ('.$e->getMessage().').';
            }
        }

        return $result;
    }

    public function templateDownload()
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data Survei');

        $headers = [
            'Kode', 'Nama', 'Deskripsi', 'Tim', 'Ketua', 'Jenis', 'Tahun',
            'Target', 'Satuan', 'Realisasi', 'Indikator', 'Tanggal Mulai',
            'Deadline', 'Status', 'Catatan', 'Tim Pendukung',
        ];

        $sheet->fromArray($headers, null, 'A1');
        $sheet->getStyle('A1:P1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '145C9E']],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);
        $sheet->freezePane('A2');

        foreach (range('A', 'P') as $column) {
            $sheet->getColumnDimension($column)->setWidth($column === 'B' ? 45 : 20);
        }

        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->fromArray([
            ['PETUNJUK IMPORT DATA KEGIATAN SURVEI'],
            ['Nunukan Smart Control - BPS Kabupaten Nunukan'],
            [''],
            ['Kolom', 'Keterangan'],
            ['Kode', 'Wajib. Kode unik kegiatan. Data dengan kode yang sudah ada akan diperbarui.'],
            ['Nama', 'Wajib. Nama lengkap kegiatan survei.'],
            ['Tim', 'Wajib untuk data baru. Kode tim (TSS, TSP, TNW, TIPDS, TUK) atau nama tim.'],
            ['Ketua', 'Opsional. Username atau nama ketua tim.'],
            ['Jenis', 'survei, sensus, pemutakhiran, pendataan, atau lainnya.'],
            ['Tahun', 'Tahun periode, contoh 2026.'],
            ['Target', 'Wajib untuk data baru. Angka tanpa pemisah ribuan.'],
            ['Satuan', 'Contoh: Rumah Tangga, Desa/Kelurahan, Responden.'],
            ['Realisasi', 'Angka kumulatif realisasi saat ini. Perubahan akan dicatat pada riwayat realisasi.'],
            ['Tanggal Mulai / Deadline', 'Format YYYY-MM-DD, contoh 2026-03-01.'],
            ['Status', 'planned, running, completed, atau cancelled.'],
            ['Tim Pendukung', 'Kode tim pendukung, pisahkan dengan koma bila lebih dari satu.'],
            [''],
            ['Catatan: hapus baris ini dan baris petunjuk tidak perlu diunggah. Unggah file dengan tab Data Survei aktif.'],
        ], null, 'A1');

        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $guide->getStyle('A4:B4')->getFont()->setBold(true);
        $guide->getColumnDimension('A')->setWidth(24);
        $guide->getColumnDimension('B')->setWidth(90);
        $guide->getStyle('B5:B15')->getAlignment()->setWrapText(true);

        $spreadsheet->setActiveSheetIndex(0);

        $directory = storage_path('app/temp');
        if (! is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $filename = 'Template-Import-Survei-Nunukan-Smart-Control.xlsx';
        $path = $directory.DIRECTORY_SEPARATOR.$filename;
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    private function inferStatus(float $target, float $realisation, $startDate, ?Survey $existing): string
    {
        if ($target > 0 && $realisation >= $target) {
            return Survey::STATUS_COMPLETED;
        }

        if ($existing) {
            return $existing->status === Survey::STATUS_COMPLETED
                ? Survey::STATUS_RUNNING
                : ($existing->status ?: Survey::STATUS_RUNNING);
        }

        if ($startDate && $startDate->isFuture()) {
            return Survey::STATUS_PLANNED;
        }

        return Survey::STATUS_RUNNING;
    }

    private function resolveTeam($value, $teams): ?Team
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return $teams->first(fn (Team $team) => strcasecmp($team->code, $value) === 0 || strcasecmp($team->name, $value) === 0);
    }

    private function resolveUser($value, $users): ?User
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return $users->first(fn (User $user) => strcasecmp($user->username, $value) === 0 || strcasecmp($user->name, $value) === 0);
    }

    private function normalizeHeader(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';

        return trim($value, '_');
    }

    private function toNumber($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $clean = str_replace(['.', ','], ['', '.'], (string) $value);

        return is_numeric($clean) ? (float) $clean : null;
    }

    private function toDate($value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject($value))->startOfDay();
            }

            return Carbon::parse((string) $value)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function emptyToNull($value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return is_string($value) ? trim($value) : (string) $value;
    }

    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
