@extends('layouts.admin')

@section('title', $user->exists ? 'Edit User — ' . $user->name : 'Add Staff Account')
@section('page_title', $user->exists ? 'Edit Account: ' . $user->name : 'Create Staff / Admin Account')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-[#002040] mb-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            <span>Back to Staff & Users</span>
        </a>
        <h1 class="text-2xl font-black text-[#002040] font-heading">
            {{ $user->exists ? 'Update User Account & Role' : 'Create New Staff Account' }}
        </h1>
    </div>

    <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user->id) : route('admin.users.store') }}" class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200/80 shadow-xs space-y-5">
        @csrf
        @if($user->exists)
            @method('PUT')
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">Full Name *</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required placeholder="e.g. Amina Hassan"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">Email Address *</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required placeholder="officer@tevda.or.tz"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">Mobile Phone</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+255 7XX XXX XXX"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">Assigned Role *</label>
                <select name="role_id" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
                    <option value="">-- Select Role --</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ (string) old('role_id', $user->role_id) === (string) $role->id ? 'selected' : '' }}>
                            {{ $role->name }} ({{ $role->slug === 'super-admin' ? 'All Permissions' : count($role->permissions ?? []) . ' perms' }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
            <div>
                <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">
                    Password {{ $user->exists ? '(Leave blank to keep current)' : '*' }}
                </label>
                <input type="password" name="password" {{ $user->exists ? '' : 'required' }} placeholder="Minimum 8 characters"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">
                    Confirm Password {{ $user->exists ? '' : '*' }}
                </label>
                <input type="password" name="password_confirmation" {{ $user->exists ? '' : 'required' }} placeholder="Repeat password"
                       class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
            </div>
        </div>

        <div class="pt-2">
            <label class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user->is_active ?? true) ? 'checked' : '' }}
                       class="h-4 w-4 rounded border-slate-300 text-[#108010] focus:ring-[#108010]">
                <span class="text-sm font-bold text-slate-700">Account is Active (User can sign in)</span>
            </label>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#108010] hover:bg-[#0b570b] text-white text-xs font-extrabold shadow-md shadow-[#108010]/20 transition cursor-pointer">
                {{ $user->exists ? 'Save Account Changes' : 'Create Staff Account' }}
            </button>
        </div>
    </form>
</div>
@endsection
