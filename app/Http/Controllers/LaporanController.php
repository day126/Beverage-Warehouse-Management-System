<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateStokFisikRequest;
use App\Models\Barang;
use App\Support\CsvSanitizer;
use App\Support\LaporanBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(): View
    {
        $types = collect(LaporanBuilder::TYPES)
            ->filter(fn (array $meta, string $type) => Gate::allows('view-laporan', $type));

        return view('laporan.index', compact('types'));
    }

    public function show(Request $request, string $type): View|StreamedResponse|Response
    {
        abort_unless(isset(LaporanBuilder::TYPES[$type]), 404);
        Gate::authorize('view-laporan', $type);

        if ($type === 'kartu-stok') {
            $request->validate(['barang_id' => ['nullable', 'integer', 'min:1', 'exists:barangs,id']]);
        }

        $filters = LaporanBuilder::filters($request);
        if ($type === 'bulanan') {
            $validated = $request->validate([
                'bulan' => ['sometimes', 'required', 'date_format:Y-m', 'after_or_equal:1000-01', 'before_or_equal:9998-12'],
            ]);
            $month = Carbon::createFromFormat('!Y-m', $validated['bulan'] ?? now()->format('Y-m'));
            $filters['start'] = $month->copy()->startOfMonth()->toDateString();
            $filters['end'] = $month->copy()->endOfMonth()->toDateString();
        }
        $report = LaporanBuilder::build($type, $filters);

        $export = $request->query('export');
        if (in_array($export, ['csv', 'pdf'], true)) {
            Gate::authorize('export-laporan');
        }

        if ($export === 'csv') {
            return $this->csv($type, $report, $filters);
        }
        if ($export === 'pdf') {
            return $this->pdf($type, $report, $filters);
        }

        return view($type === 'selisih-stok' ? 'laporan.selisih' : 'laporan.show', [
            'type' => $type,
            'meta' => LaporanBuilder::TYPES[$type],
            'report' => $report,
            'filters' => $filters,
            'kategoris' => LaporanBuilder::kategoriOptions($type !== 'selisih-stok'),
            'barangs' => $type === 'kartu-stok' ? Barang::withTrashed()->orderBy('nama_barang')->get() : collect(),
        ]);
    }

    public function updateStokFisik(UpdateStokFisikRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $ids = array_map('intval', array_keys($data['stok_fisik']));
        $barangs = Barang::query()->whereIn('id', $ids)->get()->keyBy('id');

        foreach ($data['stok_fisik'] as $id => $value) {
            $barang = $barangs->get((int) $id);
            if ($barang === null || $value === null || $barang->stok_fisik === (int) $value) {
                continue;
            }

            $barang->fill([
                'stok_fisik' => (int) $value,
                'stok_fisik_at' => now(),
            ])->save();
        }

        return redirect()->route('laporan.show', ['type' => 'selisih-stok', 'kategori' => $request->input('kategori')])
            ->with('success', 'Stok fisik berhasil diperbarui.');
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $filters
     */
    private function csv(string $type, array $report, array $filters): StreamedResponse
    {
        $period = $type === 'bulanan' ? substr($filters['start'], 0, 7).'-' : '';
        $filename = $type.'-'.$period.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_column($report['columns'], 'label'));

            foreach ($report['rows'] as $row) {
                $line = [];
                foreach ($report['columns'] as $col) {
                    $value = $row[$col['key']] ?? '';
                    $line[] = $col['type'] === 'text' ? CsvSanitizer::sanitize($value) : $value;
                }
                fputcsv($out, $line);
            }

            if ($report['footer']) {
                fputcsv($out, []);
                foreach ($report['footer'] as $label => $value) {
                    fputcsv($out, [$label, $value]);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<string, mixed>  $report
     * @param  array<string, mixed>  $filters
     */
    private function pdf(string $type, array $report, array $filters): Response
    {
        $meta = LaporanBuilder::TYPES[$type];

        return Pdf::loadView('laporan.pdf', compact('report', 'filters', 'meta'))
            ->setPaper('a4', 'landscape')
            ->download($type.'-'.now()->format('Ymd-His').'.pdf');
    }
}
