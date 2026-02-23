<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-950 text-zinc-100 font-sans antialiased terminal-bg">
        <flux:header container class="border-b border-zinc-800 bg-zinc-950/80 backdrop-blur">
            <flux:sidebar.toggle class="lg:hidden mr-2" icon="bars-2" inset="left" />

            <x-app-logo href="{{ route('boards.index') }}" wire:navigate />

            <flux:navbar class="-mb-px max-lg:hidden">
                <flux:navbar.item icon="layout-grid" :href="route('boards.index')" :current="request()->routeIs('boards.*')" wire:navigate>
                    {{ __('Boards') }}
                </flux:navbar.item>
            </flux:navbar>

            <flux:spacer />

            <flux:navbar class="me-1.5 space-x-0.5 rtl:space-x-reverse py-0!">
                <flux:tooltip :content="__('Search')" position="bottom">
                    <flux:navbar.item class="!h-10 [&>div>svg]:size-5" icon="magnifying-glass" href="#" :label="__('Search')" />
                </flux:tooltip>
            </flux:navbar>

            <x-desktop-user-menu />
        </flux:header>

        <!-- Mobile Menu -->
        <flux:sidebar collapsible="mobile" sticky class="lg:hidden border-e border-zinc-800 bg-zinc-950/90">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('boards.index') }}" wire:navigate />
                <flux:sidebar.collapse class="ml-auto shrink-0 in-data-flux-sidebar-on-desktop:not-in-data-flux-sidebar-collapsed-desktop:-mr-2" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Workspace')">
                    <flux:sidebar.item icon="layout-grid" :href="route('boards.index')" :current="request()->routeIs('boards.*')" wire:navigate>
                        {{ __('Boards')  }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav />
        </flux:sidebar>

        {{ $slot }}

        @livewireScripts
        @fluxScripts
    </body>
</html>
