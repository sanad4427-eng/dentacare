{{-- Shared form fields for "Add user" and "Edit user". --}}
<div class="grid-2">
    <div>
        <label for="name">Full name</label>
        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
        @error('name') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="{{ old('username', $user->username) }}" required>
        @error('username') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div>
        <label for="password">Password {{ $user->exists ? '(leave empty to keep the current one)' : '' }}</label>
        <input type="password" id="password" name="password" {{ $user->exists ? '' : 'required' }}>
        @error('password') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="password_confirmation">Confirm password</label>
        <input type="password" id="password_confirmation" name="password_confirmation">
    </div>

    <div>
        <label for="role">Role</label>
        <select id="role" name="role" required>
            @foreach (\App\Models\User::ROLES as $role)
                <option value="{{ $role }}" @selected(old('role', $user->role) === $role)>{{ ucfirst($role) }}</option>
            @endforeach
        </select>
        @error('role') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label for="specialty">Specialty (dentists only)</label>
        <input type="text" id="specialty" name="specialty" value="{{ old('specialty', $user->specialty) }}">
        @error('specialty') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div>
        <label for="phone">Phone</label>
        <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}">
        @error('phone') <div class="error">{{ $message }}</div> @enderror
    </div>
    <div>
        <label>Account</label>
        {{-- Hidden 0 is sent when the box is unticked; a ticked box sends 1. --}}
        <input type="hidden" name="is_active" value="0">
        <label style="font-weight:normal">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Active (can log in)
        </label>
    </div>
</div>

<div style="margin-top:20px">
    <button type="submit" class="btn">Save</button>
    <a href="{{ route('admin.users.index') }}" class="btn secondary">Cancel</a>
</div>
