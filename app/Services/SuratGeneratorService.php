<?php

namespace App\Services;

use App\Models\SuratMaster;
use App\Models\SuratDetail;
use App\Models\SuratAnggota;
use App\Models\SuratPanitia;
use App\Models\JenisSurat;
use PhpOffice\PhpWord\TemplateProcessor;
use Carbon\Carbon;

class SuratGeneratorService
{
    public function generate($suratId)
    {
        $master = SuratMaster::findOrFail($suratId);

        $details = SuratDetail::where('surat_id', $suratId)
            ->pluck('field_value', 'field_name')
            ->toArray();

        $anggota = SuratAnggota::where('surat_id', $suratId)->get();
        $panitia = SuratPanitia::where('surat_id', $suratId)->get();

        /*
        |-----------------------------------------
        | AMBIL TEMPLATE DARI JENIS SURAT
        |-----------------------------------------
        */
        $jenis = JenisSurat::findOrFail($master->jenis_surat_id);

        $templatePath = storage_path(
            "app/public/template/" . $jenis->template_file
        );

        if (!file_exists($templatePath)) {
            throw new \Exception("Template tidak ditemukan: " . $templatePath);
        }

        $template = new TemplateProcessor($templatePath);

        /*
        |-----------------------------------------
        | 1. REPLACE FIELD ${}
        |-----------------------------------------
        */
        foreach ($details as $key => $value) {
            $template->setValue($key, $value);
        }

        /*
        |-----------------------------------------
        | 2. SYSTEM GENERATED VALUES
        |-----------------------------------------
        */
        $template->setValue('tanggal_ttd', Carbon::now()->translatedFormat('d F Y'));

        $template->setValue(
            'nomor_surat',
            $this->generateNomorSurat($master)
        );

        $template->setValue('tahun', date('Y'));

        /*
        |-----------------------------------------
        | 3. HANDLE TABLE (REPEATER)
        |-----------------------------------------
        */
        $list = "";

        foreach ($anggota as $i => $row) {
            $list .= ($i + 1) . ". " . $row->nama . " - " . $row->identitas . "\n";
        }

        $template->setValue('list_anggota', $list);

        /*
        |-----------------------------------------
        | 4. SAVE FILE
        |-----------------------------------------
        */
        $fileName = 'surat_' . $master->id . '_' . time() . '.docx';
        $savePath = storage_path("app/surat/{$fileName}");

        if (!file_exists(storage_path("app/surat"))) {
            mkdir(storage_path("app/surat"), 0777, true);
        }

        $template->saveAs($savePath);

        $master->update([
            'file_hasil' => $fileName
        ]);
        return $savePath;
    }

    private function generateNomorSurat($master)
    {
        $tahun = date('Y');

        $count = SuratMaster::where('jenis_surat_id', $master->jenis_surat_id)
            ->whereYear('created_at', $tahun)
            ->count();

        $urut = str_pad($count + 1, 3, '0', STR_PAD_LEFT);

        return $urut . "/SPn-IF/FTRC-UKM/II/" . $tahun;
    }

    private function formatAnggota($data)
    {
        $result = [];

        foreach ($data as $i => $row) {
            $result[] = [
                'anggota' => ($i + 1) . ". " . $row->nama
            ];
        }

        return $result;
    }

    private function formatPanitia($data)
    {
        $result = [];

        foreach ($data as $i => $row) {
            $result[] = [
                'panitia' => ($i + 1) . ". " . $row->nama . " - " . $row->jabatan
            ];
        }

        return $result;
    }
}