<footer class="bg-footer text-on-footer">
    <div class="mx-auto max-w-page space-y-4 px-4 py-5">
        <x-ad-slot placement="footer" class="justify-center" />

        <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
            <span class="font-semibold">{{ config('app.name') }}</span>
            <x-route-link name="discussions.index" class="hover:underline">{{ __('ui.nav.discussions') }}</x-route-link>
            <x-route-link name="categories.index" class="hover:underline">{{ __('ui.nav.categories') }}</x-route-link>
            <x-route-link name="leaderboard" class="hover:underline">{{ __('ui.nav.leaderboard') }}</x-route-link>
            <a href="#top" class="ml-auto flex items-center gap-1 hover:underline">{{ __('ui.back_to_top') }}<x-tabler-arrow-up class="size-4" /></a>
        </div>
    </div>
</footer>
