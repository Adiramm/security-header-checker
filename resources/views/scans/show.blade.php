<x-layout title="Scan of {{ $scan->url }}">
    <nav aria-label="Breadcrumb">
        <a href="{{ route('scans.index') }}">All scans</a>
    </nav>

    <h1 class="url">{{ $scan->url }}</h1>
    <p>Scanned {{ $scan->created_at->format('j M Y, H:i') }} UTC</p>

    @if ($scan->headers === null)
        <p class="notice">{{ $scan->error ?? 'This address has not been scanned.' }}</p>
    @else
        <dl>
            <div>
                <dt>Grade</dt>
                <dd>{{ $scan->grade }}</dd>
            </div>
            <div>
                <dt>Score</dt>
                <dd>{{ array_sum($points) }} of 100</dd>
            </div>
            <div>
                <dt>HTTP status</dt>
                <dd>{{ $scan->status_code }}</dd>
            </div>
        </dl>

        @if ($points['Content-Security-Policy'] === 0)
            <p>Without a Content-Security-Policy, the best possible grade is C.</p>
        @endif

        <h2>Security headers</h2>
        <table>
            <thead>
                <tr>
                    <th scope="col">Header</th>
                    <th scope="col">Result</th>
                    <th scope="col">Points</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($points as $name => $earned)
                    @php($value = $scan->headers[$name])
                    <tr>
                        <th scope="row">{{ $name }}</th>
                        <td>
                            @if ($value === null)
                                Missing{{ $earned ? ', but frame-ancestors in the CSP does the same job' : '' }}
                            @else
                                Present{{ $earned ? '' : ', but this value gives no protection' }}
                                <code class="url">{{ $value === '' ? '(empty)' : $value }}</code>
                            @endif
                        </td>
                        <td>{{ $earned }} of {{ $worth[$name] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layout>
