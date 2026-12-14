@extends('layouts.admin')

@section('title', 'Staff & User Accounts')
@section('page_title', 'Staff & User Access Management')

@section('content')
<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-[#002040] font-heading">Staff & User Accounts</h1>
            <p class="text-sm text-slate-500 mt-0.5">Create administrative accounts, assign roles, and manage active access across the TEVDA platform.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.roles.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-[#002040] hover:bg-slate-50 text-xs font-bold shadow-2xs transition">
                <svg class="w-4 h-4 text-[#E5B51B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                <span>Roles & Permissions</span>
            </a>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#108010] hover:bg-[#0b570b] text-white text-xs font-extrabold shadow-md shadow-[#108010]/20 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Add Staff Account</span>
            </a>
        </div>
    </div>

    <!-- Scope Tabs -->
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.users.index', ['scope' => 'staff']) }}"
           class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $scope === 'staff' ? 'bg-[#002040] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            Staff & Admins ({{ $counts['staff'] }})
        </a>
        <a href="{{ route('admin.users.index', ['scope' => 'members']) }}"
           class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $scope === 'members' ? 'bg-[#002040] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            Members ({{ $counts['members'] }})
        </a>
        <a href="{{ route('admin.users.index', ['scope' => 'all']) }}"
           class="px-4 py-2 rounded-xl text-xs font-extrabold transition {{ $scope === 'all' ? 'bg-[#002040] text-white shadow-xs' : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50' }}">
            All Users ({{ $counts['staff'] + $counts['members'] }})
        </a>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('admin.users.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <input type="hidden" name="scope" value="{{ $scope }}">
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Search</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="Name, email, or phone..."
                       class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-hidden focus:border-[#108010]">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Role</label>
                <select name="role_id" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-hidden focus:border-[#108010]">
                    <option value="">All Roles</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ (string) request('role_id') === (string) $role->id ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:outline-hidden focus:border-[#108010]">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 py-2 px-4 bg-[#108010] hover:bg-[#0b570b] text-white rounded-xl text-xs font-bold transition cursor-pointer">
                    Apply Filters
                </button>
                @if(request()->anyFilled(['search', 'role_id', 'status']))
                    <a href="{{ route('admin.users.index', ['scope' => $scope]) }}" class="py-2 px-3 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Users Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="table-responsive-wrapper overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-4">User</th>
                        <th class="px-4 py-4">Assigned Role</th>
                        <th class="px-4 py-4">Status</th>
                        <th class="px-4 py-4">Last Login</th>
                        <th class="px-5 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-[#002040] text-white font-bold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-[#002040] text-sm truncate">
                                            {{ $user->name }}
                                            @if($user->id === auth()->id())
                                                <span class="ml-1 text-[10px] font-extrabold uppercase px-1.5 py-0.5 rounded bg-[#fef9c3] text-[#854d0e]">You</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 truncate">{{ $user->email }}</div>
                                        @if($user->phone)
                                            <div class="text-[11px] text-slate-400">{{ $user->phone }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if($user->role)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-extrabold
                                        {{ $user->role->slug === 'super-admin' ? 'bg-[#fef9c3] text-[#854d0e] border border-[#E5B51B]/50' : ($user->role->slug === 'member' ? 'bg-slate-100 text-slate-600' : 'bg-[#f2fbf2] text-[#108010] border border-[#108010]/20') }}">
                                        {{ $user->role->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-rose-500 font-semibold">Unassigned</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if($user->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Active
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-xs text-slate-500 whitespace-nowrap">
                                {{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'Never' }}
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.users.edit', $user->id) }}"
                                       class="px-3 py-1.5 rounded-lg bg-[#002040] hover:bg-[#003366] text-white text-xs font-bold transition">
                                        Edit
                                    </a>
                                    @if($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.toggle_status', $user->id) }}">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                                                {{ $user->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.users.destroy', $user->id) }}" onsubmit="return confirm('Delete account for {{ $user->name }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white text-xs font-bold border border-rose-200 transition cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                No users matched your filter criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
