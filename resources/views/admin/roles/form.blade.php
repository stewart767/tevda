@extends('layouts.admin')

@section('title', $role->exists ? 'Edit Role — ' . $role->name : 'Create New Role')
@section('page_title', $role->exists ? 'Configure Role: ' . $role->name : 'Create New Role')

@section('content')
@php
    $selectedPermissions = old('permissions', $role->permissions ?? []);
    $isSuperAdmin = $role->slug === 'super-admin';
    $isMember = $role->slug === 'member';
@endphp

<div class="max-w-5xl mx-auto space-y-6"
     x-data="{
        toggleAll(checked) {
            this.$el.querySelectorAll('input[name=\'permissions[]\']').forEach(cb => {
                if (!cb.disabled) cb.checked = checked;
            });
        },
        toggleGroup(group, checked) {
            this.$el.querySelectorAll('input[data-group=\'' + group + '\']').forEach(cb => {
                if (!cb.disabled) cb.checked = checked;
            });
        }
     }">

    <div class="flex items-center justify-between gap-4">
        <div>
            <a href="{{ route('admin.roles.index') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-[#002040] mb-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                <span>Back to Roles & Permissions</span>
            </a>
            <h1 class="text-2xl font-black text-[#002040] font-heading">
                {{ $role->exists ? 'Edit Role & Permissions' : 'Create New Administrative Role' }}
            </h1>
        </div>
    </div>

    <form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role->id) : route('admin.roles.store') }}" class="space-y-6">
        @csrf
        @if($role->exists)
            @method('PUT')
        @endif

        <!-- Role Metadata Card -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-4">
            <h2 class="text-sm font-black uppercase tracking-wider text-[#002040] border-b border-slate-100 pb-3">Role Details</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">Role Name *</label>
                    <input type="text" name="name" value="{{ old('name', $role->name) }}" required placeholder="e.g. Regional Coordinator"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">
                        Role Slug {{ $role->exists ? '(Read-only)' : '(Optional — auto-generated)' }}
                    </label>
                    <input type="text" name="slug" value="{{ old('slug', $role->slug) }}"
                           {{ $role->exists ? 'readonly' : '' }}
                           placeholder="e.g. regional-coordinator"
                           class="w-full px-4 py-2.5 {{ $role->exists ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-slate-50' }} border border-slate-300 rounded-xl text-sm font-mono focus:outline-hidden focus:border-[#108010]">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#002040] uppercase tracking-wider mb-1.5">Description</label>
                <textarea name="description" rows="2" placeholder="Describe the responsibilities and access scope of this role..."
                          class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:outline-hidden focus:border-[#108010] focus:bg-white">{{ old('description', $role->description) }}</textarea>
            </div>
        </div>

        <!-- Permissions Matrix Card -->
        <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-[#002040]">Module Permissions</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Select the specific actions users with this role are authorized to perform.</p>
                </div>

                @if(!$isSuperAdmin && !$isMember)
                    <div class="flex items-center gap-2">
                        <button type="button" @click="toggleAll(true)" class="px-3 py-1.5 rounded-lg bg-[#f2fbf2] text-[#108010] border border-[#108010]/30 text-xs font-bold hover:bg-[#108010] hover:text-white transition cursor-pointer">
                            Select All
                        </button>
                        <button type="button" @click="toggleAll(false)" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-xs font-bold hover:bg-slate-200 transition cursor-pointer">
                            Clear All
                        </button>
                    </div>
                @endif
            </div>

            @if($isSuperAdmin)
                <div class="p-4 rounded-xl bg-[#fef9c3] border border-[#E5B51B]/50 text-xs font-semibold text-[#854d0e]">
                    Super Administrator automatically holds unrestricted access (<code class="font-mono">*</code>) to all current and future system permissions to prevent administrative lockout.
                </div>
            @elseif($isMember)
                <div class="p-4 rounded-xl bg-slate-100 border border-slate-200 text-xs font-semibold text-slate-600">
                    The <strong>Member</strong> role is restricted to the public Member Portal and cannot be granted administrative panel permissions.
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($groupedPermissions as $group => $items)
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/60 overflow-hidden">
                        <div class="px-4 py-3 bg-white border-b border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-black uppercase tracking-wider text-[#002040]">{{ ucfirst($group) }}</span>
                            @if(!$isSuperAdmin && !$isMember)
                                <div class="flex items-center gap-2 text-[11px] font-bold">
                                    <button type="button" @click="toggleGroup('{{ $group }}', true)" class="text-[#108010] hover:underline cursor-pointer">All</button>
                                    <span class="text-slate-300">|</span>
                                    <button type="button" @click="toggleGroup('{{ $group }}', false)" class="text-slate-400 hover:text-slate-700 hover:underline cursor-pointer">None</button>
                                </div>
                            @endif
                        </div>
                        <div class="p-4 space-y-2.5">
                            @foreach($items as $perm)
                                @php
                                    $checked = $isSuperAdmin || in_array($perm->slug, $selectedPermissions, true);
                                @endphp
                                <label class="flex items-start gap-3 p-2 rounded-xl hover:bg-white transition {{ ($isSuperAdmin || $isMember) ? 'opacity-70 cursor-not-allowed' : 'cursor-pointer' }}">
                                    <input type="checkbox"
                                           name="permissions[]"
                                           value="{{ $perm->slug }}"
                                           data-group="{{ $group }}"
                                           {{ $checked ? 'checked' : '' }}
                                           {{ ($isSuperAdmin || $isMember) ? 'disabled' : '' }}
                                           class="mt-0.5 h-4 w-4 rounded border-slate-300 text-[#108010] focus:ring-[#108010]">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800">{{ $perm->name }}</div>
                                        <div class="text-[11px] font-mono text-slate-400">{{ $perm->slug }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('admin.roles.index') }}" class="px-5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 text-xs font-bold transition">
                Cancel
            </a>
            <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#108010] hover:bg-[#0b570b] text-white text-xs font-extrabold shadow-md shadow-[#108010]/20 transition cursor-pointer">
                {{ $role->exists ? 'Save Role & Permissions' : 'Create Role' }}
            </button>
        </div>
    </form>
</div>
@endsection
