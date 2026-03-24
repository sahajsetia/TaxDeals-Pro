<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white ">
    <flux:sidebar sticky stashable class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
        <flux:sidebar.toggle class="lg:hidden" icon="x-mark" />

        <a href="{{ route('home') }}" target="_blank"  class="me-5 flex items-center space-x-2 rtl:space-x-reverse" wire:navigate>
            <!-- <x-app-logo /> -->
            <img src="{{ asset('images/us_white_logo.svg') }}" alt="Logo" class="h-20 w-20" />
        </a>
          <!-- Half-circle fancy icon -->
        <!-- <flux:button as="a"
                    href="{{ route('home') }}"
                    target="_blank"
                    class="rounded-full bg-indigo-600 shadow-lg
                            transform flex items-center justify-center
                            hover:bg-indigo-700 transition-all duration-300">
            
         
             Go to Website
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-white" fill="none"
                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M13 5l7 7-7 7M5 5l7 7-7 7"/>
            </svg>
        </flux:button> -->

        <flux:navlist variant="outline">
            @if(auth()->check() && auth()->user()->hasAnyRole(['Admin', 'Staff', 'Preparer', 'Reviewer']))
                <flux:navlist.item icon="arrow-left" :href="route('staff.dashboard')" wire:navigate>{{ __('Return to Staff Panel') }}</flux:navlist.item>
            @elseif(auth()->check() && auth()->user()->hasRole('Client'))
                <flux:navlist.item icon="arrow-left" :href="route('portal.dashboard')" wire:navigate>{{ __('Return to Client Portal') }}</flux:navlist.item>
            @endif

            <flux:navlist.group :heading="__('Admin')" class="grid">
                @role(['Admin', 'Editor'])
                <flux:navlist.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')"
                    wire:navigate>{{ __('Dashboard') }}</flux:navlist.item>
                @role('Admin')
                <flux:navlist.item icon="users" :href="route('users.index')"
                    :current="request()->routeIs('users.index')" wire:navigate>{{ __('Users') }}</flux:navlist.item>
                @endrole
                @role(['Admin', 'Editor'])
                <flux:navlist.item icon="document-text" :href="route('requests.index')"
                    :current="request()->routeIs('requests.index')" wire:navigate>{{ __('Legacy Requests') }}
                </flux:navlist.item>
                @endrole
                @role(['Admin', 'Editor'])
                <flux:navlist.item icon="users" :href="route('referrals.index')"
                    :current="request()->routeIs('referrals.index')" wire:navigate>{{ __('Referrals') }}
                </flux:navlist.item>
                <flux:navlist.item icon="document-text" :href="route('blogs.index')"
                    :current="request()->routeIs('blogs.*')" wire:navigate>{{ __('Blogs') }}
                </flux:navlist.item>
                @endrole
                @role('Admin')
                <flux:navlist.item icon="link-slash" :href="route('roles.index')"
                    :current="request()->routeIs('roles.index')" wire:navigate>{{ __('Roles') }}</flux:navlist.item>
                @endrole
                @endrole
            </flux:navlist.group>
        </flux:navlist>

        <flux:spacer />

      

        <flux:spacer />

        <!-- Desktop User Menu -->
        <flux:dropdown class="hidden lg:block" position="bottom" align="start">
            <flux:profile :name="auth()->user()->name" :initials="auth()->user()->initials()"
                icon:trailing="chevrons-up-down" />

            <flux:menu class="w-[220px] bg-white">
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black ">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>

                            <div class="grid flex-1 text-start text-sm leading-tight text-white">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:sidebar>

    <!-- Mobile User Menu -->
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />

            <flux:menu class="bg-white">
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <span class="relative flex h-8 w-8 shrink-0 overflow-hidden rounded-lg">
                                <span
                                    class="flex h-full w-full items-center justify-center rounded-lg bg-neutral-200 text-black ">
                                    {{ auth()->user()->initials() }}
                                </span>
                            </span>

                            <div class="grid flex-1 text-start text-sm leading-tight text-white">
                                <span class="truncate font-semibold">{{ auth()->user()->name }}</span>
                                <span class="truncate text-xs">{{ auth()->user()->email }}</span>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <flux:menu.radio.group>
                    <flux:menu.item :href="route('settings.profile')" icon="cog" wire:navigate>{{ __('Settings') }}
                    </flux:menu.item>
                </flux:menu.radio.group>

                <flux:menu.separator />

                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" class="w-full">
                        {{ __('Log Out') }}
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{ $slot }}

    @fluxScripts
</body>

</html>