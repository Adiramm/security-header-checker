<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScanRequest;
use App\Models\Scan;
use App\Services\HeaderGrader;
use App\Services\HeaderScanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function index(): View
    {
        // UUIDv7 ids are time-ordered, so the highest id is the newest scan
        return view('scans.index', ['scans' => Scan::latest('id')->simplePaginate(20)]);
    }

    public function store(StoreScanRequest $request, HeaderScanner $scanner): RedirectResponse
    {
        $scan = Scan::create($request->validated());

        // shortcut: the visitor waits while we fetch the site, move to a queued job when scans get slow
        $scanner->scan($scan);

        return redirect()->route('scans.show', $scan);
    }

    public function show(Scan $scan, HeaderGrader $grader): View
    {
        return view('scans.show', [
            'scan' => $scan,
            'points' => $grader->points($scan->headers ?? []),
            'worth' => HeaderGrader::POINTS,
        ]);
    }
}
