<!DOCTYPE html>
<html>
<head>
    <title>Print Barcodes</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        
        /* Setup para sa A4 Paper - Gamay ang margin aron kaigo ang 32 */
        @page {
            size: A4 portrait;
            margin: 5mm; /* Gi-kunhoran ang margin aron modako ang space */
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #fff;
        }
        
        /* Print Header */
        .print-header {
            text-align: center;
            margin-bottom: 6px;
            padding-bottom: 4px;
            border-bottom: 2px solid #0f4c2a;
        }
        .print-header h1 {
            font-size: 12px;
            color: #0f4c2a;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .print-header .filter-info {
            font-size: 8px;
            color: #1a7a42;
            font-weight: 700;
            margin-top: 2px;
            background: #f0fdf4;
            display: inline-block;
            padding: 1px 6px;
            border-radius: 99px;
            border: 1px solid #c6e8d4;
        }

        /* Barcode Grid - 4 columns */
        .barcode-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr); 
            gap: 4px; 
        }

        /* Barcode Box Design - Gi-fix ang height para sa 32 per page */
        .barcode-box {
            text-align: center;
            border: 1px solid #c6e8d4;
            padding: 4px;
            border-radius: 3px;
            page-break-inside: avoid; 
            height: 72px; /* Height nga moigo sa 8 rows (8 x 72 = 576px) */
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .barcode-box .lib-name {
            font-size: 6px;
            font-weight: 800;
            color: #0f4c2a;
            text-transform: uppercase;
            margin-bottom: 0px;
        }

        .barcode-box img {
            max-width: 100%;
            height: 22px; /* Mas gamay nga barcode image */
            object-fit: contain;
            display: block;
            margin: 0 auto;
        }

        .barcode-box .barcode-number {
            font-size: 8px;
            font-weight: 700;
            font-family: 'Courier New', monospace;
            color: #1c2b22;
            letter-spacing: 0.5px;
            background: #f0fdf4;
            padding: 0px 3px;
            border-radius: 2px;
            display: inline-block;
            border: 1px dashed #c6e8d4;
            margin-top: 0px;
        }

        /* ✅ Gi-apil na ang Category ug Title */
        .barcode-box .book-details {
            font-size: 6px;
            color: #5a7265;
            font-weight: 600;
            line-height: 1.05;
            margin-top: 1px;
            display: -webkit-box;
            -webkit-line-clamp: 2; /* Maximum 2 lines ra */
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .barcode-box .book-details span {
            color: #0f4c2a;
            font-weight: 800;
        }

        /* No Data */
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #5a7265;
            font-size: 14px;
        }

        /* Print Styles */
        @media print {
            body { padding: 0; background: #fff; }
            .print-header { padding: 0 0 4px 0; margin-bottom: 6px; }
            
            .barcode-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 4px;
            }
            
            .barcode-box {
                border: 1px solid #999;
                box-shadow: none;
                height: 73px; /* Height sa print mode */
            }

            /* Puwersa ang page break human sa ika-32 (8 rows) */
            .barcode-grid > .barcode-box:nth-child(32n) {
                page-break-after: always;
            }
        }
    </style>
</head>
<body onload="window.print()">

    {{-- Print Header --}}
    <div class="print-header">
        <h1>Misamis Oriental Provincial Library</h1>
        @php
            $filterLabel = 'All Copies';
            if (request()->filled('category_ids')) {
                $catNames = \App\Models\Category::whereIn('id', request()->category_ids)->pluck('name')->implode(', ');
                $filterLabel = 'Category: ' . $catNames;
            } elseif (request()->filled('period') && request()->filled('date')) {
                $date = \Carbon\Carbon::parse(request()->date)->format('M d, Y');
                $filterLabel = ucfirst(request()->period) . ': ' . $date;
            } elseif (request()->filled('scope') && request()->scope === 'all') {
                $filterLabel = 'All Available Copies';
            }
        @endphp
        
        <div class="filter-info">
            {{ $filterLabel }} — {{ $copies->count() }} barcode(s)
        </div>
    </div>

    {{-- Barcode Grid --}}
    @if($copies->count() > 0)
        <div class="barcode-grid">
            @foreach($copies as $copy)
                @if($copy->barcode_image)
                    <div class="barcode-box">
                        <div>
                            <div class="lib-name">Misamis Oriental</div>
                            <img src="{{ asset('storage/' . $copy->barcode_image) }}" alt="Barcode">
                        </div>
                        <div>
                            <div class="barcode-number">{{ $copy->barcode }}</div>
                            <div class="book-details">
                                <span>{{ $copy->book->category->name ?? 'Uncategorized' }}</span><br>
                                {{ $copy->book->title ?? 'No Title' }}
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>
    @else
        <div class="no-data">
            <strong>No barcodes found</strong>
            <p style="margin-top:6px;font-size:12px;">Walay mga barcode nga ni-match sa imong gipili.</p>
        </div>
    @endif

</body>
</html>