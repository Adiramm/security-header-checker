<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScanRequest;
use App\Models\Scan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function index(): View
    {
        // UUIDv7 ids are time-ordered, so the highest id is the newest scan
        return view('scans.index', ['scans' => Scan::latest('id')->simplePaginate(20)]);
    }

    public function store(StoreScanRequest $request): RedirectResponse
    {
        Scan::create($request->validated());

        return redirect()->route('scans.index')->with('status', 'Web address saved.');
    }
}
