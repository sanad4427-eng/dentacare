{{-- Shared fields for "Add patient" and "Edit patient". --}}
<div class="grid-2">
    <div>
        <label for="first_name">First name</label>
        <input type="text" id="first_name" name="first_name" value="{{ old('first_name', $patient->first_name) }}" required>
        @error('first_name') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="last_name">Last name</label>
        <input type="text" id="last_name" name="last_name" value="{{ old('last_name', $patient->last_name) }}" required>
        @error('last_name') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $patient->phone) }}" required>
        @error('phone') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="date_of_birth">Date of birth</label>
        <input type="date" id="date_of_birth" name="date_of_birth" value="{{ old('date_of_birth', $patient->date_of_birth?->format('Y-m-d')) }}" required>
        @error('date_of_birth') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="gender">Gender</label>
        <select id="gender" name="gender" required>
            <option value="male" @selected(old('gender', $patient->gender) === 'male')>Male</option>
            <option value="female" @selected(old('gender', $patient->gender) === 'female')>Female</option>
        </select>
        @error('gender') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="address">Address</label>
        <input type="text" id="address" name="address" value="{{ old('address', $patient->address) }}">
        @error('address') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="chronic_diseases">Chronic diseases</label>
        <input type="text" id="chronic_diseases" name="chronic_diseases" value="{{ old('chronic_diseases', $patient->chronic_diseases) }}">
        @error('chronic_diseases') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="allergies">Allergies</label>
        <input type="text" id="allergies" name="allergies" value="{{ old('allergies', $patient->allergies) }}">
        @error('allergies') <div class="error">{{ $message }}</div> @enderror
    </div>
</div>

<label for="notes">Health history notes</label>
<textarea id="notes" name="notes" rows="3">{{ old('notes', $patient->notes) }}</textarea>
@error('notes') <div class="error">{{ $message }}</div> @enderror

<div style="margin-top:20px">
    <button type="submit" class="btn">Save</button>
    <a href="{{ $patient->exists ? route('patients.show', $patient) : route('patients.index') }}" class="btn secondary">Cancel</a>
</div>
