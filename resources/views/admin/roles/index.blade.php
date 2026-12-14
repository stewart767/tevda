@extends('layouts.admin')

@section('title', 'Roles & Permissions')
@section('page_title', 'Roles & Permissions Management')

@section('content')
<div class="space-y-6" x-data="{ tab: '{{ request('tab', 'roles') }}' }">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-[#002040] font-heading">Roles & Permissions (RBAC)</h1>
            <p class="text-sm text-slate-500 mt-0.5">Define administrative roles, configure granular module permissions, and control staff access across TEVDA.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-[#002040] hover:bg-slate-50 text-xs font-bold shadow-2xs transition">
                <svg class="w-4 h-4 text-[#108010]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                <span>Manage Staff & Users</span>
            </a>
            <a href="{{ route('admin.roles.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#108010] hover:bg-[#0b570b] text-white text-xs font-extrabold shadow-md shadow-[#108010]/20 transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>Create New Role</span>
            </a>
        </div>
    </div>

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Total Roles</p>
                <p class="text-2xl font-black text-[#002040] mt-1">{{ $roles->count() }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#002040]/10 text-[#002040] flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">System Permissions</p>
                <p class="text-2xl font-black text-[#108010] mt-1">{{ $permissions->count() }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#f2fbf2] text-[#108010] flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
            </div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-slate-400">Permission Groups</p>
                <p class="text-2xl font-black text-[#a17c0a] mt-1">{{ $groupedPermissions->count() }}</p>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#fef9c3] text-[#a17c0a] flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
            </div>
        </div>
    </div>

    <!-- Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200">
        <button type="button" @click="tab = 'roles'"
                :class="tab === 'roles' ? 'border-[#108010] text-[#002040] font-extrabold' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'"
                class="px-4 py-3 text-sm border-b-2 transition cursor-pointer">
            Roles ({{ $roles->count() }})
        </button>
        <button type="button" @click="tab = 'permissions'"
                :class="tab === 'permissions' ? 'border-[#108010] text-[#002040] font-extrabold' : 'border-transparent text-slate-500 hover:text-slate-800 font-semibold'"
                class="px-4 py-3 text-sm border-b-2 transition cursor-pointer">
            Permissions Catalog ({{ $permissions->count() }})
        </button>
    </div>

    <!-- TAB 1: ROLES -->
    <div x-show="tab === 'roles'" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="table-responsive-wrapper overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-4">Role & Slug</th>
                        <th class="px-4 py-4">Description</th>
                        <th class="px-4 py-4 text-center">Users</th>
                        <th class="px-4 py-4">Privileges</th>
                        <th class="px-5 py-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($roles as $role)
                        @php
                            $perms = $role->permissions ?? [];
                            $isWildcard = in_array('*', $perms, true) || $role->slug === 'super-admin';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="px-5 py-4 align-top whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <span class="font-black text-[#002040] text-sm">{{ $role->name }}</span>
                                    @if($role->is_system)
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200">System</span>
                                    @else
                                        <span class="text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-full bg-[#f2fbf2] text-[#108010] border border-[#108010]/30">Custom</span>
                                    @endif
                                </div>
                                <div class="text-[11px] font-mono text-slate-400 mt-0.5">{{ $role->slug }}</div>
                            </td>
                            <td class="px-4 py-4 align-top text-xs text-slate-600 max-w-xs">
                                {{ $role->description ?: 'No description provided.' }}
                            </td>
                            <td class="px-4 py-4 align-top text-center">
                                <a href="{{ route('admin.users.index', ['scope' => 'all', 'role_id' => $role->id]) }}"
                                   class="inline-flex items-center justify-center min-w-[2rem] px-2.5 py-1 rounded-full text-xs font-extrabold bg-[#002040]/10 text-[#002040] hover:bg-[#002040] hover:text-white transition">
                                    {{ $role->users_count }}
                                </a>
                            </td>
                            <td class="px-4 py-4 align-top">
                                @if($isWildcard)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#fef9c3] text-[#854d0e] border border-[#E5B51B]/50 text-xs font-extrabold">
                                        All System Permissions (*)
                                    </span>
                                @elseif($role->slug === 'member')
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-xs font-semibold">
                                        Member Portal Only
                                    </span>
                                @elseif(count($perms) === 0)
                                    <span class="text-xs text-rose-500 font-semibold">No permissions assigned</span>
                                @else
                                    <div class="flex flex-wrap gap-1.5 max-w-md">
                                        @foreach(array_slice($perms, 0, 5) as $p)
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono text-[11px]">{{ $p }}</span>
                                        @endforeach
                                        @if(count($perms) > 5)
                                            <span class="px-2 py-0.5 rounded-md bg-[#f2fbf2] text-[#108010] font-bold text-[11px]">+{{ count($perms) - 5 }} more</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4 align-top text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.roles.edit', $role->id) }}"
                                       class="px-3 py-1.5 rounded-lg bg-[#002040] hover:bg-[#003366] text-white text-xs font-bold transition">
                                        Configure
                                    </a>
                                    @if(!$role->is_system && $role->users_count === 0)
                                        <form method="POST" action="{{ route('admin.roles.destroy', $role->id) }}" onsubmit="return confirm('Delete role {{ $role->name }}?');">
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
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- TAB 2: PERMISSIONS CATALOG -->
    <div x-show="tab === 'permissions'" style="display: none;" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Create Custom Permission Form -->
        <div class="lg:col-span-4">
            <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs sticky top-6">
                <h2 class="text-base font-black text-[#002040] font-heading">Add Custom Permission</h2>
                <p class="text-xs text-slate-500 mt-1 mb-5">Register a new permission key that can be assigned to any administrative role.</p>

                <form method="POST" action="{{ route('admin.permissions.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1">Permission Name *</label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g. Manage Fleet Stations"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1">Permission Slug *</label>
                        <input type="text" name="slug" value="{{ old('slug') }}" required placeholder="e.g. fleet.manage"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm font-mono focus:outline-hidden focus:border-[#108010] focus:bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1">Module Group *</label>
                        <input type="text" name="group" list="permission-groups" value="{{ old('group') }}" required placeholder="e.g. membership, finance, system"
                               class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
                        <datalist id="permission-groups">
                            @foreach($groupedPermissions->keys() as $grp)
                                <option value="{{ $grp }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1">Description</label>
                        <textarea name="description" rows="2" placeholder="Optional description of what this permission grants..."
                                  class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs sm:text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">{{ old('description') }}</textarea>
                    </div>
                    <button type="submit" class="w-full py-2.5 px-4 bg-[#108010] hover:bg-[#0b570b] text-white rounded-xl text-xs font-extrabold shadow-md transition cursor-pointer">
                        Create Permission
                    </button>
                </form>
            </div>
        </div>

        <!-- Grouped Permissions List -->
        <div class="lg:col-span-8 space-y-4">
            @foreach($groupedPermissions as $group => $items)
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                        <h3 class="text-xs font-black uppercase tracking-wider text-[#002040]">{{ ucfirst($group) }} Module</h3>
                        <span class="text-[11px] font-bold text-slate-500">{{ $items->count() }} permissions</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach($items as $perm)
                            <div class="px-5 py-3 flex items-center justify-between gap-4 hover:bg-slate-50/70">
                                <div>
                                    <div class="text-sm font-bold text-slate-800">{{ $perm->name }}</div>
                                    <div class="text-xs font-mono text-[#108010]">{{ $perm->slug }}</div>
                                    @if($perm->description)
                                        <div class="text-xs text-slate-500 mt-0.5">{{ $perm->description }}</div>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('admin.permissions.destroy', $perm->id) }}" onsubmit="return confirm('Remove permission {{ $perm->slug }} from the system and all roles?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                        Remove
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
