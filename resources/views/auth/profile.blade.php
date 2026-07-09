@extends('layouts.app')

@section('title', 'My Profile')
@section('page-title', 'My Profile')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-circle me-2 text-primary"></i>Profile Settings</div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-4 mb-4 p-3" style="background:var(--bg);border-radius:10px">
                    <img src="{{ $user->avatar_url }}" alt="Avatar"
                         style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid var(--border)">
                    <div>
                        <div style="font-size:18px;font-weight:700">{{ $user->name }}</div>
                        <div style="font-size:13px;color:var(--text-secondary)">{{ ucfirst($user->role) }} &bull; {{ $user->email }}</div>
                        @if($user->employee_id)
                        <div style="font-size:12px;color:var(--text-muted)">Employee ID: {{ $user->employee_id }}</div>
                        @endif
                    </div>
                </div>

                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $user->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control"
                                   value="{{ old('phone', $user->phone) }}" placeholder="09XX-XXX-XXXX">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Profile Photo</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*">
                        </div>

                        <div class="col-12"><hr style="border-color:var(--border)"></div>
                        <div class="col-12">
                            <h6 style="font-weight:600;margin-bottom:12px">Change Password</h6>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password"
                                   class="form-control @error('current_password') is-invalid @enderror"
                                   placeholder="Leave blank to keep current password">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">New Password</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Min. 8 characters">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="password_confirmation" class="form-control"
                                   placeholder="Repeat new password">
                        </div>

                        <div class="col-12 pt-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
