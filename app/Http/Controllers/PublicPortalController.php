<?php

namespace App\Http\Controllers;

use App\Models\BaselineResearchStat;
use App\Models\Dataset;
use App\Models\District;
use App\Models\SpatialLayer;
use App\Services\No2QueryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPortalController extends Controller
{
    public function __construct(private readonly No2QueryService $queryService)
    {
    }

    public function home(): View
    {
        $periodsData = $this->queryService->getAvailablePeriods(Dataset::TYPE_OBSERVASI);
        $trends = $this->queryService->getTrendsAndTableData([
            'level' => 'average',
            'data_type' => Dataset::TYPE_OBSERVASI,
            'year_from' => 2021,
            'year_to' => 2025,
            'per_page' => 37,
        ]);

        $choropleth = $this->queryService->getChoroplethData([
            'mode' => 'average',
            'data_type' => Dataset::TYPE_OBSERVASI,
        ]);

        $rows = collect($trends['table']['rows'])->sortByDesc('value_umol')->values();
        $top3 = $rows->take(3);
        $bottom3 = $rows->sortBy('value_umol')->take(3)->values();

        // Compute 2025 vs 2021 change summary from published data
        $change = $this->queryService->getChoroplethData([
            'mode' => 'change',
            'start_year' => 2021,
            'end_year' => 2025,
            'data_type' => Dataset::TYPE_OBSERVASI,
        ]);
        $changeVals = collect($change['items'])->pluck('value_umol')->filter(fn ($v) => $v !== null)->sort()->values();
        $decreasedCount = $changeVals->filter(fn ($v) => $v < 0)->count();
        $medianChange = $changeVals->count() > 0 ? $changeVals->median() : null;

        $layers = SpatialLayer::pluck('feature_count', 'slug');

        return view('public.home', [
            'districtCount' => District::count(),
            'publishedPeriodsCount' => count($periodsData['periods']),
            'observationCount' => count($periodsData['periods']) * District::count(),
            'portCount' => (int) ($layers['fasilitas_pelabuhan'] ?? 15),
            'spbuCount' => (int) ($layers['spbu'] ?? 68),
            'annualSummary' => $trends['annual_summary'],
            'top3' => $top3,
            'bottom3' => $bottom3,
            'decreasedCount' => $decreasedCount,
            'totalChangeDistricts' => $changeVals->count(),
            'medianChange' => $medianChange !== null ? round($medianChange, 2) : null,
            'choropleth' => $choropleth,
        ]);
    }

    public function map(Request $request): View
    {
        $periodsData = $this->queryService->getAvailablePeriods();
        $layers = SpatialLayer::orderBy('id')->get()->keyBy('slug');
        $districts = District::orderBy('name')->get(['id', 'code', 'name', 'regency', 'in_port_buffer_edge', 'in_port_buffer_centroid']);

        return view('public.map', [
            'periods' => $periodsData['periods'],
            'years' => $periodsData['years'],
            'layers' => $layers,
            'districts' => $districts,
            'initialParams' => [
                'mode' => $request->query('mode', 'average'),
                'period' => $request->query('period', ''),
                'year' => $request->query('year', '2025'),
                'data_type' => $request->query('data_type', Dataset::TYPE_OBSERVASI),
                'preset' => $request->query('preset', 'P2'),
            ],
        ]);
    }

    public function trends(Request $request): View
    {
        $periodsData = $this->queryService->getAvailablePeriods();
        $districts = District::orderBy('regency')->orderBy('name')->get(['id', 'code', 'name', 'regency']);

        return view('public.trends', [
            'periods' => $periodsData['periods'],
            'years' => $periodsData['years'],
            'districts' => $districts,
            'initialFilters' => [
                'level' => $request->query('level', 'average'),
                'data_type' => $request->query('data_type', Dataset::TYPE_OBSERVASI),
                'regency' => $request->query('regency', 'all'),
                'year_from' => (int) $request->query('year_from', 2021),
                'year_to' => (int) $request->query('year_to', 2025),
            ],
        ]);
    }

    public function about(): View
    {
        $stats = BaselineResearchStat::all()->keyBy('key');
        $layers = SpatialLayer::orderBy('id')->get();

        return view('public.about', [
            'spearman' => $stats->get('spearman_2021_2025'),
            'mannWhitney' => $stats->get('mann_whitney_2021_2025'),
            'moransI' => $stats->get('morans_i_2021_2025'),
            'layers' => $layers,
        ]);
    }
}
