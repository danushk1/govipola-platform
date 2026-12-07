@extends('layouts.app')

@php
    $locale = app()->getLocale();
    $isEn = $locale === 'en';
    $currency = \App\Support\LocaleHelper::currency($locale);
    $initVertical = old('vertical', $initialVertical ?? 'produce') === 'vehicles' ? 'vehicles' : 'produce';
@endphp

@section('title', $isEn ? 'Post New Listing | Govipola' : 'නව දැන්වීමක් පළකරන්න | Govipola')

@section('content')
<x-sidebar-shell role="farmer">
<div class="space-y-6">
    {{-- Header --}}
    <div class="flex items-center justify-between border-b border-soil-200 pb-5 dark:border-soil-800">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('farmer.dashboard') }}" class="text-xs font-semibold text-harvest-600 dark:text-harvest-400 hover:underline">
                    ← {{ $isEn ? 'Back to Seller Desk' : 'විකුණුම් පුවරුවට (Seller Desk)' }}
                </a>
            </div>
            <h1 class="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-soil-900 dark:text-white">
                {{ $isEn ? 'Post a New Listing' : 'නව දැන්වීමක් පළකරන්න' }}
            </h1>
            <p class="mt-1 text-xs sm:text-sm text-soil-600 dark:text-mist-300">
                {{ $isEn ? 'Free Slots:' : 'නොමිලේ දැන්වීම්:' }} <strong class="text-soil-900 dark:text-white">{{ min($openCount, $freeSlotsMax) }}/{{ $freeSlotsMax }}</strong> · {{ $isEn ? 'Extra Slots:' : 'අමතර Slots:' }} <strong class="text-harvest-600 dark:text-harvest-400">{{ $extraSlots }}</strong>
            </p>
        </div>
        <div class="text-right hidden sm:block">
            <span class="rounded-full bg-soil-100 dark:bg-soil-800 px-3 py-1 text-xs font-mono font-bold text-soil-700 dark:text-mist-200">
                🪙 {{ auth()->user()->pointsBalance() }} {{ __('points.label') }}
            </span>
        </div>
    </div>

    {{-- Slot Warnings --}}
    @if($needsExtraSlot)
        <div class="mt-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 sm:p-5 dark:border-amber-900/60 dark:bg-amber-950/40">
            <div class="flex items-start gap-3">
                <span class="text-xl">⚠️</span>
                <div>
                    <h3 class="font-display text-sm font-bold text-amber-900 dark:text-amber-200">
                        {{ $isEn ? '2 Free Active Listing Limit Reached' : 'නොමිලේ හිමිවන දැන්වීම් 2 සීමාව ඉක්මවා ඇත' }}
                    </h3>
                    <p class="mt-1 text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                        @if($isEn)
                            You currently have {{ $openCount }} open listing(s). Publishing this listing will use
                            @if($extraSlots >= 1)
                                <strong>1 Paid Extra Slot</strong> from your account.
                            @else
                                <strong>{{ $extraSlotCost }} Points (Rs. 200)</strong> from your balance.
                            @endif
                        @else
                            ඔබ දැනටමත් විවෘත දැන්වීම් {{ $openCount }} ක් පවත්වාගෙන යයි. මෙම දැන්වීම පළකිරීම සඳහා
                            @if($extraSlots >= 1)
                                ඔබ සතු <strong>ගෙවූ Slot 1 ක් (Paid Extra Slot)</strong> භාවිතා කරනු ඇත.
                            @else
                                ඔබගේ ශේෂයෙන් <strong>ලකුණු {{ $extraSlotCost }} (Points / රු. 200)</strong> ක් අයවනු ඇත.
                            @endif
                        @endif
                    </p>
                    @if(!$canProceed)
                        <div class="mt-3">
                            <a href="{{ route('points.index') }}" class="btn-primary !py-1.5 !px-4 !text-xs font-bold inline-block">
                                {{ __('points.buy_points') }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Create Listing Form (Supports Produce & Vehicles cleanly) --}}
    <form method="POST" action="{{ route('listings.store') }}" enctype="multipart/form-data"
          class="mt-6 space-y-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-soil-900/5 sm:p-8 dark:bg-soil-900/90 dark:ring-white/10"
          x-data="createListingForm({
              vertical: '{{ $initVertical }}',
              mode: '{{ old('selling_mode', 'partial_allowed') }}',
              totalKg: '{{ old('total_quantity_kg', '') }}',
              minKg: '{{ old('min_order_kg', '50') }}'
          })"
          @if($needsExtraSlot && $canProceed) @submit="if (!confirm('{{ $isEn ? "Publishing this listing uses 1 extra slot or {$extraSlotCost} Points. Continue?" : "මෙම දැන්වීම පළකිරීම මගින් අමතර slot එකක් හෝ ලකුණු {$extraSlotCost} (Points) වැයවේ. ඉදිරියට යාමට ඔබට විශ්වාසද?" }}')) $event.preventDefault()" @endif>
        @csrf
        <input type="hidden" name="vertical" :value="vertical">

        {{-- Listing Type Selector (Produce vs Vehicles) --}}
        <div class="rounded-2xl bg-soil-50 p-4 sm:p-5 dark:bg-soil-800/40 border border-soil-200 dark:border-soil-800">
            <label class="block text-xs font-bold uppercase tracking-wider text-soil-800 dark:text-mist-200 mb-3">
                {{ $isEn ? 'What are you listing?' : 'ඔබ පළකරන්නේ කුමන වර්ගයේ දැන්වීමක්ද?' }} <span class="text-red-500">*</span>
            </label>
            <div class="grid gap-3 sm:grid-cols-2">
                <button type="button" @click="setVertical('produce')"
                        :class="isProduce ? 'border-primary-700 bg-emerald-50/80 ring-2 ring-primary-700/20 dark:bg-emerald-950/40' : 'border-soil-200 bg-white dark:border-soil-700 dark:bg-soil-900'"
                        class="flex items-start gap-3 rounded-xl border p-4 text-left transition cursor-pointer">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-primary-700 dark:text-emerald-300">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v18m0-18c-3.5 0-6 2.5-6 6 0 2.5 1.8 4.6 6 5m0-11c3.5 0 6 2.5 6 6 0 2.5-1.8 4.6-6 5" />
                        </svg>
                    </span>
                    <div>
                        <div class="text-sm font-extrabold text-soil-900 dark:text-white">{{ __('home.produce_label') }}</div>
                        <div class="text-xs text-soil-600 dark:text-mist-300 mt-0.5">{{ $isEn ? 'Vegetables, fruits, paddy & harvests (per kg offers)' : 'එළවළු, පළතුරු, වී සහ අස්වනු (කිලෝ මිල)' }}</div>
                    </div>
                </button>

                <button type="button" @click="setVertical('vehicles')"
                        :class="isVehicle ? 'border-primary-700 bg-emerald-50/80 ring-2 ring-primary-700/20 dark:bg-emerald-950/40' : 'border-soil-200 bg-white dark:border-soil-700 dark:bg-soil-900'"
                        class="flex items-start gap-3 rounded-xl border p-4 text-left transition cursor-pointer">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                        </svg>
                    </span>
                    <div>
                        <div class="text-sm font-extrabold text-soil-900 dark:text-white">{{ __('home.vehicles_label') }}</div>
                        <div class="text-xs text-soil-600 dark:text-mist-300 mt-0.5">{{ $isEn ? 'Tractors, lorries, pickups & three-wheelers' : 'ට්‍රැක්ටර්, ලොරි, පිකප් රථ සහ ත්‍රීවීලර්' }}</div>
                    </div>
                </button>
            </div>
        </div>

        {{-- ==================== VEHICLE-SPECIFIC FIELDS ==================== --}}
        <div x-show="isVehicle" x-cloak class="space-y-6">
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Vehicle Category' : 'වාහන වර්ගය' }} <span class="text-red-500">*</span>
                    </label>
                    <select name="category_slug" class="input-field" :disabled="!isVehicle" :required="isVehicle">
                        @if(isset($vehicleCategories) && $vehicleCategories->isNotEmpty())
                            @foreach($vehicleCategories as $vCat)
                                <option value="{{ $vCat->slug }}" @selected(old('category_slug', 'tractors') === $vCat->slug)>
                                    {{ $vCat->localizedName(app()->getLocale()) }}
                                </option>
                            @endforeach
                        @else
                            <option value="tractors" @selected(old('category_slug', 'tractors') === 'tractors')>{{ __('home.cat_tractors') }}</option>
                            <option value="lorries" @selected(old('category_slug') === 'lorries')>{{ __('home.cat_lorries') }}</option>
                            <option value="pickups" @selected(old('category_slug') === 'pickups')>{{ __('home.cat_pickups') }}</option>
                            <option value="three-wheelers" @selected(old('category_slug') === 'three-wheelers')>{{ __('home.cat_three_wheelers') }}</option>
                            <option value="other-vehicles" @selected(old('category_slug') === 'other-vehicles')>{{ $isEn ? 'Other Vehicles' : 'වෙනත් වාහන' }}</option>
                        @endif
                    </select>
                    @error('category_slug') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Vehicle Title' : 'වාහනයේ මාතෘකාව (Title)' }} <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="title" value="{{ old('title') }}"
                           placeholder="{{ $isEn ? 'e.g. Kubota L4508 4WD Tractor' : 'උදා: Kubota L4508 4WD ට්‍රැක්ටරය' }}"
                           class="input-field" maxlength="150" :disabled="!isVehicle" :required="isVehicle">
                    @error('title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-6 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Asking Price (Rs.)' : 'අපේක්ෂිත මිල (රු.)' }} <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute left-3.5 top-3 text-xs font-bold text-soil-500">Rs.</span>
                        <input type="number" step="1000" min="1000" max="99999999" name="asking_price_rs"
                               value="{{ old('asking_price_rs') }}" placeholder="5800000"
                               class="input-field pl-10 font-mono font-bold" :disabled="!isVehicle" :required="isVehicle">
                    </div>
                    @error('asking_price_rs') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Manufacturing Year' : 'නිෂ්පාදිත වර්ෂය' }} <span class="text-red-500">*</span>
                    </label>
                    <input type="number" min="1960" max="{{ date('Y') + 1 }}" name="vehicle_specs[year]"
                           value="{{ old('vehicle_specs.year', 2019) }}" placeholder="2019"
                           class="input-field" :disabled="!isVehicle" :required="isVehicle">
                    @error('vehicle_specs.year') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Condition' : 'තත්ත්වය' }} <span class="text-red-500">*</span>
                    </label>
                    <select name="vehicle_specs[condition]" class="input-field" :disabled="!isVehicle" :required="isVehicle">
                        <option value="Registered used" @selected(old('vehicle_specs.condition') === 'Registered used')>{{ $isEn ? 'Registered used' : 'ලියාපදිංචි (Registered used)' }}</option>
                        <option value="Reconditioned" @selected(old('vehicle_specs.condition') === 'Reconditioned')>{{ $isEn ? 'Reconditioned' : 'ප්‍රතිසංස්කරණය කළ (Reconditioned)' }}</option>
                        <option value="First Owner" @selected(old('vehicle_specs.condition') === 'First Owner')>{{ $isEn ? 'First Owner' : 'පළමු අයිතිකරු (First Owner)' }}</option>
                        <option value="Mint" @selected(old('vehicle_specs.condition') === 'Mint')>{{ $isEn ? 'Mint Condition' : 'ඉතා හොඳ තත්ත්වයේ' }}</option>
                        <option value="Brand new" @selected(old('vehicle_specs.condition') === 'Brand new')>{{ $isEn ? 'Brand new' : 'අලුත්ම (Brand new)' }}</option>
                    </select>
                    @error('vehicle_specs.condition') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Detailed Specs Matching Vehicle Detail Card --}}
            <div class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-darkbg-900/50 p-4 sm:p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-soil-800 dark:text-mist-200">
                        {{ $isEn ? 'Vehicle Specifications' : 'වාහනයේ විස්තර (Specifications)' }}
                    </h3>
                    <label class="inline-flex items-center gap-2 text-xs font-bold text-soil-800 dark:text-white cursor-pointer">
                        <input type="checkbox" name="is_negotiable" value="1" @checked(old('is_negotiable', true))
                               :disabled="!isVehicle"
                               class="rounded border-gray-300 text-primary-700 focus:ring-primary-600">
                        <span>{{ __('home.negotiable') }}</span>
                    </label>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">{{ $isEn ? 'Brand' : 'සන්නාමය (Brand)' }}</label>
                        <input type="text" name="vehicle_specs[brand]" value="{{ old('vehicle_specs.brand') }}" placeholder="e.g. Kubota / Isuzu / Mahindra" class="input-field !text-sm" :disabled="!isVehicle">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">{{ $isEn ? 'Model' : 'මාදිලිය (Model)' }}</label>
                        <input type="text" name="vehicle_specs[model]" value="{{ old('vehicle_specs.model') }}" placeholder="e.g. L4508 / Elf 14.5ft" class="input-field !text-sm" :disabled="!isVehicle">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">{{ $isEn ? 'Horsepower / Engine CC' : 'එන්ජින් බලය (HP / CC)' }}</label>
                        <input type="text" name="vehicle_specs[horsepower]" value="{{ old('vehicle_specs.horsepower') }}" placeholder="e.g. 45 HP / 4,334 cc" class="input-field !text-sm" :disabled="!isVehicle">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">{{ $isEn ? 'Drive' : 'ධාවන පද්ධතිය (Drive)' }}</label>
                        <input type="text" name="vehicle_specs[drive]" value="{{ old('vehicle_specs.drive') }}" placeholder="e.g. 4WD / 2WD / Rear Wheel" class="input-field !text-sm" :disabled="!isVehicle">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">{{ $isEn ? 'Hours Used / Mileage' : 'ධාවනය (Hours / Mileage)' }}</label>
                        <input type="text" name="vehicle_specs[hours_or_mileage]" value="{{ old('vehicle_specs.hours_or_mileage') }}" placeholder="e.g. 1,850 hrs or 64,000 km" class="input-field !text-sm" :disabled="!isVehicle">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">{{ $isEn ? 'Implements / Body Type' : 'අමතර උපාංග / බඳ වර්ගය' }}</label>
                        <input type="text" name="vehicle_specs[implements]" value="{{ old('vehicle_specs.implements') }}" placeholder="e.g. Plough, trailer / Freezer box" class="input-field !text-sm" :disabled="!isVehicle">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">{{ $isEn ? 'Documents' : 'ලියකියවිලි (Documents)' }}</label>
                        <input type="text" name="vehicle_specs[documents]" value="{{ old('vehicle_specs.documents') }}" placeholder="e.g. CR book, revenue licence, insurance up to date" class="input-field !text-sm" :disabled="!isVehicle">
                    </div>
                </div>
            </div>
        </div>

        {{-- ==================== PRODUCE-SPECIFIC FIELDS ==================== --}}
        <div x-show="isProduce" class="space-y-6">
            {{-- Crop and Quality Grade --}}
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Crop Name' : 'භෝගයේ නම (Crop Name)' }} <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="crop_name" value="{{ old('crop_name') }}" list="crop_list"
                           placeholder="{{ $isEn ? 'e.g. Carrot, Tomato, Big Onion' : 'උදා: කැරට් (Carrot)' }}"
                           class="input-field" maxlength="100" :disabled="!isProduce" :required="isProduce">
                    <datalist id="crop_list">
                        @foreach($crops as $c)
                            <option value="{{ $isEn ? $c->name_en : $c->name_si }}">{{ $isEn ? $c->name_si : $c->name_en }} ({{ $c->category }})</option>
                        @endforeach
                    </datalist>
                    @error('crop_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Quality Grade' : 'තත්ත්ව ශ්‍රේණිය (Quality Grade)' }} <span class="text-red-500">*</span>
                    </label>
                    <select name="quality_grade" class="input-field" :disabled="!isProduce" :required="isProduce">
                        <option value="A" @selected(old('quality_grade', 'A') === 'A')>{{ $isEn ? 'Grade A — Premium / Export & Supermarket Grade' : 'Grade A — සුපිරි/අපනයන හෝ සුපිරි වෙළෙඳසැල් මට්ටම' }}</option>
                        <option value="B" @selected(old('quality_grade') === 'B')>{{ $isEn ? 'Grade B — Standard Wholesale Grade' : 'Grade B — සාමාන්‍ය වෙළඳපොළ ප්‍රමිතිය' }}</option>
                        <option value="C" @selected(old('quality_grade') === 'C')>{{ $isEn ? 'Grade C — Processing / Bulk Grade' : 'Grade C — සැකසුම් (Processing / Bulk) සඳහා' }}</option>
                    </select>
                    @error('quality_grade') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Selling Mode Selector --}}
            <div class="rounded-2xl bg-soil-50 p-5 dark:bg-soil-800/40 border border-soil-200 dark:border-soil-800">
                <label class="block text-xs font-bold uppercase tracking-wider text-soil-800 dark:text-mist-200 mb-3">
                    {{ $isEn ? 'Selling Mode' : 'විකිණුම් ක්‍රමය (Selling Mode)' }} <span class="text-red-500">*</span>
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                           :class="mode === 'full_only' ? 'border-harvest-500 bg-harvest-50/60 dark:bg-harvest-950/40' : 'border-soil-200 bg-white dark:border-soil-700 dark:bg-soil-900'">
                        <input type="radio" name="selling_mode" value="full_only" x-model="mode" @change="onModeChange()" :disabled="!isProduce" class="mt-1 text-harvest-600 focus:ring-harvest-500">
                        <div>
                            <span class="block text-sm font-bold text-soil-900 dark:text-white">{{ $isEn ? 'Full Lot Only' : 'සම්පූර්ණ තොගය පමණි (Full Lot Only)' }}</span>
                            <span class="mt-1 block text-xs text-soil-600 dark:text-mist-300">
                                {{ $isEn ? 'Buyers must submit an offer for the entire harvest quantity at once.' : 'ගැණුම්කරුවන් මුළු අස්වැන්නම එකවර මිලදී ගැනීමට මිල යෝජනා යොමු කළ යුතුය.' }}
                            </span>
                        </div>
                    </label>

                    <label class="relative flex cursor-pointer items-start gap-3 rounded-xl border p-4 transition"
                           :class="mode === 'partial_allowed' ? 'border-harvest-500 bg-harvest-50/60 dark:bg-harvest-950/40' : 'border-soil-200 bg-white dark:border-soil-700 dark:bg-soil-900'">
                        <input type="radio" name="selling_mode" value="partial_allowed" x-model="mode" @change="onModeChange()" :disabled="!isProduce" class="mt-1 text-harvest-600 focus:ring-harvest-500">
                        <div>
                            <span class="block text-sm font-bold text-soil-900 dark:text-white">{{ $isEn ? 'Partial Quantities OK' : 'කොටස් වශයෙන් මිල යෝජනා (Partial Quantities OK)' }}</span>
                            <span class="mt-1 block text-xs text-soil-600 dark:text-mist-300">
                                {{ $isEn ? 'Buyers can submit offers on partial quantities above your minimum order limit.' : 'අවම ඇණවුම් සීමාවට යටත්ව ගැණුම්කරුවන්ට තමන්ට අවශ්‍ය ප්‍රමාණයන් සඳහා වෙන වෙනම මිල යෝජනා යොමු කළ හැක.' }}
                            </span>
                        </div>
                    </label>
                </div>
                @error('selling_mode') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            {{-- Quantities --}}
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Total Harvest Quantity (kg)' : 'මුළු අස්වනු ප්‍රමාණය (Total Quantity in kg)' }} <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" step="0.01" min="1" max="1000000" name="total_quantity_kg"
                               x-model="totalKg" @input="onTotalChange()" class="input-field pr-12" placeholder="1500"
                               :disabled="!isProduce" :required="isProduce">
                        <span class="pointer-events-none absolute right-4 top-2.5 text-xs font-bold text-soil-500">kg</span>
                    </div>
                    @error('total_quantity_kg') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                        {{ $isEn ? 'Minimum Order (kg)' : 'අවම ඇණවුම් සීමාව (Minimum Order in kg)' }} <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" step="0.01" min="0.5" name="min_order_kg"
                               x-model="minKg" :readonly="mode === 'full_only'"
                               :class="mode === 'full_only' ? 'bg-soil-100 text-soil-500 dark:bg-soil-800' : ''"
                               class="input-field pr-12" placeholder="100" :disabled="!isProduce" :required="isProduce">
                        <span class="pointer-events-none absolute right-4 top-2.5 text-xs font-bold text-soil-500">kg</span>
                    </div>
                    <p class="mt-1 text-[11px] text-soil-500 dark:text-mist-400" x-show="mode === 'full_only'">
                        {{ $isEn ? 'Automatically locked to total quantity in Full Lot mode.' : 'සම්පූර්ණ තොග ක්‍රමයේදී අවම ඇණවුම මුළු ප්‍රමාණයට ස්වයංක්‍රීයව අගුළු වැටේ.' }}
                    </p>
                    @error('min_order_kg') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- ==================== COMMON LOCATION, DESCRIPTION & PHOTOS ==================== --}}
        <div class="grid gap-6 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                    {{ $isEn ? 'District' : 'දිස්ත්‍රික්කය (District)' }} <span class="text-red-500">*</span>
                </label>
                <select name="district" class="input-field" required>
                    <option value="">{{ $isEn ? 'Select District' : 'දිස්ත්‍රික්කය තෝරන්න' }}</option>
                    @foreach($districts as $d)
                        <option value="{{ $d->name_en }}" @selected(old('district', $farmer->district) === $d->name_en)>
                            {{ $isEn ? $d->name_en : "{$d->name_si} ({$d->name_en})" }}
                        </option>
                    @endforeach
                </select>
                @error('district') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                    {{ $isEn ? 'City / Location' : 'නගරය / ප්‍රදේශය (City / Location)' }} <span class="text-red-500">*</span>
                </label>
                <input type="text" name="city" value="{{ old('city', $farmer->city) }}" placeholder="{{ $isEn ? 'e.g. Kurunegala / Dambulla' : 'උදා: කුරුණෑගල / දඹුල්ල' }}" class="input-field" required maxlength="100">
                @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                {{ $isEn ? 'Description & Inspection / Loading Notes' : 'විස්තරය සහ අමතර සටහන් (Description & Notes)' }}
            </label>
            <textarea name="description" rows="3" class="input-field"
                      placeholder="{{ $isEn ? 'Condition details, viewing times, harvest date, packing or loading info...' : 'තත්ත්වය, පරීක්ෂා කළ හැකි වේලාවන් හෝ ප්‍රවාහන විස්තර සඳහන් කරන්න…' }}">{{ old('description') }}</textarea>
            @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                {{ $isEn ? 'Offers Close At (Optional)' : 'මිල යෝජනා අවසන් දිනය සහ වේලාව (Optional)' }}
            </label>
            <input type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="input-field">
            <p class="mt-1 text-[11px] text-soil-500 dark:text-mist-400">
                {{ $isEn ? 'Leave blank to keep open up to 7 days or until you close manually.' : 'හිස්ව තැබුවහොත් ඔබ අතින් අවසන් කරනතුරු හෝ පෙරනිමි දින 7ක් දක්වා විවෘතව පවතී.' }}
            </p>
            @error('ends_at') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div x-data="multiImagePreview()">
            <label class="block text-xs font-bold uppercase tracking-wider text-soil-700 dark:text-mist-200 mb-1">
                {{ $isEn ? 'Photos (1 to 5 images, JPEG/PNG/WebP, max 2MB each)' : 'ඡායාරූප (1 සිට 5 දක්වා, JPEG / PNG / WebP, උපරිම 2MB බැගින්)' }}
            </label>
            <div class="mt-2 flex justify-center rounded-2xl border-2 border-dashed border-soil-300 px-6 py-8 dark:border-soil-700 hover:border-harvest-500 transition">
                <div class="text-center">
                    <span class="text-3xl">📷</span>
                    <div class="mt-3 flex items-center justify-center text-xs leading-6 text-soil-600 dark:text-mist-300">
                        <label for="images" class="relative cursor-pointer font-bold text-harvest-600 dark:text-harvest-400 hover:underline">
                            <span>{{ $isEn ? 'Select up to 5 photos' : 'ඡායාරූප තෝරන්න (Select up to 5 photos)' }}</span>
                            <input id="images" name="images[]" type="file" multiple accept="image/jpeg,image/png,image/webp" class="sr-only" @change="onFiles($event)">
                        </label>
                    </div>
                    <p class="text-[11px] text-soil-500 dark:text-mist-400 mt-1">{{ $isEn ? 'EXIF metadata is stripped automatically and photos are optimized to WebP.' : 'පද්ධතිය මගින් රහස්‍යභාවය සුරැකීමට EXIF තොරතුරු ඉවත් කර වේගවත් WebP බවට හරවයි.' }}</p>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-5" x-show="previews.length > 0">
                <template x-for="(src, idx) in previews" :key="idx">
                    <div class="relative aspect-square overflow-hidden rounded-xl bg-soil-100 ring-1 ring-soil-900/10 dark:bg-soil-800">
                        <img :src="src" class="h-full w-full object-cover" alt="Preview">
                        <span class="absolute bottom-1 right-1 rounded bg-soil-900/80 px-1.5 py-0.5 text-[9px] font-bold text-white" x-text="'#' + (idx + 1)"></span>
                    </div>
                </template>
            </div>
            @error('images') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            @error('images.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="pt-4 border-t border-soil-200 dark:border-soil-800 flex items-center justify-between">
            <a href="{{ route('farmer.dashboard') }}" class="btn-secondary !py-2.5 !text-xs font-semibold">
                {{ $isEn ? 'Cancel' : 'අවලංගු කරන්න' }}
            </a>
            <button type="submit" class="btn-primary !py-3 !px-8 !text-sm font-bold cursor-pointer"
                    @if($needsExtraSlot && !$canProceed) disabled title="{{ $isEn ? 'Please purchase points first' : 'කරුණාකර ලකුණු මිලදී ගන්න' }}" @endif>
                <span x-text="isVehicle ? '{{ $isEn ? 'Publish Vehicle Listing' : 'වාහන දැන්වීම පළකරන්න' }}' : '{{ $isEn ? 'Publish Harvest Listing' : 'අස්වනු දැන්වීම පළකරන්න' }}'">
                    {{ $isEn ? 'Publish Listing' : 'දැන්වීම පළකරන්න' }}
                </span>
            </button>
        </div>
    </form>
</div>
</x-sidebar-shell>
@endsection
