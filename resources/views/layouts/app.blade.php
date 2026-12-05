<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'EventHub') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-800 min-h-screen">
        @if(Auth::check() && Auth::user()->isAdmin())
            <!-- ================= ADMIN SAAS PRO LAYOUT (PHƯƠNG ÁN 1) ================= -->
            <div x-data="{ sidebarOpen: false }" class="min-h-screen flex bg-slate-50">
                
                <!-- Mobile Backdrop -->
                <div x-show="sidebarOpen" 
                     x-transition:enter="transition-opacity ease-linear duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-linear duration-300"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     @click="sidebarOpen = false"
                     class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs md:hidden"
                     style="display: none;"></div>

                <!-- Left Sidebar -->
                <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full md:translate-x-0'"
                       class="fixed md:sticky top-0 left-0 z-50 h-screen w-64 bg-white border-r border-slate-200/80 flex flex-col justify-between shrink-0 transition-transform duration-300 ease-in-out">
                    
                    <div class="flex-1 flex flex-col min-h-0 overflow-y-auto">
                        <!-- Brand Header -->
                        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-[#D1410C] flex items-center justify-center text-white shadow-md shadow-orange-900/10">
                                    <x-icons.ticket class="w-5 h-5 text-white" />
                                </div>
                                <div>
                                    <span class="text-xl font-black tracking-tight text-slate-900 block leading-tight">Event<span class="text-[#D1410C]">Hub</span></span>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Admin Console</span>
                                </div>
                            </a>

                            <!-- Close button for mobile -->
                            <button @click="sidebarOpen = false" class="md:hidden text-slate-400 hover:text-slate-600 p-1">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <!-- Navigation Links -->
                        <div class="p-4 space-y-6">
                            <!-- Group: TỔNG QUAN -->
                            <div>
                                <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-2">{{ __('Tổng quan') }}</p>
                                <nav class="space-y-1">
                                    <a href="{{ route('admin.dashboard') }}"
                                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-bold transition {{ request()->routeIs('admin.dashboard') ? 'bg-orange-50 text-orange-700 shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <x-icons.chart-bar class="w-4 h-4 {{ request()->routeIs('admin.dashboard') ? 'text-[#D1410C]' : 'text-slate-400' }}" />
                                        <span>Dashboard</span>
                                    </a>

                                    <a href="{{ route('admin.events.index') }}"
                                       class="flex items-center justify-between px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.events.*') ? 'bg-orange-50 text-orange-700 font-bold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <div class="flex items-center gap-3">
                                            <x-icons.calendar class="w-4 h-4 {{ request()->routeIs('admin.events.*') ? 'text-[#D1410C]' : 'text-slate-400' }}" />
                                            <span>{{ __('Quản lý sự kiện') }}</span>
                                        </div>
                                    </a>

                                    <a href="{{ route('admin.categories.index') }}"
                                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.categories.*') ? 'bg-orange-50 text-orange-700 font-bold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <x-icons.tag class="w-4 h-4 {{ request()->routeIs('admin.categories.*') ? 'text-[#D1410C]' : 'text-slate-400' }}" />
                                        <span>{{ __('Quản lý chuyên mục') }}</span>
                                    </a>

                                    <a href="{{ route('admin.users.index') }}"
                                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.users.*') ? 'bg-orange-50 text-orange-700 font-bold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <x-icons.users class="w-4 h-4 {{ request()->routeIs('admin.users.*') ? 'text-[#D1410C]' : 'text-slate-400' }}" />
                                        <span>{{ __('Người dùng') }}</span>
                                    </a>

                                    <a href="{{ route('admin.payments.index') }}"
                                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.payments.*') ? 'bg-orange-50 text-orange-700 font-bold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <x-icons.ticket class="w-4 h-4 {{ request()->routeIs('admin.payments.*') ? 'text-[#D1410C]' : 'text-slate-400' }}" />
                                        <span>{{ __('Thanh toán') }}</span>
                                    </a>
                                </nav>
                            </div>

                            <!-- Group: VẬN HÀNH & CHECK-IN -->
                            <div>
                                <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-2">{{ __('Vận hành') }}</p>
                                <nav class="space-y-1">
                                    <a href="{{ route('admin.checkin.index') }}"
                                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition {{ request()->routeIs('admin.checkin.*') ? 'bg-orange-50 text-orange-700 font-bold shadow-xs' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <x-icons.qr-code class="w-4 h-4 {{ request()->routeIs('admin.checkin.*') ? 'text-[#D1410C]' : 'text-slate-400' }}" />
                                        <span>{{ __('Quét QR Check-in') }}</span>
                                    </a>
                                </nav>
                            </div>

                            <!-- Group: KHÁM PHÁ -->
                            <div>
                                <p class="px-3 text-[10px] font-extrabold uppercase tracking-widest text-slate-400 mb-2">{{ __('Cổng sự kiện') }}</p>
                                <nav class="space-y-1">
                                    <a href="{{ route('home') }}"
                                       class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-900 transition">
                                        <x-icons.sparkles class="w-4 h-4 text-slate-400" />
                                        <span>{{ __('Xem trang khám phá') }}</span>
                                    </a>
                                </nav>
                            </div>
                        </div>
                    </div>

                    <!-- Sidebar Bottom: Red Logout Button -->
                    <div class="p-4 border-t border-slate-100">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white shadow-xs transition cursor-pointer">
                                <i class="bi bi-box-arrow-right text-sm" aria-hidden="true"></i>
                                <span>{{ __('Đăng xuất') }}</span>
                            </button>
                        </form>
                    </div>
                </aside>

                <!-- Right Main Content Container -->
                <div class="flex-1 flex flex-col min-w-0">
                    
                    <!-- Topbar -->
                    <header class="bg-white/90 backdrop-blur-md border-b border-slate-200/80 h-16 flex items-center justify-between px-4 sm:px-6 lg:px-8 sticky top-0 z-30">
                        <div class="flex items-center gap-4">
                            <!-- Mobile Toggle -->
                            <button @click="sidebarOpen = true" class="md:hidden p-2 rounded-xl text-slate-500 hover:bg-slate-100 transition cursor-pointer">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                            </button>

                            <div class="text-xs text-slate-500 font-medium hidden sm:block">
                                <span class="text-slate-400">Admin</span> / <span class="font-bold text-slate-800">{{ __('Trung tâm điều hành') }}</span>
                            </div>

                            <div class="hidden lg:flex items-center gap-2 pl-4 border-l border-slate-200 text-xs text-slate-500">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>{{ __('Hệ thống trực tuyến') }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <!-- Language Switcher (VI | EN) -->
                            <div class="inline-flex items-center bg-slate-100 border border-slate-200/80 rounded-xl p-1" role="group" aria-label="Language switcher">
                                <a href="{{ route('locale.switch', 'vi') }}"
                                   class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ app()->getLocale() === 'vi' ? 'bg-[#D1410C] text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                                    VI
                                </a>
                                <a href="{{ route('locale.switch', 'en') }}"
                                   class="px-2.5 py-1 rounded-lg text-[11px] font-bold transition {{ app()->getLocale() === 'en' ? 'bg-[#D1410C] text-white shadow-2xs' : 'text-slate-500 hover:text-slate-800' }}">
                                    EN
                                </a>
                            </div>

                            <!-- Header User Profile & Popup Dropdown -->
                            <div x-data="{ userPopupOpen: false }" class="relative" @click.outside="userPopupOpen = false">
                                <button type="button"
                                        @click="userPopupOpen = !userPopupOpen"
                                        class="flex items-center gap-2.5 p-1.5 pr-3 rounded-xl border border-slate-200/80 bg-white hover:bg-slate-50 transition cursor-pointer">
                                    <div class="w-8 h-8 rounded-lg bg-[#D1410C] text-white font-bold text-xs flex items-center justify-center relative shrink-0">
                                        {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 ring-2 ring-white absolute -bottom-0.5 -right-0.5"></span>
                                    </div>
                                    <div class="hidden md:block text-left min-w-0">
                                        <p class="text-xs font-bold text-slate-900 leading-tight truncate max-w-[120px]">{{ Auth::user()->name }}</p>
                                        <p class="text-[10px] text-slate-400 leading-tight">{{ __('Quản trị viên') }}</p>
                                    </div>
                                    <i class="bi bi-chevron-down text-[11px] text-slate-400 transition-transform duration-200"
                                       :class="{ 'rotate-180': userPopupOpen }"
                                       aria-hidden="true"></i>
                                </button>

                                <!-- Popup Menu -->
                                <div x-show="userPopupOpen"
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                                     x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                                     x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                                     style="display: none;"
                                     class="absolute right-0 mt-2 w-60 bg-white rounded-2xl border border-slate-200 shadow-lg py-2 z-50">

                                    <div class="px-4 py-2.5 border-b border-slate-100">
                                        <div class="flex items-center justify-between gap-2">
                                            <p class="text-xs font-bold text-slate-900 truncate">{{ Auth::user()->name }}</p>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-orange-50 text-[#D1410C] border border-orange-200 shrink-0">
                                                Admin
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 truncate mt-0.5">{{ Auth::user()->email }}</p>
                                    </div>

                                    <div class="py-1">
                                        <a href="{{ route('profile.edit') }}"
                                           class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#D1410C] transition">
                                            <i class="bi bi-person-gear text-sm text-slate-400" aria-hidden="true"></i>
                                            <span>{{ __('Hồ sơ tài khoản') }}</span>
                                        </a>
                                        <a href="{{ route('home') }}"
                                           class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:text-[#D1410C] transition">
                                            <i class="bi bi-globe2 text-sm text-slate-400" aria-hidden="true"></i>
                                            <span>{{ __('Xem trang khám phá') }}</span>
                                        </a>
                                    </div>

                                    <div class="px-2 pt-1.5 border-t border-slate-100">
                                        <form method="POST" action="{{ route('logout') }}">
                                            @csrf
                                            <button type="submit"
                                                    class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                                <i class="bi bi-box-arrow-right text-sm" aria-hidden="true"></i>
                                                <span>{{ __('Đăng xuất') }}</span>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </header>

                    <!-- Main Slot -->
                    <main class="flex-1">
                        {{ $slot }}
                    </main>

                </div>

            </div>

        @else
            <!-- ================= USER / GUEST APP LAYOUT ================= -->
            <div class="min-h-screen bg-slate-50">
                @include('layouts.navigation')

                @isset($header)
                    <header class="bg-white border-b border-slate-200/80">
                        <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main>
                    {{ $slot }}
                </main>
            </div>
        @endif
    </body>
</html>
