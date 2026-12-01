<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use App\Services\ImportService;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    public function template(ImportService $service)
    {
        return $service->templateDownload();
    }

    public function store(Request $request, ImportService $service)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv,txt', 'max:10240'],
        ], [
            'file.required' => 'Berkas import wajib dipilih.',
            'file.mimes' => 'Format berkas harus .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran berkas maksimal 10 MB.',
        ]);

        $result = $service->import($request->file('file')->getRealPath(), $request->user());

        ActivityLogger::log(
            'import.completed',
            'Impor data kegiatan survei melalui Excel.',
            null,
            ['created' => $result['created'], 'updated' => $result['updated'], 'failed' => $result['failed']]
        );

        $message = $result['created'].' kegiatan ditambahkan, '.$result['updated'].' diperbarui, '.$result['failed'].' gagal.';

        return redirect()
            ->route('settings.index', ['tab' => 'import'])
            ->with('success', 'Impor selesai. '.$message)
            ->with('import_result', $result);
    }
}
