<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminReportController extends Controller
{
    public function index(Request $request): View
    {
        $validator = Validator::make($request->query(), [
            'status' => ['nullable', 'string', Rule::in([...Report::STATUSES, 'all'])],
        ]);
        $status = $validator->valid()['status'] ?? 'pending';

        $reports = Report::query()
            ->with(['author', 'auction'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->orderByDesc('report_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports.index', [
            'reports' => $reports,
            'status' => $status,
        ])->withErrors($validator);
    }

    public function resolve(Report $report): RedirectResponse
    {
        return $this->updateStatus($report, 'resolved');
    }

    public function dismiss(Report $report): RedirectResponse
    {
        return $this->updateStatus($report, 'dismissed');
    }

    private function updateStatus(Report $report, string $status): RedirectResponse
    {
        $updated = Report::query()
            ->whereKey($report->id)
            ->where('status', 'pending')
            ->update([
                'status' => $status,
                'id_admin' => Auth::id(),
            ]);

        if ($updated !== 1) {
            return redirect()
                ->route('admin.reports.index')
                ->withErrors(['report' => 'This report has already been reviewed. Refresh the list and try again.']);
        }

        return redirect()
            ->route('admin.reports.index')
            ->withSuccess($status === 'resolved' ? 'Report resolved.' : 'Report dismissed.');
    }
}
