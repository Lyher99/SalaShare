<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Material;
use App\Services\MaterialStorage;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(MaterialStorage $storage): View
    {
        $availableBytes = false;
        if ($storage->isLocalDisk()) {
            $diskRoot = $storage->disk()->path('');
            $availableBytes = is_dir($diskRoot) ? disk_free_space($diskRoot) : false;
        }
        $start = now()->subDays(29)->startOfDay();
        $downloads = DB::table('download_logs')->where('created_at', '>=', $start)
            ->selectRaw('date(created_at) as day, count(*) as total')->groupByRaw('date(created_at)')->orderByDesc('day')->get();
        $popular = Material::query()->withCount(['downloadLogs as recent_downloads' => fn ($query) => $query->where('created_at', '>=', $start)])
            ->whereHas('downloadLogs', fn ($query) => $query->where('created_at', '>=', $start))->orderByDesc('recent_downloads')->limit(10)->get();

        return view('admin.dashboard', [
            'downloads' => $downloads,
            'popular' => $popular,
            'materialBytes' => Material::whereIn('status', ['published', 'hidden'])->sum('size'),
            'availableBytes' => $availableBytes,
        ]);
    }
}
