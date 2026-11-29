@extends('ad::layouts.portal')

@section('title', $editingCampaign ? __('ads::ads.resubmit') : __('ads::ads.create_campaign'))

@section('content')
@php
    $isEdit = $editingCampaign !== null;
    $creative = $editingCampaign?->creatives->first();
    $actionUrl = $isEdit ? route('ads.campaigns.resubmit', $editingCampaign) : route('ads.campaigns.store');
@endphp

<div class="ads-grid ads-grid-main">
    <div class="ads-card">
        <h1 style="margin-top:0; font-size:20px;">{{ $isEdit ? __('ads::ads.resubmit') : __('ads::ads.create_campaign') }}</h1>
        <form method="POST" action="{{ $actionUrl }}" enctype="multipart/form-data" id="ads-campaign-form">
            @csrf

            @if (!$isEdit)
                <div class="ads-grid ads-grid-2">
                    <div class="ads-field">
                        <label class="ads-label">{{ __('ads::ads.category') }}</label>
                        <select name="category" class="ads-select" required>
                            @foreach ($categories as $catKey => $catLabel)
                                <option value="{{ $catKey }}" @selected(old('category') === $catKey)>{{ $catLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="ads-field">
                        <label class="ads-label">Reg. / Batch No. (Required for Fertiliser/Pesticide)</label>
                        <input type="text" name="category_registration_no" class="ads-input" maxlength="100" value="{{ old('category_registration_no') }}" placeholder="e.g. DOA-REG-2026-01">
                    </div>
                </div>

                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.slot_selection') }}</label>
                    <div class="ads-grid ads-grid-2" style="gap:8px;">
                        @foreach ($slots as $slot)
                            <label style="display:flex; align-items:flex-start; gap:8px; padding:10px; border:1px solid var(--ads-border); border-radius:10px; cursor:pointer; background:var(--ads-bg);">
                                <input type="checkbox" name="slot_ids[]" value="{{ $slot->id }}" class="ads-quote-trigger"
                                       @checked(in_array($slot->id, (array) old('slot_ids', [$slots->first()?->id])))>
                                <span style="font-size:13px;">
                                    <strong>{{ $slot->labelForLocale() }}</strong><br>
                                    <span style="color:var(--ads-muted); font-size:12px;">
                                        {{ $slot->format }} ({{ $slot->width }}x{{ $slot->height }}) &middot; Rs. {{ number_format((float) $slot->price_day_rs, 0) }}/day
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="ads-grid ads-grid-2">
                    <div class="ads-field">
                        <label class="ads-label">{{ __('ads::ads.start_date') }}</label>
                        <input type="date" name="starts_at" id="ads-starts-at" class="ads-input ads-quote-trigger" required value="{{ old('starts_at', now()->format('Y-m-d')) }}">
                    </div>
                    <div class="ads-field">
                        <label class="ads-label">{{ __('ads::ads.end_date') }}</label>
                        <input type="date" name="ends_at" id="ads-ends-at" class="ads-input ads-quote-trigger" required value="{{ old('ends_at', now()->addDays(7)->format('Y-m-d')) }}">
                    </div>
                </div>
            @endif

            <h3 style="margin:14px 0 8px; font-size:15px;">{{ __('ads::ads.creative_details') }}</h3>
            <div class="ads-field">
                <label class="ads-label">Title (English) *</label>
                <input type="text" name="title_en" id="ads-title-en" class="ads-input ads-preview-input" required maxlength="120" value="{{ old('title_en', $creative?->title_en) }}">
            </div>
            <div class="ads-grid ads-grid-2">
                <div class="ads-field">
                    <label class="ads-label">Title (සිංහල)</label>
                    <input type="text" name="title_si" id="ads-title-si" class="ads-input" maxlength="120" value="{{ old('title_si', $creative?->title_si) }}">
                </div>
                <div class="ads-field">
                    <label class="ads-label">Title (தமிழ்)</label>
                    <input type="text" name="title_ta" id="ads-title-ta" class="ads-input" maxlength="120" value="{{ old('title_ta', $creative?->title_ta) }}">
                </div>
            </div>

            <div class="ads-field">
                <label class="ads-label">Description (English)</label>
                <textarea name="body_en" id="ads-body-en" class="ads-textarea ads-preview-input" rows="2" maxlength="280">{{ old('body_en', $creative?->body_en) }}</textarea>
            </div>
            <div class="ads-grid ads-grid-2">
                <div class="ads-field">
                    <label class="ads-label">Description (සිංහල)</label>
                    <textarea name="body_si" class="ads-textarea" rows="2" maxlength="280">{{ old('body_si', $creative?->body_si) }}</textarea>
                </div>
                <div class="ads-field">
                    <label class="ads-label">Description (தமிழ்)</label>
                    <textarea name="body_ta" class="ads-textarea" rows="2" maxlength="280">{{ old('body_ta', $creative?->body_ta) }}</textarea>
                </div>
            </div>

            <div class="ads-grid ads-grid-2">
                <div class="ads-field">
                    <label class="ads-label">{{ __('ads::ads.cta_type') }}</label>
                    <select name="cta_type" class="ads-select">
                        <option value="link" @selected(old('cta_type', $creative?->cta_type) === 'link')>Website URL (HTTPS)</option>
                        <option value="whatsapp" @selected(old('cta_type', $creative?->cta_type) === 'whatsapp')>WhatsApp Link</option>
                        <option value="call" @selected(old('cta_type', $creative?->cta_type) === 'call')>Phone Call (tel:)</option>
                    </select>
                </div>
                <div class="ads-field">
                    <label class="ads-label">Button Label (EN)</label>
                    <input type="text" name="cta_label_en" id="ads-cta-en" class="ads-input ads-preview-input" maxlength="40" value="{{ old('cta_label_en', $creative?->cta_label_en ?? 'Learn More') }}">
                </div>
            </div>

            <div class="ads-field">
                <label class="ads-label">{{ __('ads::ads.target_url') }}</label>
                <input type="text" name="target_url" class="ads-input" required placeholder="https://example.lk/offer or tel:+94771234567" value="{{ old('target_url', $creative?->target_url) }}">
            </div>

            <div class="ads-field">
                <label class="ads-label">{{ __('ads::ads.image_upload') }} {{ $isEdit ? '(optional on edit)' : '*' }}</label>
                <input type="file" name="image" id="ads-image-input" class="ads-input" accept="image/jpeg,image/png,image/webp" {{ $isEdit ? '' : 'required' }}>
            </div>

            @if (!$isEdit)
                <h3 style="margin:14px 0 8px; font-size:15px;">{{ __('ads::ads.targeting') }}</h3>
                <div class="ads-grid ads-grid-2">
                    @if ($targetingFlags['district'])
                        <div class="ads-field">
                            <label class="ads-label">Districts (Hold Ctrl for multiple)</label>
                            <select name="districts[]" multiple class="ads-select ads-quote-trigger" size="4">
                                @foreach ($districts as $dist)
                                    <option value="{{ $dist }}">{{ $dist }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if ($targetingFlags['crop'])
                        <div class="ads-field">
                            <label class="ads-label">Crops (Hold Ctrl for multiple)</label>
                            <select name="crops[]" multiple class="ads-select ads-quote-trigger" size="4">
                                @foreach ($crops as $crop)
                                    <option value="{{ $crop }}">{{ $crop }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
                <div class="ads-grid ads-grid-2">
                    @if ($targetingFlags['role'])
                        <div class="ads-field">
                            <label class="ads-label">User Roles</label>
                            <select name="user_roles[]" multiple class="ads-select ads-quote-trigger" size="2">
                                <option value="farmer">Farmer</option>
                                <option value="buyer">Buyer</option>
                            </select>
                        </div>
                    @endif
                    @if ($targetingFlags['language'])
                        <div class="ads-field">
                            <label class="ads-label">Languages</label>
                            <select name="languages[]" multiple class="ads-select ads-quote-trigger" size="3">
                                <option value="si">Sinhala (si)</option>
                                <option value="en">English (en)</option>
                                <option value="ta">Tamil (ta)</option>
                            </select>
                        </div>
                    @endif
                </div>

                <div class="ads-field" style="padding:12px; border-radius:10px; background:var(--ads-soft);">
                    @if ($policy)
                        <p style="font-size:12px; color:var(--ads-muted); margin:0 0 8px;">{{ $policy->terms_body_en }}</p>
                    @endif
                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600;">
                        <input type="checkbox" name="policy_accepted" value="1" required>
                        <span>{{ __('ads::ads.accept_policy') }}</span>
                    </label>
                </div>
            @endif

            <button type="submit" class="ads-btn ads-btn-primary" style="width:100%; margin-top:8px;">
                {{ $isEdit ? __('ads::ads.resubmit') : __('ads::ads.submit_campaign') }}
            </button>
        </form>
    </div>

    <div>
        <div class="ads-card" style="position:sticky; top:76px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:6px;">
                <h2 style="margin:0; font-size:16px;">{{ __('ads::ads.live_preview') }}</h2>
                <div style="display:flex; gap:4px;">
                    <button type="button" id="pv-btn-desktop" class="ads-btn ads-btn-sm ads-btn-primary">{{ __('ads::ads.preview_desktop') }}</button>
                    <button type="button" id="pv-btn-mobile" class="ads-btn ads-btn-sm">{{ __('ads::ads.preview_mobile') }}</button>
                    <button type="button" id="pv-btn-light" class="ads-btn ads-btn-sm ads-btn-primary">{{ __('ads::ads.preview_light') }}</button>
                    <button type="button" id="pv-btn-dark" class="ads-btn ads-btn-sm">{{ __('ads::ads.preview_dark') }}</button>
                </div>
            </div>

            <div id="pv-frame" style="width:100%; margin:0 auto 14px; border:1px solid var(--ads-border); border-radius:12px; overflow:hidden; background:#ffffff; color:#111827;">
                <div style="padding:6px 10px; border-bottom:1px solid rgba(128,128,128,0.16); font-size:10px; font-weight:700; text-transform:uppercase; color:#15803d;">
                    {{ __('ads::ads.ad_label') }}
                </div>
                <img id="pv-img" src="{{ $creative?->imageUrl() ?? '' }}" alt="Ad Preview" style="width:100%; max-height:170px; object-fit:cover; display:{{ $creative?->imageUrl() ? 'block' : 'none' }};">
                <div style="padding:12px; display:flex; align-items:center; justify-content:space-between; gap:10px;">
                    <div style="min-width:0;">
                        <div id="pv-title" style="font-weight:700; font-size:14px;">{{ $creative?->title_en ?: 'Your Product Headline' }}</div>
                        <div id="pv-body" style="font-size:12px; opacity:0.8; margin-top:2px;">{{ $creative?->body_en ?: 'Short offer details for Sri Lankan farmers and buyers.' }}</div>
                    </div>
                    <span id="pv-cta" style="padding:6px 12px; border-radius:8px; background:#15803d; color:#fff; font-size:12px; font-weight:700; white-space:nowrap;">{{ $creative?->cta_label_en ?: 'Learn More' }}</span>
                </div>
            </div>

            @if (!$isEdit)
                <div style="border-top:1px solid var(--ads-border); padding-top:12px;">
                    <h3 style="margin:0 0 8px; font-size:15px;">{{ __('ads::ads.schedule_budget') }}</h3>
                    <div style="font-size:13px; display:flex; flex-direction:column; gap:6px;">
                        <div style="display:flex; justify-content:space-between;"><span>{{ __('ads::ads.subtotal') }}</span><strong id="qt-sub">Rs. 0.00</strong></div>
                        <div style="display:flex; justify-content:space-between;"><span>{{ __('ads::ads.discount') }}</span><strong id="qt-disc">Rs. 0.00</strong></div>
                        <div style="display:flex; justify-content:space-between;"><span>{{ __('ads::ads.vat') }}</span><strong id="qt-vat">Rs. 0.00</strong></div>
                        <div style="display:flex; justify-content:space-between; font-size:16px; border-top:1px solid var(--ads-border); padding-top:6px;">
                            <strong>{{ __('ads::ads.total_payable') }}</strong>
                            <strong id="qt-tot" style="color:#15803d;">Rs. 0.00</strong>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script nonce="{{ $csp_nonce ?? '' }}">
    (function () {
        var pvTitle = document.getElementById('pv-title');
        var pvBody = document.getElementById('pv-body');
        var pvCta = document.getElementById('pv-cta');
        var pvImg = document.getElementById('pv-img');
        var pvFrame = document.getElementById('pv-frame');

        document.querySelectorAll('.ads-preview-input').forEach(function (el) {
            el.addEventListener('input', function () {
                if (el.id === 'ads-title-en') pvTitle.textContent = el.value || 'Your Product Headline';
                if (el.id === 'ads-body-en') pvBody.textContent = el.value || 'Short offer details for Sri Lankan farmers and buyers.';
                if (el.id === 'ads-cta-en') pvCta.textContent = el.value || 'Learn More';
            });
        });

        var imgInput = document.getElementById('ads-image-input');
        if (imgInput) {
            imgInput.addEventListener('change', function () {
                if (imgInput.files && imgInput.files[0]) {
                    var reader = new FileReader();
                    reader.onload = function (ev) {
                        pvImg.src = ev.target.result;
                        pvImg.style.display = 'block';
                    };
                    reader.readAsDataURL(imgInput.files[0]);
                }
            });
        }

        document.getElementById('pv-btn-mobile').addEventListener('click', function () { pvFrame.style.maxWidth = '320px'; });
        document.getElementById('pv-btn-desktop').addEventListener('click', function () { pvFrame.style.maxWidth = '100%'; });
        document.getElementById('pv-btn-light').addEventListener('click', function () { pvFrame.style.background = '#ffffff'; pvFrame.style.color = '#111827'; });
        document.getElementById('pv-btn-dark').addEventListener('click', function () { pvFrame.style.background = '#16201a'; pvFrame.style.color = '#f3f4f6'; });

        function refreshQuote() {
            var form = document.getElementById('ads-campaign-form');
            if (!form || !document.getElementById('qt-tot')) return;
            var slotIds = Array.from(form.querySelectorAll('input[name="slot_ids[]"]:checked')).map(function (c) { return c.value; });
            var startsAt = document.getElementById('ads-starts-at')?.value;
            var endsAt = document.getElementById('ads-ends-at')?.value;
            if (!slotIds.length || !startsAt || !endsAt) return;

            var selectValues = function (name) {
                var sel = form.querySelector('select[name="' + name + '"]');
                if (!sel) return [];
                return Array.from(sel.selectedOptions).map(function (o) { return o.value; });
            };

            fetch('{{ route('ads.campaigns.quote') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({
                    slot_ids: slotIds,
                    starts_at: startsAt,
                    ends_at: endsAt,
                    districts: selectValues('districts[]'),
                    crops: selectValues('crops[]'),
                    user_roles: selectValues('user_roles[]'),
                    languages: selectValues('languages[]')
                })
            })
            .then(function (r) { return r.json(); })
            .then(function (q) {
                if (typeof q.total_rs === 'undefined') return;
                document.getElementById('qt-sub').textContent = 'Rs. ' + Number(q.subtotal_rs).toFixed(2);
                document.getElementById('qt-disc').textContent = '- Rs. ' + Number(q.discount_rs).toFixed(2);
                document.getElementById('qt-vat').textContent = 'Rs. ' + Number(q.vat_rs).toFixed(2);
                document.getElementById('qt-tot').textContent = 'Rs. ' + Number(q.total_rs).toFixed(2);
            })
            .catch(function () {});
        }

        document.querySelectorAll('.ads-quote-trigger').forEach(function (el) {
            el.addEventListener('change', refreshQuote);
        });
        refreshQuote();
    })();
</script>
@endsection
