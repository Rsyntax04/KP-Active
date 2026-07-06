<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\HistoryPengajuan;
use App\Models\SuratMaster;
use App\Models\JenisSurat;
use PhpOffice\PhpWord\IOFactory;
use App\Services\SuratGeneratorService;

class MoController extends Controller
{
    public function index()
    {

        $latest = HistoryPengajuan::latest()->take(5)->get();

        return view('mo.dashboard', compact('latest'));
    }

    public function history(Request $request)
    {
        $query = SuratMaster::with([
            'user',
            'jenisSurat'
        ]);


        if ($request->start_date && $request->end_date) {

            $query->whereBetween(
                'created_at',
                [
                    $request->start_date . ' 00:00:00',
                    $request->end_date . ' 23:59:59'
                ]
            );

        }


        $pengajuan = $query
            ->latest()
            ->paginate(10)
            ->withQueryString();



        return view(
            'mo.history',
            compact('pengajuan')
        );
    }
    public function approvalpage()
    {
        $pengajuan = HistoryPengajuan::with(['user', 'surat.jenisSurat'])
            ->whereHas('surat', function ($query) {
                $query->where('status', 'pending');
            })
            ->latest()
            ->paginate(10);

        return view('mo.approval', compact('pengajuan'));
    }

    public function approve($id)
    {
        $data = SuratMaster::findOrFail($id);


        $data->update([
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => Auth::id(),
        ]);


        $service = new SuratGeneratorService();

        $filePath = $service->generate($data->id);


        $data->update([
            'file_hasil' => $filePath
        ]);


        return redirect()
            ->route('mo.approval')
            ->with(
                'success',
                'Pengajuan disetujui dan surat berhasil dibuat'
            );
    }

    public function reject($id)
    {
        $data = SuratMaster::findOrFail($id);

        $data->update([
            'status' => 'rejected'
        ]);

        return back()->with('success', 'Pengajuan ditolak');
    }

    public function templateBuilder()
    {
        $jenisSurat = JenisSurat::all();
        return view('mo.template.builder', compact('jenisSurat'));
    }

    public function uploadWord(Request $request)
    {
        $request->validate([
            'jenis_surat_id' => 'required|exists:jenis_surat,id',
            'template_file' => 'required|mimes:docx'
        ]);

        $jenis = JenisSurat::findOrFail($request->jenis_surat_id);

        $file = $request->file('template_file');

        $fileName = time() . '_' . $file->getClientOriginalName();
        $file->storeAs('template', $fileName, 'public');

        $fullPath = storage_path('app/public/template/' . $fileName);

        $phpWord = \PhpOffice\PhpWord\IOFactory::load($fullPath);
        $writer = \PhpOffice\PhpWord\IOFactory::createWriter($phpWord, 'HTML');

        $htmlPath = storage_path('app/public/template/temp_' . time() . '.html');
        $writer->save($htmlPath);

        $html = file_get_contents($htmlPath);
        $html = $this->cleanHtml($html);

        // 🔥 SAVE TEMPLATE
        $jenis->update([
            'template_file' => $fileName,
            'active_template_file' => $fileName,
            'template_html' => $html
        ]);

        return back()->with('success', 'Template berhasil diupload');
    }

private function cleanHtml($html)
{
    // hapus style Word yang berlebihan
    $html = preg_replace('/style="[^"]*"/', '', $html);

    // rapikan whitespace
    $html = preg_replace('/\s+/', ' ', $html);

    return $html;
}
}

