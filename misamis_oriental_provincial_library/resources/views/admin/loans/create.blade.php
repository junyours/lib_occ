@extends('layouts.admin')

@section('content')
<div class="px-6 py-6">
    <div class="flex items-center gap-4 mb-6">
        <a href="{{ route('admin.loans.index') }}" class="text-gray-600 hover:text-gray-900">← Back</a>
        <h2 class="text-2xl font-bold text-gray-800">New Borrowing (Manual Entry)</h2>
    </div>

    <div class="bg-white rounded-2xl shadow-sm p-6">
        <form action="{{ route('admin.loans.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            @if ($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-4">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- LEFT COLUMN: BORROWER DETAILS (unchanged) -->
                <div class="space-y-5">
                    <h3 class="text-lg font-semibold border-b pb-2">Borrower Information</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">First Name *</label>
                            <input type="text" name="first_name" value="{{ old('first_name') }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Last Name *</label>
                            <input type="text" name="last_name" value="{{ old('last_name') }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Middle Name *</label>
                            <input type="text" name="middle_name" value="{{ old('middle_name') }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Email *</label>
                            <input type="email" name="email" value="{{ old('email') }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Phone Number *</label>
                            <input type="tel" name="phone" value="{{ old('phone') }}" 
                                   pattern="\d{11}" maxlength="11" inputmode="numeric"
                                   title="Phone number must be exactly 11 digits (e.g., 09123456789)"
                                   class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Date of Birth *</label>
                            <input type="date" name="dob" value="{{ old('dob') }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold border-b pb-2 mt-4">Valid ID *</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">ID Type *</label>
                            <select name="id_type" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                                <option value="">Select ID</option>
                                <option value="philhealth" {{ old('id_type') == 'philhealth' ? 'selected' : '' }}>PhilHealth ID</option>
                                <option value="sss" {{ old('id_type') == 'sss' ? 'selected' : '' }}>SSS ID</option>
                                <option value="tin" {{ old('id_type') == 'tin' ? 'selected' : '' }}>TIN ID</option>
                                <option value="pagibig" {{ old('id_type') == 'pagibig' ? 'selected' : '' }}>Pag-IBIG ID</option>
                                <option value="drivers_license" {{ old('id_type') == 'drivers_license' ? 'selected' : '' }}>Driver’s License</option>
                                <option value="philid" {{ old('id_type') == 'philid' ? 'selected' : '' }}>PhilID (National ID)</option>
                                <option value="voter" {{ old('id_type') == 'voter' ? 'selected' : '' }}>Voter’s ID</option>
                                <option value="school_id" {{ old('id_type') == 'school_id' ? 'selected' : '' }}>School ID</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">ID Number *</label>
                            <input type="text" name="id_number" value="{{ old('id_number') }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Upload ID Image *</label>
                            <input type="file" name="id_image" accept="image/*" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                    </div>

                    <h3 class="text-lg font-semibold border-b pb-2 mt-4">Address Details</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700">City *</label>
                            <select name="city" id="citySelect" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                                <option value="">Select City</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Barangay *</label>
                            <select name="barangay" id="barangaySelect" class="w-full border border-gray-300 rounded-lg px-4 py-2" required disabled>
                                <option value="">Select Barangay</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Street *</label>
                            <input type="text" name="street" value="{{ old('street') }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Postal Code *</label>
                            <input type="text" name="postal_code" value="{{ old('postal_code') }}" 
                                   pattern="\d*" inputmode="numeric" maxlength="6"
                                   class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: LOAN DETAILS (unchanged except script) -->
                <div class="space-y-5">
                    <h3 class="text-lg font-semibold border-b pb-2">Loan Information</h3>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Book *</label>
                        <select name="book_id" id="book_id" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                            <option value="">Select Book</option>
                            @foreach($books as $book)
                                <option value="{{ $book->id }}" {{ old('book_id') == $book->id ? 'selected' : '' }}>
                                    {{ $book->title }} - {{ $book->author }} ({{ $book->total_copies }} copies total)
                                </option>
                            @endforeach
                        </select>
                        @error('book_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Copy Barcode *</label>
                        <select name="copy_id" id="copy_id" class="w-full border border-gray-300 rounded-lg px-4 py-2" required disabled>
                            <option value="">First select a book</option>
                        </select>
                        @error('copy_id') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Loan Type *</label>
                        <div class="flex gap-4">
                            <label class="inline-flex items-center">
                                <input type="radio" name="type" value="borrowed_out" {{ old('type', 'borrowed_out') == 'borrowed_out' ? 'checked' : '' }} class="mr-2" onchange="updateDueDate()" required>
                                <span class="text-gray-700">Take Home (5 days)</span>
                            </label>
                            <label class="inline-flex items-center">
                                <input type="radio" name="type" value="borrowed_in" {{ old('type') == 'borrowed_in' ? 'checked' : '' }} class="mr-2" onchange="updateDueDate()">
                                <span class="text-gray-700">In‑Library Use (max 8 hours)</span>
                            </label>
                        </div>
                        @error('type') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Due Date & Time *</label>
                        <input type="datetime-local" name="due_date" id="due_date" value="{{ old('due_date', now()->addDays(5)->format('Y-m-d\TH:i')) }}" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>
                        <p class="text-xs text-gray-500 mt-1">You can manually adjust this.</p>
                        @error('due_date') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Notes *</label>
                        <textarea name="notes" rows="3" class="w-full border border-gray-300 rounded-lg px-4 py-2" required>{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <a href="{{ route('admin.loans.index') }}" class="bg-gray-600 text-white px-6 py-2 rounded-lg hover:bg-gray-700">Cancel</a>
                <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700">Borrow Book</button>
            </div>
        </form>
    </div>
</div>

<script>
    // ==================== PSGC DATA ====================
    const psgc = {
        cities: [
            { name: "Cagayan de Oro City", barangays: ["Bugo","Bulua","Kauswagan","Lapasan","Macabalan","Nazareth","Patag","Puerto","Agusan","Balulang","Carmen","Gusa","Indahag"] },
            { name: "Opol", barangays: ["Awang","Bagocboc","Bonbon","Igpit","Poblacion"] },
            { name: "Gingoog City", barangays: ["Barangay 1 (Poblacion)","Barangay 2 (Poblacion)","Barangay 3 (Poblacion)","Barangay 4 (Poblacion)","Agay-ayan","Bal-ason"] },
            { name: "Medina", barangays: ["Bangbang","Bulwa","Cabug","Gata","Mabini","North Poblacion","San Jose","South Poblacion"] },
            { name: "El Salvador City", barangays: ["Himaya","Hinigdaan","Molugan","Poblacion","Sinaloc","Sugbongcogon","Taytay"] },
            { name: "Tagoloan", barangays: ["Baluarte","Casinglot","Gracia","Mohon","Napaliran","Poblacion","Rosario","Sta. Ana","Sta. Cruz"] },
            { name: "Laguindingan", barangays: ["Aquino","Gimangpang","Kibaghot","Lapad","Libertad","Poblacion","Sambulawan","Simbuco","Tubajon"] },
            { name: "Claveria", barangays: ["Anakan","Bol-ogan","Bulahan","Gumaod","Hinaplanan","Lanise","Luna","Madaguing","Minalwang","Poblacion","Puntian","Tamboboan"] }
        ]
    };

    const citySelect = document.getElementById('citySelect');
    const barangaySelect = document.getElementById('barangaySelect');

    psgc.cities.forEach(city => {
        const option = document.createElement('option');
        option.value = city.name;
        option.textContent = city.name;
        if ("{{ old('city') }}" === city.name) option.selected = true;
        citySelect.appendChild(option);
    });

    citySelect.addEventListener('change', function() {
        const selectedCity = psgc.cities.find(c => c.name === this.value);
        barangaySelect.innerHTML = '<option value="">Select Barangay</option>';
        barangaySelect.disabled = !selectedCity;
        if (selectedCity) {
            selectedCity.barangays.forEach(barangay => {
                const opt = document.createElement('option');
                opt.value = barangay;
                opt.textContent = barangay;
                if ("{{ old('barangay') }}" === barangay) opt.selected = true;
                barangaySelect.appendChild(opt);
            });
        }
        barangaySelect.required = true;
    });
    citySelect.dispatchEvent(new Event('change'));

    // ==================== COPY BARCODES DYNAMIC ====================
    const bookSelect = document.getElementById('book_id');
    const copySelect = document.getElementById('copy_id');

    bookSelect.addEventListener('change', async function() {
        const bookId = this.value;
        if (!bookId) {
            copySelect.innerHTML = '<option value="">First select a book</option>';
            copySelect.disabled = true;
            copySelect.required = false;
            return;
        }

        copySelect.disabled = true;
        copySelect.innerHTML = '<option value="">Loading available copies...</option>';
        copySelect.required = false;

        try {
            const response = await fetch(`/admin/books/${bookId}/copies`);
            if (!response.ok) throw new Error('Failed to load copies');
            const copies = await response.json();

            copySelect.innerHTML = '<option value="">Select a copy (barcode)</option>';
            if (copies.length === 0) {
                copySelect.innerHTML = '<option value="">No available copies for this book</option>';
                copySelect.required = false;
            } else {
                copies.forEach(copy => {
                    const option = document.createElement('option');
                    option.value = copy.id;
                    option.textContent = `${copy.barcode} (Available)`;
                    copySelect.appendChild(option);
                });
                copySelect.disabled = false;
                copySelect.required = true;
            }
        } catch (error) {
            console.error(error);
            copySelect.innerHTML = '<option value="">Error loading copies</option>';
            copySelect.required = false;
        }
    });

    // ==================== UPDATED DUE DATE FUNCTION ====================
    function updateDueDate() {
        const type = document.querySelector('input[name="type"]:checked').value;
        const dueDateInput = document.getElementById('due_date');
        const now = new Date();
        let due;

        if (type === 'borrowed_out') {
            // Take Home: +5 days, always due at 4:00 PM
            due = new Date(now.getTime() + 5 * 24 * 60 * 60 * 1000);
            due.setHours(16, 0, 0, 0);
        } else {
            // In‑Library Use: remaining hours until closing (17:00), max 8 hours
            let borrowTime = new Date(now);
            const borrowHour = borrowTime.getHours();

            // If before 8 AM, set to 8 AM same day
            if (borrowHour < 8) {
                borrowTime.setHours(8, 0, 0, 0);
            }
            // If after 5 PM, set to 8 AM next day
            else if (borrowHour >= 17) {
                borrowTime.setDate(borrowTime.getDate() + 1);
                borrowTime.setHours(8, 0, 0, 0);
            }

            const closingTime = new Date(borrowTime);
            closingTime.setHours(17, 0, 0, 0);
            const remainingMinutes = (closingTime - borrowTime) / (60 * 1000);
            const maxMinutes = 8 * 60;

            if (remainingMinutes >= maxMinutes) {
                due = new Date(borrowTime.getTime() + maxMinutes * 60 * 1000);
            } else {
                due = new Date(closingTime);
            }
        }

        const year = due.getFullYear();
        const month = String(due.getMonth() + 1).padStart(2, '0');
        const day = String(due.getDate()).padStart(2, '0');
        const hours = String(due.getHours()).padStart(2, '0');
        const minutes = String(due.getMinutes()).padStart(2, '0');
        dueDateInput.value = `${year}-${month}-${day}T${hours}:${minutes}`;
    }

    document.querySelectorAll('input[name="type"]').forEach(radio => radio.addEventListener('change', updateDueDate));
</script>
@endsection