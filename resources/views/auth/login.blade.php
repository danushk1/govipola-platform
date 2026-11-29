@extends('layouts.app')

@php $isEn = app()->getLocale() === 'en'; @endphp

@section('title', __('auth.login_title'))

@section('content')
<div class="min-h-[75vh] flex items-center justify-center px-4 py-12">
    <div class="w-full max-w-md">
        <!-- Brand Header -->
        <div class="text-center mb-8">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-primary-700 text-white font-extrabold text-2xl shadow-lg mb-3">
                ගො
            </span>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">
                {{ __('auth.login_title') }}
            </h1>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 mt-1">
                {{ __('common.tagline') }}
            </p>
        </div>

        <!-- Login Card -->
        <div class="glass-card shadow-lg">
            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf

                <!-- Phone Number -->
                <div>
                    <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300 mb-1.5">
                        {{ $isEn ? 'Mobile Number' : 'දුරකථන අංකය' }}
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-gray-400 text-sm font-semibold">
                            🇱🇰
                        </span>
                        <input id="phone" 
                               name="phone" 
                               type="tel" 
                               placeholder="0771234567" 
                               value="{{ old('phone') }}" 
                               required 
                               autocomplete="tel" 
                               class="input-field pl-10 @error('phone') border-red-500 ring-1 ring-red-500 @enderror">
                    </div>
                    @error('phone')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Password -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                            {{ $isEn ? 'Password' : 'මුරපදය' }}
                        </label>
                    </div>
                    <input id="password" 
                           name="password" 
                           type="password" 
                           required 
                           autocomplete="current-password" 
                           class="input-field @error('password') border-red-500 ring-1 ring-red-500 @enderror">
                    @error('password')
                        <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Remember Me -->
                <div class="flex items-center justify-between text-xs">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-gray-300 text-primary-700 focus:ring-primary-600 w-4 h-4">
                        <span class="text-gray-600 dark:text-gray-400">{{ $isEn ? 'Remember me' : 'මතක තබාගන්න' }}</span>
                    </label>
                </div>

                <!-- Submit Button (44px min height) -->
                <button type="submit" class="w-full btn-primary text-sm py-3">
                    {{ __('auth.login_title') }}
                </button>
            </form>

            <!-- Registration Prompt -->
            <div class="mt-6 pt-5 border-t border-gray-100 dark:border-gray-800 text-center text-xs text-gray-600 dark:text-gray-400">
                <span>{{ $isEn ? "Don't have an account?" : 'ගිණුමක් නොමැතිද?' }}</span>
                <a href="{{ route('register') }}" class="font-bold text-primary-700 dark:text-gold-400 hover:underline ml-1">
                    {{ __('auth.register_title') }}
                </a>
            </div>
        </div>

        <!-- Privacy & Protection Footnote -->
        <div class="mt-6 text-center text-[11px] text-gray-500 dark:text-gray-400">
            <p>🔒 {{ $isEn ? 'Your data is encrypted and protected under the Sri Lanka Personal Data Protection Act No. 9 of 2022.' : 'ශ්‍රී ලංකා පෞද්ගලික දත්ත ආරක්ෂණ පනත යටතේ ඔබගේ දත්ත සංකේතනය කර සුරක්ෂිත කර ඇත.' }}</p>
        </div>
    </div>
</div>
@endsection
