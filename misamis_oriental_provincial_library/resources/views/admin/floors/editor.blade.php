@extends('layouts.admin')

@section('content')
<div class="p-4 lg:p-6" x-data="floorEditor({{ json_encode($floor) }}, '{{ $floor->background_image ? asset('storage/' . $floor->background_image) : '' }}', {{ json_encode($categories) }}, {{ json_encode($floor->objects) }})" x-init="init()">

    {{-- ── Top Bar ── --}}
    <div class="mb-5 flex flex-wrap justify-between items-center gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Floor Editor: {{ $floor->name }}</h1>
            <p class="text-xs text-slate-500 mt-0.5">Drag shelves to reposition · Click a shelf to manage sections · Drag books into sections.</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <button @click="openAddShelfModal()"
                class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2 rounded-lg shadow-sm flex items-center gap-1">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add Shelf
            </button>
            <button @click="saveAllPositions()" :disabled="isSaving"
                class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2 rounded-lg shadow-sm">
                <span x-show="!isSaving">💾 Save Positions</span>
                <span x-show="isSaving">Saving…</span>
            </button>
        </div>
    </div>

    {{-- ── Workspace ── --}}
    <div class="flex flex-col xl:flex-row gap-4">

        {{-- Canvas --}}
        <div class="flex-1 bg-white border border-slate-200 rounded-xl p-3 shadow-sm overflow-auto">
            <div id="konva-container"
                class="border rounded-lg bg-slate-100"
                style="width: 1000px; height: 650px; min-width: 400px; overflow:hidden;"></div>
            <p class="text-[10px] text-slate-400 mt-1">Drag shelves to reposition · Click to select and inspect</p>
        </div>

        {{-- ── Right Panels ── --}}
        <div class="w-full xl:w-[360px] flex flex-col gap-4">

            {{-- Floor Objects Palette --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b bg-slate-50 flex justify-between items-center">
                    <h3 class="text-sm font-bold text-slate-700">Floor Objects</h3>
                </div>
                <div class="p-3">
                    <p class="text-xs text-slate-500 mb-2">Click below to drop an object onto the canvas. You can drag and resize them.</p>
                    <div class="grid grid-cols-2 gap-2">
                        <button @click="addObject('table', '#a78bfa')" class="flex items-center gap-2 border border-slate-200 hover:border-indigo-400 hover:bg-slate-50 rounded-lg p-2 text-xs font-semibold text-slate-700 transition" :disabled="isSaving">
                            <span class="w-4 h-4 rounded-sm bg-violet-400 inline-block"></span> Table
                        </button>
                        <button @click="addObject('chair', '#94a3b8')" class="flex items-center gap-2 border border-slate-200 hover:border-slate-400 hover:bg-slate-50 rounded-lg p-2 text-xs font-semibold text-slate-700 transition" :disabled="isSaving">
                            <span class="w-4 h-4 rounded-full bg-slate-400 inline-block"></span> Chair
                        </button>
                        <button @click="addObject('entrance', '#10b981')" class="flex items-center gap-2 border border-slate-200 hover:border-emerald-400 hover:bg-slate-50 rounded-lg p-2 text-xs font-semibold text-slate-700 transition" :disabled="isSaving">
                            <span class="w-4 h-4 rounded-[4px] bg-emerald-500 inline-block"></span> Entrance
                        </button>
                        <button @click="addObject('counter', '#f59e0b')" class="flex items-center gap-2 border border-slate-200 hover:border-amber-400 hover:bg-slate-50 rounded-lg p-2 text-xs font-semibold text-slate-700 transition" :disabled="isSaving">
                            <span class="w-4 h-4 rounded-[4px] bg-amber-500 inline-block"></span> Counter
                        </button>
                    </div>
                </div>
                {{-- Object Inspector (shows when an object is selected) --}}
                <template x-if="selectedObject">
                    <div class="border-t border-slate-200 bg-amber-50 p-4">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <p class="text-[10px] uppercase font-bold text-amber-700 mb-0.5">Selected Object</p>
                                <p class="text-sm font-bold text-slate-800 capitalize" x-text="selectedObject.type + ' (' + (selectedObject.label || '-') + ')'"></p>
                            </div>
                            <button @click="clearSelection()" class="text-xs text-slate-400 hover:text-slate-600">✕ Close</button>
                        </div>
                        <div class="flex gap-2 mt-2">
                            <button @click="rotateSelectedObject(90)" class="text-[11px] bg-white border border-slate-300 px-2 py-1 rounded hover:bg-slate-50 font-medium text-slate-600">↷ Rotate +90°</button>
                            <button @click="deleteSelectedObject()" class="text-[11px] bg-red-50 border border-red-200 px-2 py-1 rounded hover:bg-red-100 font-medium text-red-600">🗑 Delete</button>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Shelf Inspector --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b bg-slate-50 flex justify-between items-center">
                    <h3 class="text-sm font-bold text-slate-700">
                        <span x-show="!selectedShelf">Shelf Inspector</span>
                        <span x-show="selectedShelf" x-text="'Shelf: ' + (selectedShelf?.code ?? '')"></span>
                    </h3>
                    <button x-show="selectedShelf" @click="selectedShelf = null" class="text-xs text-slate-400 hover:text-slate-600">✕ Close</button>
                </div>

                {{-- Empty state --}}
                <template x-if="!selectedShelf">
                    <div class="py-10 text-center text-slate-400 text-sm px-4">
                        <svg class="mx-auto mb-2 w-8 h-8 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                        Click any shelf on the canvas to inspect it.
                    </div>
                </template>

                {{-- Selected shelf --}}
                <template x-if="selectedShelf">
                    <div class="p-4">
                        {{-- Shelf info & quick edit --}}
                        <div class="mb-3 flex gap-3 items-start">
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-slate-400 uppercase font-bold mb-1">Code / Name</p>
                                <p class="text-base font-extrabold text-blue-600 truncate" x-text="selectedShelf.code"></p>
                                <p class="text-xs text-slate-500 truncate" x-text="selectedShelf.name || '—'"></p>
                                <div class="mt-2 inline-flex items-center gap-1.5 px-2 py-1 bg-indigo-50 text-indigo-700 text-xs font-bold rounded border border-indigo-100">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                                    <span x-text="(selectedShelf.sections || []).reduce((acc, sec) => acc + (sec.rows || []).reduce((rAcc, row) => rAcc + (row.books ? row.books.length : 0), 0), 0) + ' Assigned Books'"></span>
                                </div>
                            </div>
                            <div class="flex gap-1 shrink-0">
                                <button @click="openEditShelfModal(selectedShelf)"
                                    class="text-xs bg-slate-100 hover:bg-slate-200 px-2 py-1 rounded font-medium text-slate-600">Edit</button>
                                <button @click="confirmDeleteShelf(selectedShelf)"
                                    class="text-xs bg-red-50 hover:bg-red-100 px-2 py-1 rounded font-medium text-red-600">Delete</button>
                            </div>
                        </div>

                        {{-- Sections --}}
                        <div class="flex justify-between items-center mb-2">
                            <p class="text-xs font-bold text-slate-600 uppercase">Sections</p>
                            <button @click="openSectionEditor(selectedShelf)"
                                class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold">+ Edit Sections</button>
                        </div>

                        <div class="space-y-2 max-h-[340px] overflow-y-auto pr-1">
                            <template x-if="!selectedShelf.sections || selectedShelf.sections.length === 0">
                                <div class="text-xs text-slate-400 py-3 text-center border border-dashed rounded-lg">
                                    No sections yet. Click "Edit Sections" to add some.
                                </div>
                            </template>
                            <template x-for="section in (selectedShelf.sections || [])" :key="section.id">
                                <div class="border rounded-lg overflow-hidden mb-2">
                                    {{-- Section header --}}
                                    <div class="flex items-center justify-between px-3 py-2 text-white text-xs font-bold"
                                        :style="'background-color:' + (section.color || '#3b82f6')">
                                        <span x-text="section.section_code + ' (' + (section.rows || []).reduce((acc, row) => acc + (row.books ? row.books.length : 0), 0) + ' books)'"></span>
                                        <button @click="openRowEditor(selectedShelf, section)" class="bg-white bg-opacity-20 hover:bg-opacity-30 rounded px-2 py-0.5 text-[10px]">
                                            + Edit Rows
                                        </button>
                                    </div>
                                    {{-- Rows in section --}}
                                    <div class="bg-slate-50">
                                        <template x-if="!section.rows || section.rows.length === 0">
                                            <div class="text-[10px] text-slate-400 py-2 text-center">
                                                No rows added. Click edit to add.
                                            </div>
                                        </template>
                                        <template x-for="row in (section.rows || [])" :key="row.id">
                                            <div class="border-t border-slate-200">
                                                <div class="px-3 py-2 bg-slate-100 flex justify-between items-center text-[11px] font-bold text-slate-700"
                                                    @dragover.prevent
                                                    @drop.prevent="dropBookOnRow($event, row)">
                                                    <span x-text="row.row_code + (row.label ? ' - ' + row.label : '')"></span>
                                                    <span class="bg-slate-200 text-slate-600 rounded px-1.5 py-0.5 text-[9px]"
                                                        x-text="(row.books ? row.books.length : 0) + ' books'"></span>
                                                </div>
                                                <div class="px-3 pb-2 pt-1 space-y-1"
                                                    @dragover.prevent
                                                    @drop.prevent="dropBookOnRow($event, row)">
                                                    <template x-if="!row.books || row.books.length === 0">
                                                        <div class="text-[10px] text-slate-400 py-1 text-center border border-dashed rounded">
                                                            Drop books here
                                                        </div>
                                                    </template>
                                                    <template x-for="book in (row.books || [])" :key="book.id">
                                                        <div class="flex justify-between items-center text-[11px] bg-white border border-slate-200 rounded px-2 py-1 shadow-sm">
                                                            <span class="truncate max-w-[150px] text-slate-700 font-medium" x-text="book.title"></span>
                                                            <div class="flex items-center gap-1 shrink-0">
                                                                <span class="font-mono text-[9px] text-slate-400" x-text="book.call_number"></span>
                                                                <button @click="removeBookFromRow(book, row)"
                                                                    class="text-red-400 hover:text-red-600 ml-1 font-bold leading-none">×</button>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Unassigned Books Panel --}}
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-3 border-b bg-slate-50">
                    <h3 class="text-sm font-bold text-slate-700 mb-2">Unassigned Books</h3>

                    {{-- ✅ TOTAL COUNT --}}
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-bold text-indigo-600" x-text="'Total: ' + unassignedTotal + ' book(s)'"></span>
                    </div>

                    {{-- ✅ DATE FILTER --}}
                    <div class="flex gap-2 mb-2">
                        <select x-model="dateFilter" @change="fetchUnassigned()"
                            class="flex-1 text-xs border border-slate-200 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                            <option value="">All Time</option>
                            <option value="daily">Daily</option>
                            <option value="weekly">Weekly</option>
                            <option value="monthly">Monthly</option>
                            <option value="yearly">Yearly</option>
                        </select>
                        <input type="date" x-model="dateValue" @change="fetchUnassigned()"
                            class="flex-1 text-xs border border-slate-200 rounded-lg px-2 py-1.5 focus:outline-none focus:ring-2 focus:ring-indigo-300"
                            x-show="dateFilter !== ''">
                    </div>

                    <div class="relative">
                        <input type="text" x-model.debounce.400="bookSearch" @input="fetchUnassigned()"
                            placeholder="Search by title, author, call no…"
                            class="w-full text-xs border border-slate-200 rounded-lg pl-8 pr-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        <svg class="absolute left-2.5 top-2.5 w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                </div>

                <div class="max-h-[280px] overflow-y-auto p-3 space-y-1.5">
                    <template x-if="loadingBooks">
                        <div class="text-xs text-slate-400 text-center py-4">Loading…</div>
                    </template>
                    <template x-if="!loadingBooks && unassignedBooks.length === 0">
                        <div class="text-xs text-slate-400 text-center py-4">No unassigned books found.</div>
                    </template>
                    
                    {{-- ✅ SEE MORE / SEE LESS LOGIC --}}
                    <template x-for="(book, index) in unassignedBooks" :key="book.id">
                        <div x-show="index < visibleCount" 
                            @click="toggleBookSelection(book)"
                            :class="{'bg-indigo-100 border-indigo-500 ring-2 ring-indigo-300': selectedBooks.includes(book.id), 'bg-slate-50 border-slate-200 hover:bg-indigo-50 hover:border-indigo-300': !selectedBooks.includes(book.id)}"
                            class="flex items-center gap-2 border rounded-lg px-2 py-1.5 cursor-grab transition-colors"
                            draggable="true"
                            @dragstart="startBookDrag($event, book)">

                            <!-- Checkbox for explicit multi-selection -->
                            <input type="checkbox" :value="book.id" x-model.number="selectedBooks" @click.stop class="rounded text-indigo-600 focus:ring-indigo-300 w-4 h-4 mr-1 shrink-0 cursor-pointer">

                            <div class="w-6 h-8 bg-slate-200 rounded shrink-0 overflow-hidden">
                                <img x-show="book.cover_url" :src="book.cover_url" class="w-full h-full object-cover">
                                <svg x-show="!book.cover_url" class="w-full h-full p-1 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.5a1 1 0 00-1-1H5a1 1 0 00-1 1v11a1 1 0 001 1h6a1 1 0 001-1v-11z"/></svg>
                            </div>
                            <div class="min-w-0 flex-1 relative">
                                <p class="text-[11px] font-semibold text-slate-700 truncate pr-6" x-text="book.title"></p>
                                <p class="text-[10px] text-slate-400 truncate pr-6" x-text="book.author + ' · ' + (book.call_number || '')"></p>
                            </div>
                            <svg class="w-3.5 h-3.5 text-slate-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"/></svg>
                        </div>
                    </template>
                </div>

                {{-- ✅ SEE MORE / SEE LESS BUTTONS --}}
                <div x-show="unassignedBooks.length > 10" class="border-t border-slate-200 p-3 text-center">
                    <button 
                        x-show="visibleCount < unassignedBooks.length"
                        @click="visibleCount += 10"
                        class="w-full bg-indigo-50 hover:bg-indigo-100 text-indigo-600 text-xs font-bold py-2 rounded-lg transition"
                    >
                        See More
                    </button>
                    <button 
                        x-show="visibleCount >= unassignedBooks.length"
                        @click="visibleCount = 10"
                        class="w-full bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold py-2 rounded-lg transition"
                    >
                        See Less
                    </button>
                </div>
            </div>

        </div>{{-- end right panels --}}
    </div>

    {{-- ════════════════════════════════════════════════════════════
         MODALS
    ════════════════════════════════════════════════════════════ --}}

