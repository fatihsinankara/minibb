<x-layout :title="__('admin.users')" :sidebar="false" :breadcrumbs="[[__('ui.nav.admin'), route('admin.dashboard')], [__('admin.users'), null]]">
    @include('admin._nav')
    <x-page-header :title="__('admin.users')" />

    <form method="GET" action="{{ route('admin.users.index') }}" role="search" class="flex flex-wrap items-end gap-3 border-b border-line px-4 py-3">
        <x-input name="q" type="search" :label="__($showEmail ? 'admin.search_name_email' : 'admin.search_name')" :value="$q" class="min-w-0 grow sm:max-w-xs" />
        <x-select name="role" :label="__('admin.role')" :value="$role?->value" :options="collect($roles)->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()">
            <option value="">{{ __('admin.all_roles') }}</option>
        </x-select>
        <x-checkbox name="banned" :label="__('admin.only_banned')" :checked="$banned" class="min-h-9" />
        <x-button variant="secondary">{{ __('admin.filter') }}</x-button>
    </form>

    @if ($users->isEmpty())
        <x-empty-state icon="users" :title="__('admin.no_users')" />
    @else
        <ul>
            @foreach ($users as $user)
                <li class="flex flex-wrap items-center gap-x-3 gap-y-1 border-b border-line px-4 py-2">
                    <x-avatar :user="$user" size="sm" />
                    <a href="{{ route('admin.users.edit', $user) }}" class="min-w-0 font-semibold text-accent wrap-anywhere hover:underline">{{ $user->username }}</a>
                    <x-role-tag :user="$user" />
                    @if ($showEmail)
                        <span class="min-w-0 text-muted break-all">{{ $user->email }}</span>
                    @endif
                    <x-time :at="$user->created_at" class="ml-auto text-xs text-muted" />
                </li>
            @endforeach
        </ul>
        <div class="px-4 py-3">{{ $users->links() }}</div>
    @endif
</x-layout>
