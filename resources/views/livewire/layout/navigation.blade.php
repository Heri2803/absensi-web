<?php

use App\Livewire\Actions\Logout;
use App\Support\Navigation;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }

    /**
     * Menu yang lolos filter permission + keberadaan route.
     */
    public function with(): array
    {
        return [
            'menu' => Navigation::items(),
            'unreadNotifications' => auth()->user()?->unreadNotifications()->count() ?? 0,
        ];
    }
}; ?>

<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" wire:navigate>
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex">
                    @foreach ($menu as $item)
                        @if (isset($item['children']))
                            {{-- Grup menu jadi dropdown, supaya bar tidak kepenuhan --}}
                            @php
                                $groupActive = collect($item['children'])->contains(fn ($c) => request()->routeIs($c['route']));
                            @endphp
                            <div class="relative flex items-center" x-data="{ open: false }">
                                <button @click="open = ! open" @click.outside="open = false"
                                    class="inline-flex items-center h-16 px-1 border-b-2 text-sm font-medium leading-5 focus:outline-none transition
                                    {{ $groupActive
                                        ? 'border-orange-500 text-orange-600 font-semibold'
                                        : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                                    {{ $item['label'] }}
                                    <svg class="ms-1 h-4 w-4 fill-current" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </button>

                                <div x-show="open" x-transition x-cloak
                                    class="absolute top-14 left-0 z-50 w-52 rounded-md shadow-lg bg-white ring-1 ring-black ring-opacity-5 py-1">
                                    @foreach ($item['children'] as $child)
                                        <a href="{{ route($child['route']) }}" wire:navigate @click="open = false"
                                            class="block px-4 py-2 text-sm leading-5 transition
                                            {{ request()->routeIs($child['route'])
                                                ? 'text-orange-600 font-semibold bg-orange-50'
                                                : 'text-gray-700 hover:bg-gray-100' }}">
                                            {{ $child['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <x-nav-link :href="route($item['route'])" :active="request()->routeIs($item['route'])" wire:navigate>
                                {{ $item['label'] }}
                            </x-nav-link>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-2 shrink-0">
                <a href="{{ route('notifications.index') }}" wire:navigate
                    class="relative p-2 text-gray-500 hover:text-gray-700 rounded-md"
                    title="Notifikasi">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M14.857 17.082a23.85 23.85 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                    @if ($unreadNotifications > 0)
                        <span class="absolute top-1 right-1 flex items-center justify-center min-w-[1.1rem] h-[1.1rem] px-1 rounded-full bg-red-600 text-white text-[0.65rem] font-semibold">
                            {{ $unreadNotifications > 9 ? '9+' : $unreadNotifications }}
                        </span>
                    @endif
                </a>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile')" wire:navigate>
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <button wire:click="logout" class="w-full text-start">
                            <x-dropdown-link>
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </button>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @foreach ($menu as $item)
                @if (isset($item['children']))
                    <div class="px-4 pt-3 pb-1 text-xs font-semibold uppercase tracking-wider text-gray-400">
                        {{ $item['label'] }}
                    </div>
                    @foreach ($item['children'] as $child)
                        <x-responsive-nav-link :href="route($child['route'])" :active="request()->routeIs($child['route'])" wire:navigate>
                            {{ $child['label'] }}
                        </x-responsive-nav-link>
                    @endforeach
                @else
                    <x-responsive-nav-link :href="route($item['route'])" :active="request()->routeIs($item['route'])" wire:navigate>
                        {{ $item['label'] }}
                    </x-responsive-nav-link>
                @endif
            @endforeach
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></div>
                <div class="font-medium text-sm text-gray-500">{{ auth()->user()->email }}</div>
                <div class="mt-1 text-xs text-gray-500">
                    {{ auth()->user()->getRoleNames()->implode(', ') }}
                    @if (auth()->user()->jabatan)
                        &middot; {{ auth()->user()->jabatan }}
                    @endif
                </div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('notifications.index')" wire:navigate>
                    Notifikasi
                    @if ($unreadNotifications > 0)
                        <span class="ms-1 px-1.5 py-0.5 rounded-full bg-red-600 text-white text-xs">
                            {{ $unreadNotifications }}
                        </span>
                    @endif
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('profile')" wire:navigate>
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <button wire:click="logout" class="w-full text-start">
                    <x-responsive-nav-link>
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </button>
            </div>
        </div>
    </div>
</nav>
