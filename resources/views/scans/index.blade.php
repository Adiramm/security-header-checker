<x-layout title="Security Header Checker">
    <h1>Security Header Checker</h1>
    <p>Enter a web address to check which security headers the site sends.</p>

    @if (session('status'))
        <p class="notice" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('scans.store') }}">
        @csrf
        <label for="url">Web address</label>
        <div class="field">
            <input
                type="url"
                id="url"
                name="url"
                value="{{ is_string(old('url')) ? old('url') : '' }}"
                placeholder="https://example.com"
                maxlength="2048"
                required
                @error('url') aria-invalid="true" aria-describedby="url-error" @enderror
            >
            <button type="submit">Scan</button>
        </div>
        @error('url')
            <p class="error" id="url-error">{{ $message }}</p>
        @enderror
    </form>

    <h2>Past scans</h2>
    @if ($scans->isEmpty())
        <p>No scans yet. Your first one will appear here.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th scope="col">Web address</th>
                    <th scope="col">Grade</th>
                    <th scope="col">Result</th>
                    <th scope="col">Submitted (UTC)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($scans as $scan)
                    <tr>
                        <td class="url">{{ $scan->url }}</td>
                        <td>{{ $scan->grade ?? 'None' }}</td>
                        <td>
                            @if ($scan->status_code)
                                Status {{ $scan->status_code }}, {{ count(array_filter($scan->headers, 'is_string')) }} of {{ count($scan->headers) }} headers
                            @else
                                {{ $scan->error ?? 'Not scanned' }}
                            @endif
                        </td>
                        <td>{{ $scan->created_at->format('j M Y, H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($scans->hasPages())
            <nav aria-label="Scan pages">
                @if (! $scans->onFirstPage())
                    <a href="{{ $scans->previousPageUrl() }}">Newer</a>
                @endif
                @if ($scans->hasMorePages())
                    <a href="{{ $scans->nextPageUrl() }}">Older</a>
                @endif
            </nav>
        @endif
    @endif
</x-layout>
