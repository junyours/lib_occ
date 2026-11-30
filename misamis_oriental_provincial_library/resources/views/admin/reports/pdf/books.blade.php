<!DOCTYPE html>
<html>
<head>
    @php
    $adminSetting = \App\Models\AdminSetting::getGlobalSettings();

    $logoPath = $adminSetting->logo_path
        ? storage_path('app/public/' . $adminSetting->logo_path)
        : public_path('storage/images/adaptive-icon.png');
    @endphp
    <title>Books Report</title>
    <style>
        body { font-family: Arial, sans-serif; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #4f46e5; color: white; }
        .header { text-align: center; margin-bottom: 20px; }
        .filter-info { margin-bottom: 15px; font-size: 14px; color: #333; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <img src="{{ $logoPath }}" alt="Library Logo"
            style="height: 60px; width: 60px; object-fit: contain;">
        <h1>Library Books Report</h1>
        <p>Generated on: {{ now()->format('F d, Y') }}</p>
        @if(isset($filter))
            <div class="filter-info"><strong>Filter:</strong> {{ $filter }}</div>
        @endif
    </div>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Author</th>
                <th>ISBN</th>
                <th>Category</th>
                <th>Copies (Avail/Total)</th>
                <th>Added Date</th>
            </tr>
        </thead>
        <tbody>
            @foreach($books as $book)
            <tr>
                <td>{{ $book->title }}</td>
                <td>{{ $book->author }}</td>
                <td>{{ $book->isbn }}</td>
                <td>{{ $book->category->name ?? 'N/A' }}</td>
                <td>{{ $book->available_copies }} / {{ $book->total_copies }}</td>
                <td>{{ $book->created_at->format('Y-m-d') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>