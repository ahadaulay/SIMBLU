<?php

namespace App\Http\Controllers;

use App\Models\ReportAttachment;
use App\Models\ReportEntry;
use App\Models\ReportHistory;
use App\Models\UnitReport;
use App\Services\IndicatorCalculator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('Unit.Report.index');
    }

    public function show(UnitReport $report): View
    {
        Gate::authorize('reporting-view', $report);

        return view('Unit.Report.show', compact('report'));
    }

    public function attachment(ReportAttachment $attachment): StreamedResponse
    {
        Gate::authorize('reporting-view', $attachment->report);
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $attachment->name, ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff']);
    }

    public function history(ReportHistory $history): View
    {
        $report = UnitReport::with(['unit', 'period'])->findOrFail($history->report_id);
        Gate::authorize('reporting-view', $report);

        return view('Unit.Report.history', compact('report', 'history'));
    }

    public function sharedEntry(string $token, IndicatorCalculator $calculator): View
    {
        $entry = $this->findSharedEntry($token, ['report.unit', 'report.period', 'report.attachments']);
        $definition = $entry->definition;

        return view('Public.SharedEntry.show', [
            'entry' => $entry,
            'report' => $entry->report,
            'definition' => $definition,
            'detailField' => $calculator->detailField($definition),
            'rows' => $entry->effectiveRows(),
            'attachments' => $entry->report->attachments->where('entry_id', $entry->id)->values(),
        ]);
    }

    public function sharedAttachment(string $token, ReportAttachment $attachment): StreamedResponse
    {
        $entry = $this->findSharedEntry($token);
        abort_unless(
            $attachment->report_id === $entry->report_id && $attachment->entry_id === $entry->id,
            404
        );
        abort_unless(Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download(
            $attachment->path,
            $attachment->name,
            ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff']
        );
    }

    private function findSharedEntry(string $token, array $relations = []): ReportEntry
    {
        return ReportEntry::query()
            ->with($relations)
            ->where('share_token', $token)
            ->whereIn('visibility', [ReportEntry::VISIBILITY_LINK, ReportEntry::VISIBILITY_PUBLIC])
            ->firstOrFail();
    }
}
