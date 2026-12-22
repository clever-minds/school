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
    $schoolName = trim($settings['school_name'] ?? '');
    $schoolAddress = trim($settings['school_address'] ?? '');
    $descriptionHtml = $user['description'] ?? '';
    $hasInlineAddress = str_contains(strtolower($descriptionHtml), 'address:-');
    $hasInlineSignature = str_contains($descriptionHtml, 'lc-sig-img');
    $showFallbackSignature = !$hasInlineSignature && in_array('signature', $fields) && !empty($settings['signature']);
    $showLogo = !empty($settings['horizontal_logo']) && (!$hasBg || in_array('school_logo', $fields));
    $showSchoolNameBand = $schoolName !== '' && (!$hasBg || in_array('school_name', $fields));
@endphp

<div class="lc-sheet">
    @if ($hasBg)
        <img src="{{ $certificateTemplate->background_image }}" class="lc-bg-img" alt="">
        @if ($showSchoolNameBand)
            <div class="lc-school-band">{{ strtoupper($schoolName) }}</div>
        @endif
    @else
        {{-- Top blue & green wave letterhead matching uploaded PDF --}}
        <svg class="lc-wave-top" viewBox="0 0 794 90" preserveAspectRatio="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M0,0 L794,0 L794,30 C640,34 500,36 330,36 C190,36 90,34 0,38 Z" fill="#00a2e2"/>
            <path d="M220,35 C370,38 520,56 710,36 C745,32 775,28 794,25 L794,36 C755,44 680,58 550,60 C410,62 310,48 220,35 Z" fill="#18a6df"/>
            <path d="M120,44 C260,72 470,74 715,48 C748,44 776,39 794,34 L794,45 C740,60 540,86 330,82 C230,80 165,62 120,44 Z" fill="#8dc63f"/>
        </svg>

        @if ($showSchoolNameBand)
            <div class="lc-school-band">{{ strtoupper($schoolName) }}</div>
        @endif

        {{-- Bottom green bar matching uploaded PDF --}}
        <div class="lc-bottom-bar"></div>
    @endif

    @if ($showFallbackSignature)
        <img src="{{ $settings['signature'] }}" {!! $style['signature'] ?? '' !!} alt="Signature" class="lc-fallback-sig">
    @endif

    <div class="lc-content">
        {{-- Header row: logo (if present) | underlined title | REG. NO --}}
        <div class="lc-header {{ $hasBg ? 'lc-header-with-bg' : 'lc-header-generated' }}">
            @if ($showLogo)
                <div class="lc-logo-wrap">
                    <img src="{{ $settings['horizontal_logo'] }}" alt="School Logo" class="lc-logo-img">
                </div>
            @endif

            <div class="lc-title-wrap">
                <span class="lc-title">{{ strtoupper($displayTitle) }}</span>
            </div>

            @if ($regNo !== '')
                <div class="lc-reg-wrap">
                    <span class="lc-reg-no">{{ strtoupper($regNo) }}</span>
                </div>
            @elseif ($showLogo)
                <div class="lc-logo-spacer"></div>
            @endif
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
