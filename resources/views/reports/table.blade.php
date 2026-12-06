<table class="table table-sm">
    <thead><tr>@foreach ($headers as $header)<th scope="col">{{ $header }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse ($rows as $row)
        <tr @class(['fw-bold' => ($type ?? null) === 'collections' && $loop->last])>
            @foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach
        </tr>
    @empty
        <tr><td colspan="{{ count($headers) }}" class="empty">No data for this report.</td></tr>
    @endforelse
    </tbody>
</table>
