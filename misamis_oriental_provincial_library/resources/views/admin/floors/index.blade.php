@extends('layouts.admin')
@section('content')
<div class="px-6 py-6">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h2 class="text-2xl font-bold text-slate-800">Floor Layouts</h2>
            <p class="text-sm text-slate-500 mt-0.5">Click any floor to open the editor.</p>
        </div>
        <a href="{{ route('admin.floors.create') }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow-sm transition-colors text-sm flex items-center gap-1">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add Floor
        </a>
    </div>

    @if($floors->isEmpty())
        <div class="bg-white rounded-2xl shadow-sm py-20 text-center text-slate-400">
            <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21H5a2 2 0 01-2-2V7a2 2 0 012-2h11l5 5v11a2 2 0 01-2 2z"/></svg>
            <p class="font-medium">No floor layouts yet.</p>
            <a href="{{ route('admin.floors.create') }}" class="mt-3 inline-block text-indigo-600 font-semibold text-sm hover:underline">Create your first floor →</a>
        </div>
    @else
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6">
            @foreach($floors as $floor)
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden hover:shadow-md hover:border-indigo-300 transition-all group">

                {{-- Canvas Preview --}}
                <div class="relative w-full bg-slate-100 overflow-hidden" style="height: 220px;">

                    {{-- Background image fallback --}}
                    @if(!$floor->background_image)
                    <div class="absolute inset-0 flex items-center justify-center">
                        <svg class="w-12 h-12 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M4 5a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1h-5a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1v-5zM14 15a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1h-5a1 1 0 01-1-1v-5z"/></svg>
                    </div>
                    @endif

                    {{-- Konva mini-map --}}
                    <div id="canvas-{{ $floor->id }}" class="absolute inset-0"></div>

                    {{-- Overlay on hover --}}
                    <div class="absolute inset-0 bg-indigo-600/0 group-hover:bg-indigo-600/10 transition-colors"></div>

                    {{-- Shelf count badge --}}
                    <div class="absolute top-2 right-2 bg-black/50 text-white text-[10px] font-bold px-2 py-0.5 rounded-full">
                        {{ $floor->shelves->count() }} {{ Str::plural('shelf', $floor->shelves->count()) }}
                    </div>
                </div>

                {{-- Footer --}}
                <div class="px-4 py-3 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-slate-800 text-sm">{{ $floor->name }}</p>
                        <p class="text-xs text-slate-400">{{ $floor->shelves->sum(fn($s) => $s->sections->count()) }} {{ Str::plural('section', $floor->shelves->sum(fn($s) => $s->sections->count())) }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.floors.edit', $floor) }}"
                           class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-700 transition-colors"
                           title="Edit floor settings">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.586-6.586a2 2 0 112.828 2.828L11.828 15.828a2 2 0 01-1.414.586H9v-2a2 2 0 01.586-1.414z"/></svg>
                        </a>
                        <a href="{{ route('admin.floors.editor', $floor) }}"
                           class="w-8 h-8 flex items-center justify-center rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white transition-colors"
                           title="Open floor editor">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM14 5a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1h-5a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1v-5zM14 15a1 1 0 011-1h5a1 1 0 011 1v5a1 1 0 01-1 1h-5a1 1 0 01-1-1v-5z"/></svg>
                        </a>
                        <form action="{{ route('admin.floors.destroy', $floor) }}" method="POST"
                              onsubmit="event.preventDefault(); Swal.fire({title: 'Delete Floor?', text: 'Delete {{ addslashes($floor->name) }} and all its shelves?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Delete'}).then((result) => { if (result.isConfirmed) this.submit(); });">
                            @csrf @method('DELETE')
                            <button type="submit"
                                    class="w-8 h-8 flex items-center justify-center rounded-lg bg-red-50 hover:bg-red-100 text-red-400 hover:text-red-600 transition-colors"
                                    title="Delete floor">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    @endif
</div>

{{-- Konva mini-map rendering --}}
<script>
@php
$floorsJson = $floors->map(function($f) {
    return [
        'id'               => $f->id,
        'background_image' => $f->background_image ? asset('storage/' . $f->background_image) : null,
        'shelves'          => $f->shelves->map(function($s) {
            return [
                'id'         => $s->id,
                'code'       => $s->code,
                'x_position' => $s->x_position,
                'y_position' => $s->y_position,
                'width'      => $s->width  ?? 140,
                'height'     => $s->height ?? 70,
                'rotation'   => $s->rotation ?? 0,
                'sections'   => $s->sections->sortBy('sort_order')->values()->map(function($sec) {
                    return [
                        'color'      => $sec->color ?? '#3b82f6',
                        'sort_order' => $sec->sort_order,
                    ];
                }),
            ];
        }),
        'objects'          => $f->objects->map(function($o) {
            return [
                'id'         => $o->id,
                'type'       => $o->type,
                'label'      => $o->label,
                'x_position' => $o->x_position,
                'y_position' => $o->y_position,
                'width'      => $o->width  ?? 60,
                'height'     => $o->height ?? 40,
                'rotation'   => $o->rotation ?? 0,
                'color'      => $o->color,
            ];
        }),
    ];
});
@endphp
const floorsData = {!! json_encode($floorsJson) !!};

// Scale factor: editor is 1000×650, preview canvas is ~whatever the div is
const EDITOR_W = 1000;
const EDITOR_H = 650;

document.addEventListener('DOMContentLoaded', () => {
    floorsData.forEach(floor => {
        const container = document.getElementById('canvas-' + floor.id);
        if (!container) return;

        const containerW = container.offsetWidth;
        const containerH = container.offsetHeight;
        const scaleX = containerW / EDITOR_W;
        const scaleY = containerH / EDITOR_H;
        const scale  = Math.min(scaleX, scaleY);

        const stage = new Konva.Stage({
            container: 'canvas-' + floor.id,
            width: containerW,
            height: containerH,
        });

        const layer = new Konva.Layer({ scaleX: scale, scaleY: scale });
        stage.add(layer);

        // Background image
        if (floor.background_image) {
            const img = new Image();
            img.onload = () => {
                layer.add(new Konva.Image({
                    x: 0, y: 0,
                    image: img,
                    width: EDITOR_W,
                    height: EDITOR_H,
                    opacity: 0.35,
                }));
                layer.draw();
            };
            img.src = floor.background_image;
        }

        // Shelves
        floor.shelves.forEach(shelf => {
            const W = shelf.width;
            const H = shelf.height;
            const group = new Konva.Group({
                x: shelf.x_position,
                y: shelf.y_position,
                rotation: shelf.rotation,
            });

            group.add(new Konva.Rect({
                width: W, height: H,
                fill: '#1e3a5f',
                stroke: '#0f2040',
                strokeWidth: 2,
                cornerRadius: 4,
                shadowColor: 'black', shadowBlur: 4,
                shadowOffset: { x: 1, y: 1 },
                shadowOpacity: 0.2,
            }));

            // Section strips
            if (shelf.sections.length > 0) {
                const stripH = (H - 18) / shelf.sections.length;
                shelf.sections.forEach((sec, i) => {
                    group.add(new Konva.Rect({
                        x: 2, y: 18 + i * stripH,
                        width: W - 4, height: stripH - 1,
                        fill: sec.color,
                        cornerRadius: 2,
                        opacity: 0.85,
                    }));
                });
            }

            // Label
            group.add(new Konva.Text({
                text: shelf.code,
                fontSize: 9,
                fontStyle: 'bold',
                fill: '#fff',
                width: W,
                padding: 4,
                align: 'center',
            }));

            layer.add(group);
        });

        // Objects
        if(floor.objects) {
            floor.objects.forEach(obj => {
                const group = new Konva.Group({
                    x: obj.x_position,
                    y: obj.y_position,
                    rotation: obj.rotation || 0,
                });
                
                const clr = obj.color || '#94a3b8';
                if (obj.type === 'chair') {
                    group.add(new Konva.Circle({ radius: obj.width / 2, fill: clr, stroke: '#fff', strokeWidth: 2 }));
                } else {
                    group.add(new Konva.Rect({ width: obj.width, height: obj.height, fill: clr, cornerRadius: 4, stroke: '#fff', strokeWidth: 1.5 }));
                }

                if (obj.label && obj.type !== 'chair') {
                    group.add(new Konva.Text({
                        text: obj.label,
                        fontSize: 10, fontStyle: 'bold', fill: '#fff',
                        width: obj.width, align: 'center', verticalAlign: 'middle', height: obj.height
                    }));
                }
                
                layer.add(group);
            });
        }

        layer.draw();

        // Make whole card clickable to open editor
        stage.on('click tap', () => {
            window.location.href = `/admin/floors/${floor.id}/editor`;
        });
        stage.container().style.cursor = 'pointer';
    });
});
</script>
@endsection