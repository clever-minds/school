@php
    $rawTitle = trim($certificateTemplate->name ?? 'SCHOOL LEAVING CERTIFICATE');
    $regNo = '';
    $displayTitle = $rawTitle;

    if (preg_match('/\b(R?EG\.?\s*NO\.?\s*.+)$/i', $rawTitle, $matches)) {
        $regNoRaw = trim($matches[1]);
        $regNo = preg_replace('/^EG\.?\s*NO/i', 'REG. NO', $regNoRaw);
        $displayTitle = trim(str_replace($matches[1], '', $rawTitle));
    }

    if ($displayTitle === '') {
        $displayTitle = 'SCHOOL LEAVING CERTIFICATE';
    }

    $fields = is_array($certificateTemplate->fields) ? $certificateTemplate->fields : [];
    $rawBg = method_exists($certificateTemplate, 'getRawOriginal')
        ? $certificateTemplate->getRawOriginal('background_image')
        : '';
    $bgExists = !empty($certificateTemplate->background_image)
        && (empty($rawBg) || \Illuminate\Support\Facades\Storage::disk('public')->exists($rawBg));
    $hasBg = $bgExists;
    $schoolAddress = trim($settings['school_address'] ?? '');
    $descriptionHtml = $user['description'] ?? '';
    $hasInlineAddress = str_contains(strtolower($descriptionHtml), 'address:-');
    $hasInlineSignature = str_contains($descriptionHtml, 'lc-sig-img');
    $showFallbackSignature = !$hasInlineSignature && in_array('signature', $fields) && !empty($settings['signature']);
    $showLogoFallback = !$hasBg && !empty($settings['horizontal_logo']);
@endphp

<div class="lc-sheet">
    @if ($hasBg)
        <img src="{{ $certificateTemplate->background_image }}" class="lc-bg-img" alt="">
    @else
        {{-- Top blue & green wave letterhead matching reference format --}}
        <svg class="lc-wave-top" viewBox="0 0 794 72" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,0 L794,0 L794,20 C680,10 560,34 420,40 C280,46 150,24 0,48 Z" fill="#1e5fa8"/>
            <path d="M0,0 L794,0 L794,10 C670,2 540,24 410,30 C270,36 140,14 0,34 Z" fill="#2c7ec9" opacity="0.65"/>
            <path d="M0,48 C150,24 280,46 420,40 C560,34 680,10 794,20 L794,30 C680,20 560,44 420,50 C280,56 150,34 0,58 Z" fill="#82bc37"/>
        </svg>

        {{-- Bottom blue & green wave footer matching reference format --}}
        <svg class="lc-wave-bottom" viewBox="0 0 794 64" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,34 C200,12 410,44 794,22 L794,32 C410,54 200,22 0,44 Z" fill="#2c7ec9"/>
            <path d="M0,40 C200,18 410,50 794,28 L794,64 L0,64 Z" fill="#82bc37"/>
        </svg>
    @endif

    @if ($showFallbackSignature)
        <img src="{{ $settings['signature'] }}" {!! $style['signature'] ?? '' !!} alt="Signature" class="lc-fallback-sig">
    @endif

    <div class="lc-content">
        {{-- Header row: logo space | underlined title | REG. NO --}}
        <div class="lc-header {{ $hasBg ? 'lc-header-with-bg' : '' }}">
            @if ($showLogoFallback)
                <div class="lc-logo-wrap">
                    <img src="{{ $settings['horizontal_logo'] }}" alt="School Logo" class="lc-logo-img">
                </div>
            @endif

            <div class="lc-title-wrap">
                <span class="lc-title">{{ strtoupper($displayTitle) }}</span>
            </div>

            <div class="lc-reg-wrap">
                @if ($regNo !== '')
                    <span class="lc-reg-no">{{ strtoupper($regNo) }}</span>
                @endif
            </div>
        </div>

        {{-- Dynamic HTML content edited via Certificate Template (TinyMCE) --}}
        <div class="lc-body lc-dynamic-body">
            {!! $descriptionHtml !!}
        </div>
    </div>

    {{-- Bottom address bar (only if not already added in template content) --}}
    @if ($schoolAddress !== '' && !$hasInlineAddress)
        <div class="lc-address-bar">
            Address:- &nbsp;{{ $schoolAddress }}
        </div>
    @endif
</div>