{{-- Add / Edit Shelf Modal --}}
    <template x-if="shelfModal.open">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="shelfModal.open = false">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-sm mx-4 p-6">
                <h3 class="text-lg font-bold text-slate-800 mb-4" x-text="shelfModal.editing ? 'Edit Shelf' : 'Add New Shelf'"></h3>
                <div class="space-y-3">
                    <div>
                        <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Code <span class="text-red-500">*</span></label>
                        <input x-model="shelfModal.code" type="text" placeholder="e.g. SHELF-A"
                            class="w-full text-sm border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300 uppercase">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Name / Description</label>
                        <input x-model="shelfModal.name" type="text" placeholder="e.g. Science Fiction"
                            class="w-full text-sm border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Categories</label>
                            <div class="w-full text-sm border border-slate-300 rounded-lg p-2 h-32 overflow-y-auto space-y-1 bg-white">
                                <template x-for="cat in categories" :key="cat.id">
                                    <label class="flex items-center gap-2 cursor-pointer hover:bg-slate-50 p-1 rounded">
                                        <input type="checkbox" :value="cat.id" x-model="shelfModal.category_ids" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-300">
                                        <span x-text="cat.name" class="text-slate-700 text-xs"></span>
                                    </label>
                                </template>
                            </div>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Max Capacity</label>
                            <input x-model.number="shelfModal.max_capacity" type="number" min="1" placeholder="50"
                                class="w-full text-sm border border-slate-300 rounded-lg px-2 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Width (px)</label>
                            <input x-model.number="shelfModal.width" type="number" min="40" max="600" placeholder="140"
                                class="w-full text-sm border border-slate-300 rounded-lg px-2 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Height (px)</label>
                            <input x-model.number="shelfModal.height" type="number" min="20" max="400" placeholder="70"
                                class="w-full text-sm border border-slate-300 rounded-lg px-2 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-600 uppercase block mb-1">Rotation (°)</label>
                            <input x-model.number="shelfModal.rotation" type="number" min="0" max="360" step="15" placeholder="0"
                                class="w-full text-sm border border-slate-300 rounded-lg px-2 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-300">
                        </div>
                    </div>
                </div>
                <div class="flex gap-3 mt-5">
                    <button @click="shelfModal.open = false"
                        class="flex-1 border border-slate-300 text-sm font-medium text-slate-600 py-2 rounded-lg hover:bg-slate-50">Cancel</button>
                    <button @click="saveShelf()" :disabled="shelfModal.saving"
                        class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold py-2 rounded-lg">
                        <span x-show="!shelfModal.saving" x-text="shelfModal.editing ? 'Save Changes' : 'Add Shelf'"></span>
                        <span x-show="shelfModal.saving">Saving…</span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    {{-- Section Editor Modal --}}
    <template x-if="sectionModal.open">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="sectionModal.open = false">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg mx-4 p-6 max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-slate-800" x-text="'Sections: ' + sectionModal.shelf?.code"></h3>
                    <button @click="sectionModal.open = false" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <div class="space-y-2 mb-4" id="section-list">
                    <template x-for="(sec, index) in sectionModal.sections" :key="index">
                        <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                            <div class="cursor-move text-slate-300 select-none text-lg leading-none" title="Drag to reorder">⠿</div>
                            <input x-model="sec.section_code" type="text" placeholder="Code (e.g. A-1)"
                                class="w-24 text-xs font-bold border border-slate-300 rounded px-2 py-1.5 uppercase focus:outline-none focus:ring-1 focus:ring-indigo-300">
                            <input x-model="sec.label" type="text" placeholder="Label (e.g. Top Shelf)"
                                class="flex-1 text-xs border border-slate-300 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-indigo-300">
                            <input x-model.number="sec.max_capacity" type="number" min="1" placeholder="Cap" title="Max Capacity"
                                class="w-14 text-xs border border-slate-300 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-indigo-300">
                            <div class="flex items-center gap-1">
                                <label class="text-[10px] text-slate-500">Color</label>
                                <input type="color" x-model="sec.color" class="w-7 h-7 rounded border border-slate-300 cursor-pointer p-0.5">
                            </div>
                            <button @click="sectionModal.sections.splice(index, 1)"
                                class="text-red-400 hover:text-red-600 font-bold text-base leading-none px-1">×</button>
                        </div>
                    </template>
                </div>

                <button @click="addSectionRow()"
                    class="w-full border border-dashed border-indigo-300 text-xs text-indigo-600 hover:bg-indigo-50 py-2 rounded-lg font-medium mb-4">
                    + Add Section
                </button>

                <div class="flex gap-3">
                    <button @click="sectionModal.open = false"
                        class="flex-1 border border-slate-300 text-sm font-medium text-slate-600 py-2 rounded-lg hover:bg-slate-50">Cancel</button>
                    <button @click="saveSections()" :disabled="sectionModal.saving"
                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold py-2 rounded-lg">
                        <span x-show="!sectionModal.saving">Save Sections</span>
                        <span x-show="sectionModal.saving">Saving…</span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    {{-- Row Editor Modal --}}
    <template x-if="rowModal.open">
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40" @click.self="rowModal.open = false">
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg mx-4 p-6 max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-slate-800" x-text="'Rows: ' + rowModal.section?.section_code"></h3>
                    <button @click="rowModal.open = false" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <div class="space-y-2 mb-4" id="row-list">
                    <template x-for="(row, index) in rowModal.rows" :key="index">
                        <div class="flex items-center gap-2 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2">
                            <div class="cursor-move text-slate-300 select-none text-lg leading-none" title="Drag to reorder">⠿</div>
                            <input x-model="row.row_code" type="text" placeholder="Code (e.g. R-1)"
                                class="w-24 text-xs font-bold border border-slate-300 rounded px-2 py-1.5 uppercase focus:outline-none focus:ring-1 focus:ring-indigo-300">
                            <input x-model="row.label" type="text" placeholder="Label (e.g. Top Shelf)"
                                class="flex-1 text-xs border border-slate-300 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-indigo-300">
                            <input x-model.number="row.max_capacity" type="number" min="1" placeholder="Cap" title="Max Capacity"
                                class="w-14 text-xs border border-slate-300 rounded px-2 py-1.5 focus:outline-none focus:ring-1 focus:ring-indigo-300">
                            <button @click="rowModal.rows.splice(index, 1)"
                                class="text-red-400 hover:text-red-600 font-bold text-base leading-none px-1">×</button>
                        </div>
                    </template>
                </div>

                <button @click="addRow()"
                    class="w-full border border-dashed border-indigo-300 text-xs text-indigo-600 hover:bg-indigo-50 py-2 rounded-lg font-medium mb-4">
                    + Add Row
                </button>

                <div class="flex gap-3">
                    <button @click="rowModal.open = false"
                        class="flex-1 border border-slate-300 text-sm font-medium text-slate-600 py-2 rounded-lg hover:bg-slate-50">Cancel</button>
                    <button @click="saveRows()" :disabled="rowModal.saving"
                        class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold py-2 rounded-lg">
                        <span x-show="!rowModal.saving">Save Rows</span>
                        <span x-show="rowModal.saving">Saving…</span>
                    </button>
                </div>
            </div>
        </div>
    </template>

    {{-- Toast --}}
    <div x-show="toast.show" x-transition
        :class="toast.type === 'error' ? 'bg-red-600' : 'bg-emerald-600'"
        class="fixed bottom-5 right-5 z-50 text-white text-sm font-medium px-5 py-3 rounded-xl shadow-lg"
        x-text="toast.message"></div>

</div>

{{-- ── Scripts ── --}}
<script>
function floorEditor(initialFloor, bgUrl, categories, initialObjects) {
    return {
        floor: initialFloor,
        floorBgUrl: bgUrl,
        categories: categories || [],
        objects: initialObjects || [],
        selectedShelf: null,
        selectedGroup: null, // Tracked for Transformer attachment (shelf or object)
        selectedObject: null,
        isSaving: false,
        stage: null,
        layer: null,
        transformer: null, // Konva Transformer instance
        draggedBook: null,
        selectedBooks: [],

        // unassigned books
        bookSearch: '',
        unassignedBooks: [],
        unassignedTotal: 0,  // ✅ BAG-ONG STATE
        loadingBooks: false,
        dateFilter: '',      // ✅ BAG-ONG STATE
        dateValue: '',       // ✅ BAG-ONG STATE
        visibleCount: 10,   // ✅ BAG-ONG STATE

        // modals
        shelfModal: { open: false, editing: false, shelf: null, code: '', name: '', width: 140, height: 70, rotation: 0, category_ids: [], max_capacity: 50, saving: false },
        sectionModal: { open: false, shelf: null, sections: [], saving: false },
        rowModal: { open: false, shelf: null, section: null, rows: [], saving: false },

        // toast
        toast: { show: false, message: '', type: 'success' },

        // ── init ──────────────────────────────────────────────────────────────
        init() {
            this.$nextTick(() => {
                this.initCanvas();
                this.fetchUnassigned();
            });
        },

        initCanvas() {
            this.stage = new Konva.Stage({ container: 'konva-container', width: 1000, height: 650 });
            this.layer = new Konva.Layer();
            this.stage.add(this.layer);

            // Transformer setup for interactive rotation & scaling
            this.transformer = new Konva.Transformer({
                rotateEnabled: true,
                rotateAnchorOffset: 15,
                enabledAnchors: [], // Keeps visual clean (rotation handle only)
                borderStroke: '#facc15',
                borderStrokeWidth: 2,
                anchorFill: '#facc15',
                anchorSize: 10,
            });
            this.layer.add(this.transformer);

            // Deselect shelf when clicking on empty canvas
            this.stage.on('click tap', (e) => {
                if (e.target === this.stage || (e.target.nodeType === 'Shape' && e.target.attrs.image)) {
                    this.clearSelection();
                }
            });

            const drawEverything = () => {
                this.renderAllShelves();
                this.renderAllObjects();
            };

            if (this.floorBgUrl && this.floorBgUrl !== '') {
                const img = new Image();
                img.onload = () => {
                    const bg = new Konva.Image({ x: 0, y: 0, image: img, width: 1000, height: 650 });
                    this.layer.add(bg);
                    bg.moveToBottom();
                    drawEverything();
                };
                img.onerror = () => {
                    console.error('Failed to load background image:', this.floorBgUrl);
                    drawEverything();
                };
                img.src = this.floorBgUrl;
            } else {
                drawEverything();
            }
        },

        // ── Shared canvas helpers ────────────────────────────────────────────
        // Shelves and floor objects are both draggable/rotatable/selectable Konva
        // groups. This one helper does that wiring so renderShelf()/renderObject()
        // only need to describe what each thing looks like.
        makeDraggableGroup(idPrefix, item, onSelect) {
            const old = this.stage.findOne('#' + idPrefix + item.id);
            if (old) old.destroy();

            const group = new Konva.Group({
                x: item.x_position,
                y: item.y_position,
                rotation: item.rotation || 0,
                draggable: true,
                id: idPrefix + item.id,
            });

            group.on('mouseover', () => { document.body.style.cursor = 'grab'; });
            group.on('mouseleave', () => { document.body.style.cursor = 'default'; });
            group.on('dragstart', () => { document.body.style.cursor = 'grabbing'; });
            group.on('dragend', () => {
                document.body.style.cursor = 'default';
                item.x_position = Math.round(group.x());
                item.y_position = Math.round(group.y());
            });
            group.on('transform', () => { item.rotation = Math.round(group.rotation()); });
            group.on('click tap', () => onSelect(item, group));

            return group;
        },

        rotateGroup(item, group, degrees) {
            if (!item || !group) return;
            let newAngle = (item.rotation + degrees) % 360;
            if (newAngle < 0) newAngle += 360;
            item.rotation = newAngle;
            group.rotation(newAngle);
            this.layer.draw();
        },

        // ── Konva objects rendering ───────────────────────────────────────────
        renderAllObjects() {
            (this.objects || []).forEach(obj => this.renderObject(obj));
            this.layer.draw();
        },

        renderObject(obj) {
            const group = this.makeDraggableGroup('obj-', obj, (o, g) => this.selectObject(o, g));
            const clr = obj.color || '#94a3b8';

            const shape = obj.type === 'chair'
                ? new Konva.Circle({ radius: obj.width / 2, fill: clr, stroke: '#fff', strokeWidth: 2, shadowColor: 'black', shadowBlur: 3, shadowOpacity: 0.2 })
                : new Konva.Rect({ width: obj.width, height: obj.height, fill: clr, cornerRadius: 4, stroke: '#fff', strokeWidth: 1.5, shadowColor: 'black', shadowBlur: 4, shadowOpacity: 0.2 });
            group.add(shape);

            if (obj.label && obj.type !== 'chair') {
                group.add(new Konva.Text({
                    text: obj.label,
                    fontSize: 10, fontStyle: 'bold', fill: '#fff',
                    width: obj.width, padding: 5, align: 'center', verticalAlign: 'middle', height: obj.height,
                }));
            }

            this.layer.add(group);
        },

        selectObject(obj, group) {
            this.selectedShelf = null;
            this.selectedObject = obj;
            this.selectedGroup = group;
            this.transformer.nodes([group]);
            this.layer.draw();
        },

        // ── Konva shelves rendering ───────────────────────────────────────────
        renderAllShelves() {
            (this.floor.shelves || []).forEach(shelf => this.renderShelf(shelf));
            this.layer.draw();
        },

        renderShelf(shelf) {
            const W = shelf.width || 140;
            const H = shelf.height || 70;
            const sections = (shelf.sections || []).slice().sort((a, b) => a.sort_order - b.sort_order);

            let totalBooks = 0;
            sections.forEach(sec => {
                (sec.rows || []).forEach(row => {
                    totalBooks += (row.books ? row.books.length : 0);
                });
            });

            const group = this.makeDraggableGroup('shelf-', shelf, (s, g) => this.selectShelf(s, g));

            // Shelf background
            group.add(new Konva.Rect({
                width: W, height: H,
                fill: '#1e3a5f', stroke: '#0f2040', strokeWidth: 2,
                cornerRadius: 5,
                shadowColor: 'black', shadowBlur: 6, shadowOffset: { x: 2, y: 2 }, shadowOpacity: 0.25,
            }));

            // Sections as horizontal strips
            if (sections.length > 0) {
                const stripH = (H - 22) / sections.length; // 22px reserved for label
                sections.forEach((sec, i) => {
                    let secBooks = 0;
                    (sec.rows || []).forEach(row => { secBooks += (row.books ? row.books.length : 0); });

                    group.add(new Konva.Rect({
                        x: 2, y: 22 + i * stripH,
                        width: W - 4, height: stripH - 1,
                        fill: sec.color || '#3b82f6',
                        cornerRadius: 2,
                        opacity: 0.85,
                    }));
                    group.add(new Konva.Text({
                        x: 4, y: 22 + i * stripH + 2,
                        text: sec.section_code + ' (' + secBooks + ')',
                        fontSize: 9, fill: '#fff', fontStyle: 'bold',
                        width: W - 8, ellipsis: true,
                    }));
                });
            }

            // Shelf code label (top)
            group.add(new Konva.Text({
                text: shelf.code + '\n(' + totalBooks + (totalBooks === 1 ? ' book)' : ' books)'),
                fontSize: 11, fontStyle: 'bold', fill: '#ffffff',
                width: W, padding: 5, align: 'center',
            }));

            this.layer.add(group);
        },

        selectShelf(shelf, group) {
            this.selectedShelf = shelf;
            this.selectedGroup = group;
            this.transformer.nodes([group]);
            this.layer.draw();
            this.fetchUnassigned();
        },

        clearSelection() {
            this.selectedShelf = null;
            this.selectedObject = null;
            this.selectedGroup = null;
            this.transformer.nodes([]);
            this.layer.draw();
            this.fetchUnassigned();
        },

        // Helper method for sidebar rotation buttons (-90 deg, +90 deg, or typing numbers)
        rotateSelected(degrees) {
            this.rotateGroup(this.selectedShelf, this.selectedGroup, degrees);
        },

        reRenderShelf(shelf) {
            this.renderShelf(shelf);
            // Re-attach transformer if currently selected
            if (this.selectedShelf?.id === shelf.id) {
                const updatedGroup = this.stage.findOne('#shelf-' + shelf.id);
                if (updatedGroup) this.selectShelf(shelf, updatedGroup);
            } else {
                this.layer.draw();
            }
        },

        // ── Save Positions & Rotations ──────────────────────────────────────────
        async saveAllPositions() {
            this.isSaving = true;

            const toPositionPayload = (items) => (items || []).map(i => ({
                id: i.id, x_position: i.x_position, y_position: i.y_position, rotation: parseInt(i.rotation) || 0,
            }));
            const shelfPayload = toPositionPayload(this.floor.shelves);
            const objectPayload = toPositionPayload(this.objects);

            try {
                if (shelfPayload.length > 0) {
                    await this.authFetch(`/admin/floors/${this.floor.id}/update-shelves`, 'POST', { shelves: shelfPayload });
                }
                if (objectPayload.length > 0) {
                    await this.authFetch(`/admin/floors/${this.floor.id}/objects/positions`, 'POST', { objects: objectPayload });
                }
                this.showToast('All positions & rotations saved!');
            } catch { this.showToast('Network error saving positions.', 'error'); }
            finally { this.isSaving = false; }
        },

        // ── Object API actions ────────────────────────────────────────────────
        async addObject(type, color) {
            this.isSaving = true; // disable buttons briefly

            const presets = {
                entrance: { width: 120, height: 20, label: 'ENTRANCE' },
                chair: { width: 30, height: 30, label: '' },
                table: { width: 100, height: 60, label: '' },
                counter: { width: 180, height: 40, label: 'COUNTER' },
            };
            const { width, height, label } = presets[type] || { width: 60, height: 40, label: type.toUpperCase() };

            try {
                const res = await this.authFetch(`/admin/floors/${this.floor.id}/objects`, 'POST', { type, label, width, height, color });
                const data = await res.json();
                if (res.ok) {
                    this.objects.push(data.object);
                    this.renderObject(data.object);
                    this.layer.draw();
                    this.showToast('Object added');
                } else this.showToast('Error adding object', 'error');
            } catch { this.showToast('Network error.', 'error'); }
            finally { this.isSaving = false; }
        },

        rotateSelectedObject(degrees) {
            this.rotateGroup(this.selectedObject, this.selectedGroup, degrees);
        },

        async deleteSelectedObject() {
            if (!this.selectedObject) return;
            const isConfirmed = await Swal.fire({ title: 'Delete object?', text: 'Are you sure you want to delete this floor object?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Delete' }).then(r => r.isConfirmed);
            if (!isConfirmed) return;
            const objId = this.selectedObject.id;
            try {
                const res = await this.authFetch(`/admin/floors/${this.floor.id}/objects/${objId}`, 'DELETE');
                if (res.ok) {
                    this.objects = this.objects.filter(o => o.id !== objId);
                    this.stage.findOne('#obj-' + objId)?.destroy();
                    this.clearSelection();
                    this.showToast('Object deleted');
                }
            } catch { this.showToast('Network error.', 'error'); }
        },

        // ── Add Shelf Modal ────────────────────────────────────────────────────
        openAddShelfModal() {
            this.shelfModal = { open: true, editing: false, shelf: null, code: '', name: '', width: 140, height: 70, rotation: 0, category_ids: [], max_capacity: 50, saving: false };
        },

        openEditShelfModal(shelf) {
            this.shelfModal = {
                open: true,
                editing: true,
                shelf,
                code: shelf.code,
                name: shelf.name || '',
                width: shelf.width || 140,
                height: shelf.height || 70,
                rotation: shelf.rotation || 0,
                category_ids: shelf.category_ids || [],
                max_capacity: shelf.max_capacity || 50,
                saving: false,
            };
        },

        async saveShelf() {
            if (!this.shelfModal.code.trim()) { this.showToast('Code is required.', 'error'); return; }
            this.shelfModal.saving = true;
            const { editing, shelf } = this.shelfModal;
            const payload = {
                code: this.shelfModal.code.trim().toUpperCase(),
                name: this.shelfModal.name,
                width: this.shelfModal.width || 140,
                height: this.shelfModal.height || 70,
                rotation: parseInt(this.shelfModal.rotation) || 0,
                category_ids: this.shelfModal.category_ids || [],
                max_capacity: parseInt(this.shelfModal.max_capacity) || 50,
            };

            try {
                const res = editing
                    ? await this.authFetch(`/admin/floors/${this.floor.id}/shelves/${shelf.id}`, 'PUT', payload)
                    : await this.authFetch(`/admin/floors/${this.floor.id}/shelves`, 'POST', payload);
                const data = await res.json();

                if (!res.ok) { this.showToast(data.message || 'Error saving shelf.', 'error'); return; }

                if (editing) {
                    Object.assign(shelf, data.shelf);
                    if (this.selectedShelf?.id === shelf.id) this.selectedShelf = shelf;
                    this.reRenderShelf(shelf);
                    this.showToast('Shelf updated!');
                } else {
                    if (!this.floor.shelves) this.floor.shelves = [];
                    this.floor.shelves.push(data.shelf);
                    this.renderShelf(data.shelf);
                    this.layer.draw();
                    this.showToast('Shelf added!');
                }
                this.shelfModal.open = false;
            } catch { this.showToast('Network error.', 'error'); }
            finally { this.shelfModal.saving = false; }
        },

        async confirmDeleteShelf(shelf) {
            const isConfirmed = await Swal.fire({ title: 'Delete Shelf?', text: `Delete shelf "${shelf.code}"? This will also un-assign all books in its sections.`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#dc2626', confirmButtonText: 'Delete' }).then(r => r.isConfirmed);
            if (!isConfirmed) return;
            try {
                const res = await this.authFetch(`/admin/floors/${this.floor.id}/shelves/${shelf.id}`, 'DELETE');
                if (res.ok) {
                    this.floor.shelves = this.floor.shelves.filter(s => s.id !== shelf.id);
                    this.stage.findOne('#shelf-' + shelf.id)?.destroy();
                    this.clearSelection();
                    this.fetchUnassigned();
                    this.showToast('Shelf deleted.');
                } else {
                    this.showToast('Error deleting shelf.', 'error');
                }
            } catch { this.showToast('Network error.', 'error'); }
        },

        // ── Section Editor Modal ────────────────────────────────────────────────
        // Sections and rows both edit an ordered list and save it back with one
        // POST. These two shared helpers do the "sortable list" wiring and the
        // "save then merge response" step, so the open/save methods below stay
        // short and only describe what's different between sections and rows.
        initSortableList(elId, getList) {
            this.$nextTick(() => {
                const el = document.getElementById(elId);
                if (el && window.Sortable) {
                    Sortable.create(el, {
                        animation: 150,
                        handle: '.cursor-move',
                        onEnd: (evt) => {
                            const list = getList();
                            const moved = list.splice(evt.oldIndex, 1)[0];
                            list.splice(evt.newIndex, 0, moved);
                            list.forEach((item, i) => item.sort_order = i);
                        },
                    });
                }
            });
        },

        async saveListModal(modal, url, payload, onSuccess) {
            modal.saving = true;
            try {
                const res = await this.authFetch(url, 'POST', payload);
                const data = await res.json();
                if (res.ok) {
                    onSuccess(data);
                    modal.open = false;
                } else {
                    this.showToast(data.message || 'Error saving.', 'error');
                }
            } catch { this.showToast('Network error.', 'error'); }
            finally { modal.saving = false; }
        },

        openSectionEditor(shelf) {
            this.sectionModal = {
                open: true,
                shelf,
                sections: (shelf.sections || []).map(s => ({ ...s })),
                saving: false,
            };
            this.initSortableList('section-list', () => this.sectionModal.sections);
        },

        addSectionRow() {
            this.sectionModal.sections.push({
                id: null,
                section_code: '',
                label: '',
                color: '#3b82f6',
                sort_order: this.sectionModal.sections.length,
                max_capacity: 20,
            });
        },

        saveSections() {
            const shelf = this.sectionModal.shelf;
            this.saveListModal(
                this.sectionModal,
                `/admin/floors/${this.floor.id}/shelves/${shelf.id}/sections`,
                { sections: this.sectionModal.sections },
                (data) => {
                    Object.assign(shelf, data.shelf);
                    if (this.selectedShelf?.id === shelf.id) this.selectedShelf = shelf;
                    this.reRenderShelf(shelf);
                    this.showToast('Sections saved!');
                }
            );
        },

        // ── Row Editor Modal ────────────────────────────────────────────────
        openRowEditor(shelf, section) {
            this.rowModal = {
                open: true,
                shelf,
                section,
                rows: (section.rows || []).map(r => ({ ...r })),
                saving: false,
            };
            this.initSortableList('row-list', () => this.rowModal.rows);
        },

        addRow() {
            this.rowModal.rows.push({
                id: null,
                row_code: '',
                label: '',
                sort_order: this.rowModal.rows.length,
                max_capacity: 20,
            });
        },

        saveRows() {
            const { shelf, section } = this.rowModal;
            this.saveListModal(
                this.rowModal,
                `/admin/floors/${this.floor.id}/shelves/${shelf.id}/sections/${section.id}/rows`,
                { rows: this.rowModal.rows },
                (data) => {
                    const liveShelf = this.floor.shelves.find(s => s.id === shelf.id);
                    if (liveShelf) {
                        const liveSection = liveShelf.sections.find(s => s.id === section.id);
                        if (liveSection) Object.assign(liveSection, data.section);
                        if (this.selectedShelf?.id === shelf.id) this.selectedShelf = liveShelf;
                        this.reRenderShelf(liveShelf);
                    }
                    this.showToast('Rows saved!');
                }
            );
        },

        // ── Book Drag & Drop ───────────────────────────────────────────────────
        toggleBookSelection(book) {
            this.selectedBooks = this.selectedBooks.includes(book.id)
                ? this.selectedBooks.filter(id => id !== book.id)
                : [...this.selectedBooks, book.id];
        },

        startBookDrag(event, book) {
            if (!this.selectedBooks.includes(book.id)) {
                this.selectedBooks = [book.id];
            }
            this.draggedBook = book;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', String(book.id));

            if (this.selectedBooks.length > 1) {
                const el = document.createElement('div');
                el.innerText = `Moving ${this.selectedBooks.length} books`;
                el.className = 'bg-indigo-600 text-white px-3 py-1.5 rounded-lg text-xs z-[9999] fixed top-[-1000px] shadow-lg font-bold';
                document.body.appendChild(el);
                event.dataTransfer.setDragImage(el, 0, 0);
                setTimeout(() => el.remove(), 100);
            }
        },

        dropBookOnRow(event, row) {
            if (this.selectedBooks.length === 0) return;
            this.assignBookToRow(row);
        },

        async assignBookToRow(row) {
            try {
                const res = await this.authFetch(
                    `/admin/books/bulk-assign-section`,
                    'POST',
                    { book_ids: this.selectedBooks, shelf_section_row_id: row.id }
                );
                const data = await res.json();

                if (res.ok) {
                    this.unassignedBooks = this.unassignedBooks.filter(b => !this.selectedBooks.includes(b.id));
                    if (!row.books) row.books = [];
                    data.books.forEach(b => {
                        if (!row.books.find(xb => xb.id === b.id)) {
                            row.books.push(b);
                        }
                    });
                    this.showToast(`${data.books.length} book(s) assigned to ${row.row_code}`);
                    this.selectedBooks = [];
                    this.draggedBook = null;
                } else {
                    this.showToast(data.message || 'Error assigning book.', 'error');
                }
            } catch { this.showToast('Network error.', 'error'); }
        },

        async removeBookFromRow(book, row) {
            try {
                const res = await this.authFetch(`/admin/books/bulk-assign-section`, 'POST', { book_ids: [book.id], shelf_section_row_id: null });
                if (res.ok) {
                    row.books = row.books.filter(b => b.id !== book.id);
                    this.fetchUnassigned();
                    this.showToast(`"${book.title}" removed from row.`);
                } else {
                    this.showToast('Error removing book.', 'error');
                }
            } catch { this.showToast('Network error.', 'error'); }
        },

        // ── Unassigned Books ───────────────────────────────────────────────────
        async fetchUnassigned() {
            this.loadingBooks = true;
            this.visibleCount = 10; // ✅ I-RESET SA 10 KUNG MAG-FILTER
            try {
                const params = new URLSearchParams();
                if (this.bookSearch) params.set('q', this.bookSearch);
                
                // ✅ DATE FILTER PARAMS
                if (this.dateFilter) params.set('date_filter', this.dateFilter);
                if (this.dateValue) params.set('date_value', this.dateValue);
                
                (this.selectedShelf?.category_ids || []).forEach(id => params.append('category_ids[]', id));

                const res = await fetch(`/admin/books/unassigned?${params.toString()}`, { 
                    headers: { 'X-Requested-With': 'XMLHttpRequest' } 
                });
                const data = await res.json();

                // ✅ Handle bag-ong response format (books + total)
                this.unassignedBooks = data.books || data; // Fallback kung karaan nga format
                this.unassignedTotal = data.total ?? (data.books ? data.books.length : 0);
                
            } catch (error) {
                console.error('Failed to fetch unassigned books:', error);
                this.unassignedBooks = [];
                this.unassignedTotal = 0;
            } finally {
                this.loadingBooks = false;
            }
        },

        // ── Utilities ──────────────────────────────────────────────────────────
        authFetch(url, method = 'GET', body = null) {
            const opts = {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            };
            if (body) opts.body = JSON.stringify(body);
            return fetch(url, opts);
        },

        showToast(message, type = 'success') {
            this.toast = { show: true, message, type };
            setTimeout(() => { this.toast.show = false; }, 3500);
        },
    };
}
</script>
@endsection