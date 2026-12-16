<?php

$photos = $listing['photos'] ?? [];
$propertyTypes = $labels['property_types'] ?? [];
$typeLabel = $propertyTypes[$listing['property_type']] ?? ucfirst((string) ($listing['property_type'] ?? ''));

$amenityLabels = [];
foreach (($labels['amenities_catalogue'] ?? []) as $group) {
    if (is_array($group)) {
        $amenityLabels += $group;
    }
}
$host = $listing['host'] ?? [];
$hostName = (string) (($host['company_name'] ?? '') ?: ($host['nickname'] ?? ''));

$bioMap  = $host['bio'] ?? null;
$hostBio = is_array($bioMap)
    ? (string) ($bioMap[\Contabai\Helper::currentLang()] ?? $bioMap['en'] ?? '')
    : (string) ($bioMap ?? '');

$hostAvatar = is_array($host['avatar'] ?? null)
    ? ($host['avatar']['256x256'] ?? $host['avatar']['original'] ?? '')
    : ($host['avatar'] ?? '');

$badgeIcons = ['trusted' => 'check-badge', 'founder' => 'rocket-launch'];
$hostBadges = [];
foreach ((array) ($host['badges'] ?? []) as $badgeKey) {
    $badgeLabel = $labels['badge'][$badgeKey] ?? '';
    if (is_string($badgeLabel) && $badgeLabel !== '') {
        $hostBadges[$badgeKey] = $badgeLabel;
    }
}

$reviews       = $listing['reviews'] ?? ['average' => null, 'count' => 0, 'recent' => []];
$reviewAverage = $reviews['average'] ?? null;
$reviewCount   = (int) ($reviews['count'] ?? 0);
$reviewRecent  = $reviews['recent'] ?? [];

$currency = $listing['currency'] ?? '';
$priceLabel = function () use ($listing, $currency) {
    $amount = number_format(((int) ($listing['from_price_cents'] ?? 0)) / 100, 2, '.', '');
    return ($currency ? $currency . ' ' : '') . $amount;
};

$formatHour = function ($hour) {
    return sprintf('%02d:00', (int) $hour);
};

$facts = array_filter([
    ['users', $listing['max_guests'] ?? null, __('guests', 'contabai')],
    ['home', $listing['bedrooms'] ?? null, __('bedrooms', 'contabai')],
    ['home-modern', $listing['bathrooms'] ?? null, __('bathrooms', 'contabai')],
    ['building-office-2', $listing['floors'] ?? null, __('floors', 'contabai')],
    ['squares-2x2', ! empty($listing['living_area_sqm']) ? $listing['living_area_sqm'] . ' m²' : null, __('living area', 'contabai')],
], function ($fact) {
    return $fact[1] !== null && $fact[1] !== '';
});

$crumbs = [
    ['label' => __('Home', 'contabai'), 'url' => home_url()],
];
if (! empty($listing['country'])) {
    $countryUrl = \Contabai\Controllers\LocationPagesController::permalink_for_key($listing['country']);
    $crumbs[] = ['label' => $listing['country_name'] ?? $listing['country'], 'url' => $countryUrl ?: null];
    if (! empty($listing['region'])) {
        $regionUrl = \Contabai\Controllers\LocationPagesController::permalink_for_key($listing['country'] . '/' . $listing['region']);
        $crumbs[] = ['label' => $listing['region_name'] ?? $listing['region'], 'url' => $regionUrl ?: null];
        if (! empty($listing['area'])) {
            $crumbs[] = ['label' => $listing['area_name'] ?? $listing['area'], 'url' => null];
        }
    }
}
$crumbs[] = ['label' => $listing['title'] ?? '', 'url' => null];
?>
<div class="mx-auto max-w-7xl px-4 py-8">
    <?php echo \Contabai\View::render('components.breadcrumb', ['crumbs' => $crumbs]); ?>

    <div class="mt-4 flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <?php if ($typeLabel !== ''): ?>
                <p class="mb-2 text-sm font-semibold uppercase tracking-[0.16em] contabai-listing-eyebrow-light"><?php echo esc_html($typeLabel); ?></p>
            <?php endif; ?>
            <h1 class="contabai-listing-title text-3xl font-semibold text-neutral-900 sm:text-4xl"><?php echo esc_html($listing['title'] ?? ''); ?></h1>
            <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-neutral-600">
                <span class="inline-flex items-start gap-1">
                    <?php echo \Contabai\Heroicon::outline('map-pin', 'w-4 h-4 shrink-0 mt-0.5'); ?>
                    <span><?php echo esc_html(trim(implode(', ', array_filter([
                        $listing['address'] ?? '',
                        $listing['postcode'] ?? '',
                        $listing['region_name'] ?? $listing['region'] ?? '',
                        $listing['country_name'] ?? $listing['country'] ?? '',
                    ])))); ?></span>
                </span>
                <?php if ($reviewCount > 0): ?>
                    <a href="#reviews" class="inline-flex items-center gap-2 text-neutral-600 no-underline hover:underline">
                        <?php $sr_rating = $reviewAverage; $sr_size = 'w-4 h-4'; include \Contabai\View::path('components.star-rating'); ?>
                        <span><span class="font-semibold text-neutral-900"><?php echo esc_html(number_format((float) $reviewAverage, 1)); ?></span>
                            · <?php echo esc_html(sprintf(_n('%d review', '%d reviews', $reviewCount, 'contabai'), $reviewCount)); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="text-right lg:hidden">
            <span class="text-sm text-neutral-500"><?php echo esc_html__('from', 'contabai'); ?></span>
            <span class="text-2xl font-bold text-neutral-900"><?php echo esc_html($priceLabel()); ?></span>
            <span class="text-sm text-neutral-500">/ <?php echo esc_html__('night', 'contabai'); ?></span>
        </div>
    </div>

    <?php if (! empty($photos)): ?>
        <div class="mt-6">
            <?php include \Contabai\View::path('components.image-gallery'); ?>
        </div>
    <?php endif; ?>

    <div x-data="contabaiAvailability()" class="<?php echo empty($photos) ? 'mt-8' : 'mt-2'; ?> lg:grid lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-start lg:gap-12">
    <div class="min-w-0">

    <?php if ($facts !== []): ?>
        <div class="flex flex-wrap gap-x-6 gap-y-3 pb-8 text-base text-neutral-800">
            <?php foreach ($facts as $fact): ?>
                <div class="flex items-center gap-2">
                    <?php echo \Contabai\Heroicon::outline($fact[0], 'w-5 h-5 shrink-0 text-neutral-400'); ?>
                    <span><span class="font-semibold"><?php echo esc_html((string) $fact[1]); ?></span> <?php echo esc_html($fact[2]); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (! empty($host)): ?>
        <section class="border-t border-neutral-200 py-8">
            <div class="flex items-center gap-4">
                <?php if (! empty($hostAvatar)): ?>
                    <img src="<?php echo esc_url($hostAvatar); ?>" alt="<?php echo esc_attr($hostName); ?>" class="h-16 w-16 shrink-0 rounded-full object-cover ring-2 ring-neutral-100">
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="text-sm text-neutral-500"><?php echo esc_html__('Host', 'contabai'); ?></div>
                    <div class="text-lg font-semibold text-neutral-900"><?php echo esc_html($hostName); ?></div>
                    <?php if (! empty($host['host_since'])): ?>
                        <div class="text-sm text-neutral-500"><?php echo esc_html(sprintf(__('Host since %s', 'contabai'), $host['host_since'])); ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($hostBadges !== []): ?>
                <div class="mt-5">
                    <?php if (! empty($labels['badges'])): ?>
                        <h3 class="mb-2 text-sm font-semibold text-neutral-900"><?php echo esc_html($labels['badges']); ?></h3>
                    <?php endif; ?>
                    <div class="flex flex-wrap gap-2">
                        <?php foreach ($hostBadges as $badgeKey => $badgeLabel): ?>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[var(--theme-color,#ff5400)] py-1 pl-2 pr-3 text-sm font-semibold text-white">
                                <?php if (isset($badgeIcons[$badgeKey])): ?><?php echo \Contabai\Heroicon::solid($badgeIcons[$badgeKey], 'w-4 h-4 shrink-0'); ?><?php endif; ?>
                                <?php echo esc_html($badgeLabel); ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php

    $descMap = $listing['description'] ?? null;
    $description = is_array($descMap)
        ? (string) ($descMap[\Contabai\Helper::currentLang()] ?? $descMap['en'] ?? '')
        : (string) ($descMap ?? '');

    $rulesMap = $listing['house_rules'] ?? null;
    $houseRules = is_array($rulesMap)
        ? (string) ($rulesMap[\Contabai\Helper::currentLang()] ?? $rulesMap['en'] ?? '')
        : (string) ($rulesMap ?? '');

    $cancelMap = $listing['cancellation_policy'] ?? null;
    $cancellationPolicy = is_array($cancelMap)
        ? (string) ($cancelMap[\Contabai\Helper::currentLang()] ?? $cancelMap['en'] ?? '')
        : (string) ($cancelMap ?? '');

    $readMore = function (string $html, string $clampHeight, string $proseClass) {
        ob_start();
        ?>
        <div x-data="{ open: false, short: false }" x-init="short = $refs.text.scrollHeight <= $refs.text.clientHeight + 1">
            <div x-ref="text" class="contabai-clamp <?php echo esc_attr($proseClass); ?> max-w-none text-neutral-700" style="--contabai-clamp: <?php echo esc_attr($clampHeight); ?>" x-bind:class="{ 'is-open': open, 'is-short': short }"><?php echo wp_kses_post($html); ?></div>
            <button type="button" x-show="! short" x-on:click="open = ! open" class="mt-3 text-sm font-semibold text-neutral-900 underline underline-offset-4"
                    x-text="open ? '<?php echo esc_js(__('Read less', 'contabai')); ?>' : '<?php echo esc_js(__('Read more', 'contabai')); ?>'"><?php echo esc_html__('Read more', 'contabai'); ?></button>
        </div>
        <?php
        return (string) ob_get_clean();
    };
    ?>
    <?php if ($description !== ''): ?>
        <section class="border-t border-neutral-200 py-8">
            <h2 class="mb-4 text-xl font-semibold text-neutral-900"><?php echo esc_html__('Description', 'contabai'); ?></h2>
            <?php echo $readMore($description, '14rem', 'prose'); ?>
        </section>
    <?php endif; ?>
    <?php if (! empty($listing['amenities'])): ?>
        <?php
        $amenityGroups = [];
        foreach (($labels['amenities_catalogue'] ?? []) as $groupKey => $items) {
            $inGroup = is_array($items) ? array_values(array_intersect(array_keys($items), $listing['amenities'])) : [];
            if ($inGroup !== []) {
                $amenityGroups[] = [(string) ($labels['amenity_categories'][$groupKey] ?? ucfirst(str_replace('_', ' ', (string) $groupKey))), $inGroup];
            }
        }
        $amenityOther = array_values(array_diff($listing['amenities'], array_keys($amenityLabels)));
        if ($amenityOther !== []) {
            $amenityGroups[] = [__('Other', 'contabai'), $amenityOther];
        }
        $amenityLimit = 12;
        $amenityTotal = array_sum(array_map(function ($group) {
            return count($group[1]);
        }, $amenityGroups));
        $amenitySeen = 0;
        ?>
        <section class="border-t border-neutral-200 py-8" x-data="{ all: false }">
            <h2 class="mb-5 text-xl font-semibold text-neutral-900"><?php echo esc_html__('Amenities', 'contabai'); ?></h2>
            <div class="gap-8 sm:columns-2 xl:columns-3">
                <?php foreach ($amenityGroups as [$groupTitle, $groupKeys]): ?>
                    <div class="mb-5 break-inside-avoid last:mb-0"<?php echo $amenitySeen >= $amenityLimit ? ' x-show="all" x-cloak' : ''; ?>>
                        <h3 class="mb-2 text-sm font-semibold text-neutral-900"><?php echo esc_html($groupTitle); ?></h3>
                        <ul class="space-y-1.5">
                            <?php foreach ($groupKeys as $amenityKey): ?>
                                <li class="flex items-center gap-2 text-sm text-neutral-700"<?php echo $amenitySeen >= $amenityLimit ? ' x-show="all" x-cloak' : ''; ?>>
                                    <?php echo \Contabai\Heroicon::outline('check-circle', 'w-5 h-5 shrink-0 text-green-600'); ?>
                                    <span><?php echo esc_html($amenityLabels[$amenityKey] ?? ucfirst(str_replace('_', ' ', (string) $amenityKey))); ?></span>
                                </li>
                                <?php $amenitySeen++; ?>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if ($amenityTotal > $amenityLimit): ?>
                <button type="button" x-show="! all" x-on:click="all = true" class="contabai-accent-bg mt-6 inline-flex items-center rounded-lg px-5 py-2.5 text-sm font-semibold text-white transition hover:opacity-90"><?php echo esc_html(sprintf(__('Show all %d amenities', 'contabai'), $amenityTotal)); ?></button>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <?php
    $availability     = $listing['availability'] ?? [];
    $unavailableDates = $availability['unavailable_dates'] ?? [];
    $leadDays         = (int) ($availability['min_days_before_checkin'] ?? 0);
    $windowFrom       = $availability['window']['from'] ?? null;
    if ($leadDays > 0 && $windowFrom) {
        for ($day = 0; $day < $leadDays; $day++) {
            $unavailableDates[] = gmdate('Y-m-d', strtotime($windowFrom . ' +' . $day . ' days'));
        }
    }
    $occupiedNights   = $availability['unavailable_dates'] ?? [];
    $prepDates        = $availability['prep_dates'] ?? [];
    $disabledSet      = array_flip($unavailableDates);
    $checkoutOnly     = [];
    foreach ($occupiedNights as $night) {
        $prev = gmdate('Y-m-d', strtotime($night . ' -1 day'));
        if ($windowFrom && $prev >= $windowFrom && ! isset($disabledSet[$prev])) {
            $checkoutOnly[] = $night;
        }
    }
    $unavailableDates = array_values(array_diff($unavailableDates, $checkoutOnly));
    $windowTo         = $availability['window']['to'] ?? null;
    $minNights        = (int) ($listing['min_nights'] ?? 1);
    $bookableFrom     = $windowFrom ? gmdate('Y-m-d', strtotime($windowFrom . ' +' . $leadDays . ' days')) : null;
    $maxNights        = (int) ($listing['max_nights'] ?? 0);
    $rangeErrorMsg    = ($minNights && $maxNights)
        ? sprintf(__('Stay must be between %1$d and %2$d nights.', 'contabai'), $minNights, $maxNights)
        : '';
    $listingId     = (int) ($listing['id'] ?? 0);
    $isLoggedIn    = ! empty($_COOKIE['contabai_sanctum_session_token']);
    $quoteEndpoint = rest_url('contabai/v1/sanctum/listing/quote/' . $listingId);
    $loginUrl      = home_url('/' . CONTABAI_LOGIN_PAGE_SLUG);
    $bookUrl       = home_url('/' . CONTABAI_BOOK_PAGE_SLUG . '/');
    $listingCosts  = $listing['listing_costs'] ?? [];
    $depositCents  = (int) ($listing['deposit_cents'] ?? 0);
    $baseGuests    = (int) ($listing['base_price_guests'] ?? 0);

    $totalCosts      = [];
    $costList        = '';
    $notIncludedRows = '';
    foreach ($listingCosts as $cost) {
        $costLabel = $cost['label'] ?: ($labels['additional_cost_types'][$cost['type_key']] ?? $cost['type_key']);
        $isPercent = strpos((string) $cost['billing_unit'], 'percent_') === 0;
        $rate      = $isPercent
            ? number_format(((int) $cost['amount_cents']) / 100, 2, '.', '') . '%'
            : $currency . ' ' . number_format(((int) $cost['amount_cents']) / 100, 2, '.', '');
        $unit      = $labels['cost_billing_units'][$cost['billing_unit'] === 'percent_per_stay' ? 'per_stay' : $cost['billing_unit']] ?? $cost['billing_unit'];
        if (($cost['classification'] ?? '') !== 'mandatory' || in_array($cost['type_key'] ?? '', ['extra_person', 'pet'], true)) {
            if (($cost['type_key'] ?? '') === 'extra_person') {
                $costLabel .= ' (' . sprintf(_n('Above %d guest', 'Above %d guests', $baseGuests, 'contabai'), $baseGuests) . ')';
            } elseif (($cost['type_key'] ?? '') === 'pet') {
                $costLabel .= ' (' . __('Only with pets', 'contabai') . ')';
            } else {
                $unit .= ' · ' . ($labels['cost_classifications'][$cost['classification']] ?? $cost['classification']);
            }
            $notIncludedRows .= '<div class="flex justify-between gap-3"><span class="min-w-0">' . esc_html($costLabel) . '</span><span class="text-right font-semibold text-neutral-900"><span class="whitespace-nowrap">' . esc_html($rate) . '</span><span class="block whitespace-nowrap text-xs font-normal text-neutral-500">' . esc_html($unit) . '</span></span></div>';
            continue;
        }
        $costIndex    = count($totalCosts);
        $costSubline  = $isPercent ? sprintf(__('%s of the rent', 'contabai'), $rate) : ($cost['billing_unit'] === 'per_stay' ? $unit : $rate . ' · ' . $unit);
        $totalCosts[] = ['billing_unit' => $cost['billing_unit'], 'amount_cents' => (int) $cost['amount_cents']];
        $costList    .= '<div class="flex justify-between gap-3"><dt class="min-w-0 text-neutral-700">' . esc_html($costLabel) . '</dt><dd class="m-0 text-right font-semibold text-neutral-900"><span class="whitespace-nowrap" x-text="quote ? money(costCents(' . $costIndex . ')) : ' . esc_attr(wp_json_encode($rate)) . '">' . esc_html($rate) . '</span><span class="block text-xs font-normal text-neutral-500" x-text="quote ? ' . esc_attr(wp_json_encode($costSubline)) . ' : ' . esc_attr(wp_json_encode($unit)) . '">' . esc_html($unit) . '</span></dd></div>';
    }
    $depositRow     = $depositCents > 0
        ? '<div class="flex justify-between gap-3"><dt class="min-w-0 text-neutral-700">' . esc_html__('Deposit, settled after your stay', 'contabai') . '</dt><dd class="m-0 whitespace-nowrap font-semibold text-neutral-900">' . esc_html($currency . ' ' . number_format($depositCents / 100, 2, '.', '')) . '</dd></div>'
        : '';
    $forGuests      = sprintf(_n('for %d guest', 'for %d guests', $baseGuests, 'contabai'), $baseGuests);
    $totalRow       = '<div x-show="quote" x-cloak class="flex justify-between gap-3 border-t border-neutral-200 pt-3"><dt class="font-semibold text-neutral-900">' . esc_html__('Total', 'contabai') . ' <span class="block text-xs font-normal text-neutral-500">' . esc_html($forGuests) . '</span></dt><dd class="m-0 whitespace-nowrap text-base font-semibold text-neutral-900" x-text="quote ? money(totalCents()) : \'\'"></dd></div>';
    $costDetails    = $costList !== '' || $depositRow !== '' || $notIncludedRows !== '';
    $notIncludedBox = $notIncludedRows === '' ? '' : '<div class="mt-4 rounded-xl bg-neutral-100 p-3 text-[13px] leading-normal text-neutral-700"><p class="m-0 flex items-center gap-1.5 font-semibold text-neutral-900">' . \Contabai\Heroicon::outline('information-circle', 'w-4 h-4 shrink-0') . esc_html__('Not included yet', 'contabai') . '</p><p class="m-0 mt-0.5 text-xs text-neutral-500">' . esc_html__('Calculated when you book.', 'contabai') . '</p><div class="mt-2.5 flex flex-col gap-2.5 border-t border-neutral-200 pt-2.5">' . $notIncludedRows . '</div></div>';
    ?>
    <section class="border-t border-neutral-200 py-8">
        <h2 class="mb-5 text-xl font-semibold text-neutral-900"><?php echo esc_html__('Availability', 'contabai'); ?></h2>
        <div class="contabai-availability">
            <div x-ref="cal"></div>
            <template x-ref="clearTpl">
                <button type="button" class="contabai-clear-date" aria-label="<?php esc_attr_e('Clear dates', 'contabai'); ?>"><span class="contabai-clear-date-x"><?php echo \Contabai\Heroicon::outline('x-mark', 'w-3 h-3'); ?></span><?php echo esc_html__('Clear', 'contabai'); ?></button>
            </template>
            <div class="mt-5 border-t border-neutral-100 pt-4">
                <ul class="contabai-cal-legend grid gap-x-4 gap-y-2.5 text-xs text-neutral-600 !m-0 !list-none !p-0">
                    <li class="flex items-center gap-2"><span class="contabai-cal-key is-pick" aria-hidden="true">8</span><?php echo esc_html__('Arrival or departure', 'contabai'); ?></li>
                    <li class="flex items-center gap-2"><span class="contabai-cal-key is-no-pick" aria-hidden="true">8</span><?php echo esc_html__('No arrival or departure', 'contabai'); ?></li>
                    <li class="flex items-center gap-2"><span class="contabai-cal-key is-booked" aria-hidden="true">8</span><?php echo esc_html__('Occupied', 'contabai'); ?></li>
                    <li class="flex items-center gap-2"><span class="contabai-cal-key is-prep" aria-hidden="true">8</span><?php echo esc_html__('Preparation day', 'contabai'); ?></li>
                </ul>
            </div>

            <!-- Sticky booking bar — hidden until a valid range, then slides up (fixed, so DOM position here is fine) -->
            <div x-show="nights" x-cloak
                 x-effect="document.body.style.paddingBottom = (nights && ! window.matchMedia('(min-width: 1024px)').matches) ? '<?php echo (104 + ($costDetails ? 46 : 0) + ($isLoggedIn ? 0 : 22)) . 'px'; ?>' : ''"
                 x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                 x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full"
                 class="fixed inset-x-0 bottom-0 z-40 border-t border-neutral-200 bg-white lg:hidden">
                <div class="mx-auto max-w-7xl px-4">
                    <?php if ($costDetails): ?>
                        <button type="button" x-on:click="showDetails = ! showDetails" class="flex w-full items-center justify-center gap-1 border-b border-neutral-200 py-3 text-sm font-medium text-neutral-700">
                            <?php echo esc_html__('Additional costs', 'contabai'); ?>
                            <span class="text-neutral-400 transition" x-bind:class="showDetails ? 'rotate-180' : ''"><?php echo \Contabai\Heroicon::outline('chevron-down', 'w-4 h-4'); ?></span>
                        </button>
                        <div x-show="showDetails" x-collapse x-cloak class="border-b border-neutral-200">
                            <div class="mx-auto max-h-[38vh] max-w-md overflow-y-auto py-4">
                                <dl class="m-0 flex flex-col gap-3 text-sm"><?php echo $costList . $depositRow; ?></dl>
                                <?php echo $notIncludedBox; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center justify-between gap-4 py-3">
                        <div>
                            <div class="text-sm font-medium text-neutral-800" x-text="rangeLabel()"></div>
                            <div class="text-xl font-bold text-neutral-900" x-text="quote ? money(totalCents()) : '…'"></div>
                            <div class="text-xs text-neutral-400"><?php echo esc_html(__('Total', 'contabai') . ' ' . $forGuests); ?></div>
                        </div>
                        <div class="flex flex-col items-end gap-1.5">
                            <button type="button" x-on:click="startBooking()" class="contabai-accent-bg inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold text-white">
                                <span x-show="isLoggedIn" class="inline-flex items-center gap-2"><?php echo \Contabai\Heroicon::outline('calendar-days', 'w-4 h-4'); ?><?php echo esc_html__('Book now', 'contabai'); ?></span>
                                <span x-show="! isLoggedIn" class="inline-flex items-center gap-2"><?php echo \Contabai\Heroicon::outline('arrow-right-on-rectangle', 'w-4 h-4'); ?><?php echo esc_html__('Log in', 'contabai'); ?></span>
                            </button>
                            <template x-if="! isLoggedIn">
                                <span class="flex items-start gap-1 text-xs text-neutral-500"><?php echo \Contabai\Heroicon::outline('lock-closed', 'w-4 h-4 shrink-0'); ?> <?php echo esc_html__('Booking requires a verified account', 'contabai'); ?></span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php

    $reviewsListingId = (int) ($listing['id'] ?? 0);
    $reviewsPerPage   = 5;
    $reviewsEndpoint  = rest_url('contabai/v1/sanctum/listing/reviews/' . $reviewsListingId);
    $reviewsFolded    = $reviewRecent && $reviewCount > 2;
    ?>
    <section id="reviews" class="scroll-mt-28 border-t border-neutral-200 py-8">
        <h2 class="mb-6 flex items-center gap-2 text-xl font-semibold text-neutral-900">
            <?php if ($reviewCount > 0): ?>
                <?php echo \Contabai\Heroicon::solid('star', 'w-5 h-5 shrink-0 text-amber-400'); ?>
                <span><?php echo esc_html(number_format((float) $reviewAverage, 1)); ?> · <?php echo esc_html(sprintf(_n('%d review', '%d reviews', $reviewCount, 'contabai'), $reviewCount)); ?></span>
            <?php else: ?>
                <?php echo esc_html__('Reviews', 'contabai'); ?>
            <?php endif; ?>
        </h2>
        <?php if ($reviewCount === 0): ?>
            <p class="text-sm text-neutral-500"><?php echo esc_html__('No reviews yet.', 'contabai'); ?></p>
        <?php else: ?>
            <div x-data="contabaiReviews()">
                <?php if ($reviewRecent): ?>
                <ul x-show="! reviews.length" class="grid gap-8 md:grid-cols-2 !m-0 !list-none !p-0">
                    <?php foreach ($reviewRecent as $reviewIndex => $review):
                        $reviewer       = $review['reviewer'] ?? [];
                        $reviewerName   = (string) ($reviewer['nickname'] ?? '');
                        $reviewerAvatar = is_array($reviewer['avatar'] ?? null) ? (string) ($reviewer['avatar']['256x256'] ?? $reviewer['avatar']['original'] ?? '') : '';
                    ?>
                        <li<?php echo $reviewIndex >= 2 ? ' x-show="expanded" x-cloak' : ''; ?>>
                            <div class="flex items-center gap-3">
                                <?php if ($reviewerAvatar !== ''): ?>
                                    <img src="<?php echo esc_url($reviewerAvatar); ?>" alt="" loading="lazy" class="h-10 w-10 shrink-0 rounded-full object-cover">
                                <?php else: ?>
                                    <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-neutral-100 text-sm font-semibold text-neutral-700"><?php echo esc_html(mb_strtoupper(mb_substr($reviewerName, 0, 1))); ?></span>
                                <?php endif; ?>
                                <div class="min-w-0">
                                    <div class="font-semibold text-neutral-900"><?php echo esc_html($reviewerName); ?></div>
                                    <div class="text-xs text-neutral-400" x-text="fmtDate('<?php echo esc_attr((string) $review['created_at']); ?>')"><?php echo esc_html(wp_date(get_option('date_format'), strtotime((string) $review['created_at']))); ?></div>
                                </div>
                            </div>
                            <span class="mt-2 inline-flex items-center gap-0.5" role="img">
                                <?php for ($star = 1; $star <= 5; $star++): ?>
                                    <span class="<?php echo $star <= (int) ($review['rating'] ?? 0) ? 'text-amber-400' : 'text-neutral-300'; ?>"><?php echo \Contabai\Heroicon::solid('star', 'w-4 h-4'); ?></span>
                                <?php endfor; ?>
                            </span>
                            <?php if (! empty($review['body'])): ?>
                                <p class="mt-1 text-sm text-neutral-700"><?php echo esc_html((string) $review['body']); ?></p>
                            <?php endif; ?>
                            <?php if (! empty($review['reply'])): ?>
                                <div class="mt-3 ml-4 rounded-xl border-l-2 border-neutral-200 bg-neutral-50 px-4 py-3">
                                    <div class="font-semibold text-neutral-900"><?php echo esc_html__('Reply from the host', 'contabai'); ?></div>
                                    <div class="text-xs text-neutral-400" x-text="fmtDate('<?php echo esc_attr((string) $review['replied_at']); ?>')"><?php echo esc_html(wp_date(get_option('date_format'), strtotime((string) $review['replied_at']))); ?></div>
                                    <p class="mt-1 text-sm text-neutral-700 whitespace-pre-line"><?php echo esc_html((string) $review['reply']); ?></p>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?>
                <div x-show="loading && reviews.length === 0" class="py-6 text-center text-sm text-neutral-400"><?php echo esc_html__('Loading…', 'contabai'); ?></div>
                <?php endif; ?>
                <ul x-show="reviews.length > 0" class="grid gap-8 md:grid-cols-2 !m-0 !list-none !p-0">
                    <template x-for="r in reviews" x-bind:key="r.id">
                        <li>
                            <div class="flex items-center gap-3">
                                <template x-if="avatarUrl(r)">
                                    <img x-bind:src="avatarUrl(r)" alt="" loading="lazy" class="h-10 w-10 shrink-0 rounded-full object-cover">
                                </template>
                                <template x-if="! avatarUrl(r)">
                                    <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-neutral-100 text-sm font-semibold text-neutral-700" x-text="initial(r)"></span>
                                </template>
                                <div class="min-w-0">
                                    <div class="font-semibold text-neutral-900" x-text="r.reviewer.nickname"></div>
                                    <div class="text-xs text-neutral-400" x-text="fmtDate(r.created_at)"></div>
                                </div>
                            </div>
                            <span class="mt-2 inline-flex items-center gap-0.5" role="img">
                                <template x-for="s in 5" x-bind:key="s">
                                    <span x-bind:class="s <= r.rating ? 'text-amber-400' : 'text-neutral-300'"><?php echo \Contabai\Heroicon::solid('star', 'w-4 h-4'); ?></span>
                                </template>
                            </span>
                            <p class="mt-1 text-sm text-neutral-700" x-show="r.body" x-text="r.body"></p>
                            <div class="mt-3 ml-4 rounded-xl border-l-2 border-neutral-200 bg-neutral-50 px-4 py-3" x-show="r.reply">
                                <div class="font-semibold text-neutral-900"><?php echo esc_html__('Reply from the host', 'contabai'); ?></div>
                                <div class="text-xs text-neutral-400" x-text="fmtDate(r.replied_at)"></div>
                                <p class="mt-1 text-sm text-neutral-700 whitespace-pre-line" x-text="r.reply"></p>
                            </div>
                        </li>
                    </template>
                </ul>
                <?php if ($reviewsFolded): ?>
                    <button type="button" x-show="! expanded" x-on:click="expanded = true" class="contabai-accent-bg mt-8 inline-flex items-center rounded-lg px-5 py-2.5 text-sm font-semibold text-white transition hover:opacity-90"><?php echo esc_html(sprintf(__('Show all %d reviews', 'contabai'), $reviewCount)); ?></button>
                <?php endif; ?>
                <div x-show="expanded"<?php echo $reviewsFolded ? ' x-cloak' : ''; ?>>
                    <?php include \Contabai\View::path('components.pagination'); ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="border-t border-neutral-200 py-8">
        <h2 class="mb-5 text-xl font-semibold text-neutral-900"><?php echo esc_html__('Good to know', 'contabai'); ?></h2>
        <dl class="m-0 grid gap-x-6 gap-y-5 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-sm text-neutral-500"><?php echo esc_html__('Check-in / Check-out', 'contabai'); ?></dt>
                <dd class="m-0 mt-1 font-semibold text-neutral-900"><?php echo esc_html($formatHour($listing['checkin_from_hour'] ?? 0) . ' — ' . $formatHour($listing['checkout_by_hour'] ?? 0)); ?></dd>
            </div>
            <?php if (! empty($listing['min_nights']) || ! empty($listing['max_nights'])): ?>
                <div>
                    <dt class="text-sm text-neutral-500"><?php echo esc_html__('Length of stay', 'contabai'); ?></dt>
                    <dd class="m-0 mt-1 font-semibold text-neutral-900"><?php echo esc_html(sprintf(__('%1$s–%2$s nights', 'contabai'), (int) ($listing['min_nights'] ?? 0), (int) ($listing['max_nights'] ?? 0))); ?></dd>
                </div>
            <?php endif; ?>
            <?php if ($depositCents > 0): ?>
                <div>
                    <dt class="text-sm text-neutral-500"><?php echo esc_html__('Deposit, settled after your stay', 'contabai'); ?></dt>
                    <dd class="m-0 mt-1 font-semibold text-neutral-900"><?php echo esc_html($currency . ' ' . number_format($depositCents / 100, 2, '.', '')); ?></dd>
                </div>
            <?php endif; ?>
            <?php foreach (($listing['utility_rates'] ?? []) as $u): ?>
                <div>
                    <dt class="text-sm text-neutral-500"><?php echo esc_html($labels['utilities'][$u['utility']] ?? ucfirst((string) $u['utility'])); ?></dt>
                    <dd class="m-0 mt-1 font-semibold text-neutral-900"><?php echo esc_html($currency . ' ' . number_format(((int) $u['rate_cents']) / 100, 2, '.', '') . ' / ' . $u['unit']); ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
        <?php if (! empty($listing['utility_rates'])): ?>
            <p class="mt-4 text-sm text-neutral-500"><?php echo esc_html__('Read at check-in and check-out and, where applicable, settled from your deposit.', 'contabai'); ?></p>
        <?php endif; ?>
        <?php if ($houseRules !== ''): ?>
            <div class="mt-8">
                <h3 class="mb-3 text-base font-semibold text-neutral-900"><?php echo esc_html__('House rules', 'contabai'); ?></h3>
                <?php echo $readMore($houseRules, '8rem', 'prose prose-sm'); ?>
            </div>
        <?php endif; ?>
        <?php if ($cancellationPolicy !== ''): ?>
            <div class="mt-8">
                <h3 class="mb-3 text-base font-semibold text-neutral-900"><?php echo esc_html__('Cancellation policy', 'contabai'); ?></h3>
                <?php echo $readMore($cancellationPolicy, '8rem', 'prose prose-sm'); ?>
            </div>
        <?php endif; ?>
        <?php if (! empty($listing['video_url'])): ?>
            <div class="mt-8">
                <h3 class="mb-3 text-base font-semibold text-neutral-900"><?php echo esc_html__('Video', 'contabai'); ?></h3>
                <div class="aspect-video max-w-2xl overflow-hidden rounded-2xl bg-black">
                    <iframe src="<?php echo esc_url($listing['video_url']); ?>" loading="lazy" title="<?php echo esc_attr__('Video', 'contabai'); ?>" class="h-full w-full" frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <?php if (! empty($host)): ?>
        <section id="contabai-host" class="scroll-mt-28 border-t border-neutral-200 py-8">
            <h2 class="mb-5 text-xl font-semibold text-neutral-900"><?php echo esc_html__('About host', 'contabai'); ?></h2>
            <div class="flex items-center gap-4">
                <?php if (! empty($hostAvatar)): ?>
                    <img src="<?php echo esc_url($hostAvatar); ?>" alt="<?php echo esc_attr($hostName); ?>" loading="lazy" class="h-20 w-20 shrink-0 rounded-full object-cover ring-2 ring-neutral-100">
                <?php endif; ?>
                <div class="min-w-0">
                    <div class="text-lg font-semibold text-neutral-900"><?php echo esc_html($hostName); ?></div>
                    <?php if (! empty($host['website'])): ?>
                        <a href="<?php echo esc_url($host['website']); ?>" target="_blank" rel="noopener"
                           class="inline-block text-sm font-medium text-neutral-600 no-underline hover:underline">
                            <?php echo esc_html(preg_replace('#^https?://#', '', (string) $host['website'])); ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($hostBio !== ''): ?>
                <div class="mt-5"><?php echo $readMore($hostBio, '8rem', 'prose prose-sm'); ?></div>
            <?php endif; ?>
            <?php

            $hostId      = (int) ($host['host_id'] ?? 0);
            $msgLoggedIn = ! empty($_COOKIE['contabai_sanctum_session_token']);
            $msgLoginUrl = home_url('/' . CONTABAI_LOGIN_PAGE_SLUG);
            $msgChatUrl  = home_url('/' . CONTABAI_CHAT_PAGE_SLUG);
            $msgEndpoint = rest_url('contabai/v1/sanctum/guest/message/');
            ?>
            <?php if ($hostId): ?>
                <div class="mt-4 border-t border-neutral-200 pt-4">
                    <div class="mb-2 text-sm font-semibold text-neutral-900"><?php echo esc_html__('Chat with the host', 'contabai'); ?></div>
                    <?php if (! $msgLoggedIn): ?>
                        <a href="<?php echo esc_url($msgLoginUrl); ?>" class="contabai-accent-bg inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold text-white no-underline transition hover:opacity-90">
                            <?php echo \Contabai\Heroicon::outline('arrow-right-on-rectangle', 'w-4 h-4'); ?>
                            <?php echo esc_html__('Log in to chat', 'contabai'); ?>
                        </a>
                    <?php else: ?>
                        <div x-data="contabaiHostMessage()">
                            <div x-show="! sent">
                                <textarea x-model="body" rows="3" maxlength="2000"
                                          placeholder="<?php esc_attr_e('Write a message to the host…', 'contabai'); ?>"
                                          class="w-full resize-none rounded-lg border border-neutral-300 px-3 py-2 text-sm text-neutral-800 placeholder:text-neutral-400 focus:border-neutral-400 focus:outline-none"></textarea>
                                <div class="mt-2 flex items-center gap-3">
                                    <button type="button" x-on:click="send()" x-bind:disabled="sending || ! body.trim()"
                                            class="contabai-accent-bg inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">
                                        <?php echo \Contabai\Heroicon::outline('paper-airplane', 'w-4 h-4'); ?>
                                        <span x-text="sending ? labels.sending : labels.send"></span>
                                    </button>
                                </div>
                                <p class="mt-2 text-xs text-neutral-400"><?php echo esc_html__('Mention the property so the host knows which listing you mean.', 'contabai'); ?></p>
                            </div>
                            <div x-show="sent" x-cloak class="rounded-xl border border-neutral-200 bg-neutral-50 p-3 text-sm text-neutral-700">
                                <?php echo esc_html__('Message sent.', 'contabai'); ?>
                                <a href="<?php echo esc_url($msgChatUrl); ?>" class="font-medium text-neutral-900 underline"><?php echo esc_html__('Go to your chats', 'contabai'); ?></a>
                            </div>
                        </div>
                        <script>
                        document.addEventListener('alpine:init', function () {
                            Alpine.data('contabaiHostMessage', function () {
                                return {
                                    hostId: <?php echo $hostId; ?>,
                                    endpoint: '<?php echo esc_js($msgEndpoint); ?>',
                                    labels: {
                                        send: '<?php echo esc_js(__('Send message', 'contabai')); ?>',
                                        sending: '<?php echo esc_js(__('Sending…', 'contabai')); ?>',
                                        sent: '<?php echo esc_js(__('Message sent.', 'contabai')); ?>',
                                        error: '<?php echo esc_js(__('Could not send your message.', 'contabai')); ?>',
                                        hostUnavailable: '<?php echo esc_js(__('This host is not available for chat right now.', 'contabai')); ?>'
                                    },
                                    body: '',
                                    sending: false,
                                    sent: false,
                                    send: function () {
                                        const self = this;
                                        const text = (self.body || '').trim();
                                        if (! text || self.sending) return;
                                        self.sending = true;
                                        fetch(self.endpoint + self.hostId, {
                                            method: 'POST',
                                            credentials: 'same-origin',
                                            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                                            body: JSON.stringify({ body: text })
                                        })
                                            .then(function (r) { return r.json().then(function (res) { return { ok: r.ok, status: r.status, res: res }; }); })
                                            .then(function (out) {
                                                self.sending = false;
                                                if (! out.ok) {
                                                    if (out.status === 422) {
                                                        contabaiToast((out.res && out.res.errors) ? contabaiFieldText.body : self.labels.hostUnavailable, 'danger');
                                                    } else {
                                                        contabaiToast(contabaiStatusText(out.status, self.labels.error), 'danger');
                                                    }
                                                    return;
                                                }
                                                self.sent = true;
                                                contabaiToast(self.labels.sent, 'success');
                                            })
                                            .catch(function () { self.sending = false; contabaiToast(self.labels.error, 'danger'); });
                                    }
                                };
                            });
                        });
                        </script>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>


    <script>
    document.addEventListener('alpine:init', function () {
        Alpine.data('contabaiReviews', function () {
            return {
                loading: false,
                expanded: <?php echo $reviewsFolded ? 'false' : 'true'; ?>,
                reviews: [],
                currentPage: 1,
                lastPage: <?php echo $reviewRecent ? (int) ceil($reviewCount / $reviewsPerPage) : 1; ?>,
                total: <?php echo $reviewRecent ? $reviewCount : 0; ?>,
                perPage: <?php echo (int) $reviewsPerPage; ?>,
                endpoint: '<?php echo esc_js($reviewsEndpoint); ?>',
                locale: '<?php echo esc_js(\Contabai\Helper::currentLang()); ?>',
                labels: { loadError: '<?php echo esc_js(__('Could not load the reviews.', 'contabai')); ?>' },
                init: function () { if (! this.total) { this.load(1); } },
                load: function (page) {
                    let self = this;
                    self.loading = true;
                    let pageNumber = page || self.currentPage || 1;
                    return fetch(self.endpoint + '?page=' + pageNumber + '&per_page=' + self.perPage, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                        .then(function (r) { if (! r.ok) { let e = new Error('http'); e.status = r.status; throw e; } return r.json(); })
                        .then(function (res) {
                            let data = (res && res.data) || {};
                            self.reviews = data.reviews || [];
                            self.currentPage = data.current_page || 1;
                            self.lastPage = data.last_page || 1;
                            self.total = data.total || 0;
                            self.loading = false;
                        })
                        .catch(function (e) { self.loading = false; if (window.contabaiToast) { contabaiToast(contabaiStatusText(e.status, self.labels.loadError), 'danger'); } });
                },
                goTo: function (page) {
                    if (page < 1 || page > this.lastPage || this.loading) { return; }
                    this.load(page);
                    document.getElementById('reviews').scrollIntoView({ behavior: 'smooth', block: 'start' });
                },
                pages: function () {
                    let last = this.lastPage, cur = this.currentPage, delta = 1, range = [];
                    for (let pageNumber = 1; pageNumber <= last; pageNumber++) {
                        if (pageNumber === 1 || pageNumber === last || (pageNumber >= cur - delta && pageNumber <= cur + delta)) { range.push(pageNumber); }
                    }
                    let out = [], prev = 0;
                    range.forEach(function (pageNumber) {
                        if (pageNumber - prev > 1) { out.push({ ellipsis: true, key: 'e' + pageNumber }); }
                        out.push({ n: pageNumber, ellipsis: false, key: 'p' + pageNumber });
                        prev = pageNumber;
                    });
                    return out;
                },
                fmtDate: function (iso) {
                    if (! iso) { return ''; }
                    try { return new Date(iso).toLocaleDateString(this.locale, { year: 'numeric', month: 'long', day: 'numeric' }); } catch (e) { return ''; }
                },
                avatarUrl: function (r) {
                    let avatar = r.reviewer && r.reviewer.avatar;
                    return avatar ? (avatar['256x256'] || avatar.original || '') : '';
                },
                initial: function (r) {
                    return ((r.reviewer && r.reviewer.nickname) || '').charAt(0).toUpperCase();
                },
            };
        });
        Alpine.data('contabaiAvailability', function () {
            return {
                calendar: null,
                cols: 0,
                disabledDates: <?php echo wp_json_encode($unavailableDates); ?>,   // occupied nights (blocks ∪ bookings, prep-buffer baked in) + arrival lead-time days — from the availability payload
                occupied: <?php echo wp_json_encode((object) array_fill_keys($occupiedNights, true)); ?>,
                prep: <?php echo wp_json_encode((object) array_fill_keys($prepDates, true)); ?>,                 // paint only: which occupied nights are preparation days
                checkoutOnly: <?php echo wp_json_encode((object) array_fill_keys($checkoutOnly, true)); ?>,
                checkoutOnlyLabel: '<?php echo esc_js(__('Check-out only', 'contabai')); ?>',
                checkoutOnlyErr: '<?php echo esc_js(__('You can check out on this day, but not arrive. Pick an earlier arrival date.', 'contabai')); ?>',
                occupiedErr: '<?php echo esc_js(__('Some nights in these dates are already booked. Please pick other dates.', 'contabai')); ?>',
                windowFrom: <?php echo wp_json_encode($windowFrom); ?>,             // Laravel's today (UTC) — first bookable day
                windowMax: <?php echo wp_json_encode($windowTo); ?>,               // booking horizon (today + booking_window_months), or null
                minNights: <?php echo $minNights; ?>,
                maxNights: <?php echo $maxNights; ?>,                               // 0 = no max
                bookableFrom: <?php echo wp_json_encode($bookableFrom); ?>,         // first possible arrival (today + notice days)
                noArrivalErr: '<?php echo esc_js(sprintf(__('A stay of at least %d nights does not fit from this date. Pick an underlined arrival date.', 'contabai'), $minNights)); ?>',
                nightsLabel: '<?php echo esc_js(__('nights', 'contabai')); ?>',
                nightLabel: '<?php echo esc_js(__('night', 'contabai')); ?>',
                rangeErr: '<?php echo esc_js($rangeErrorMsg); ?>',
                quoteErr: '<?php echo esc_js(__('We could not get a price for these dates. Please try other dates.', 'contabai')); ?>',
                locale: '<?php echo esc_js(\Contabai\Helper::currentLang()); ?>',   // guest language → localized month/weekday names
                // selected range (validate-on-complete)
                arrival: '',
                departure: '',
                nights: 0,
                isLoggedIn: <?php echo $isLoggedIn ? 'true' : 'false'; ?>,
                quoteEndpoint: '<?php echo esc_js($quoteEndpoint); ?>',
                loginUrl: '<?php echo esc_js($loginUrl); ?>',
                bookUrl: '<?php echo esc_js($bookUrl); ?>',
                listingId: <?php echo $listingId; ?>,
                currency: '<?php echo esc_js($currency); ?>',
                quote: null,
                totalCosts: <?php echo wp_json_encode($totalCosts); ?>,
                baseGuests: <?php echo $baseGuests; ?>,
                costCents: function (costIndex) {
                    let cost = this.totalCosts[costIndex], quote = this.quote;
                    if (cost.billing_unit === 'per_stay') return cost.amount_cents;
                    if (cost.billing_unit === 'per_night') return cost.amount_cents * quote.nights;
                    if (cost.billing_unit === 'per_person') return cost.amount_cents * this.baseGuests;
                    if (cost.billing_unit === 'per_person_per_night') return cost.amount_cents * this.baseGuests * quote.nights;
                    if (cost.billing_unit === 'percent_per_stay') return Math.round(quote.accommodation_cents * cost.amount_cents / 10000);
                    return 0;
                },
                totalCents: function () {
                    let sum = this.quote.accommodation_cents + this.quote.deposit_cents;
                    for (let costIndex = 0; costIndex < this.totalCosts.length; costIndex++) { sum += this.costCents(costIndex); }
                    return sum;
                },
                loadingQuote: false,
                showDetails: false,   // top-of-bar "See details" cost-breakdown expander
                // 1 month on mobile, 2 from md (≥768)
                monthsForWidth: function () {
                    let width = window.innerWidth;
                    if (width >= 768) return 2;
                    return 1;
                },
                // type 'default' only allows 1 month; 'multiple' is required for 2–3.
                // selectedTheme pinned 'light' so the lib never follows the OS to dark (plugin has no dark mode).
                options: function (months) {
                    let component = this;
                    let calendarOptions = {
                        type: months === 1 ? 'default' : 'multiple',
                        displayMonthsCount: months,
                        monthsToSwitch: 1,
                        displayDatesOutside: false,   // don't render adjacent-month dates — else a date shows in two grids and both highlight on select
                        disableDatesPast: true,
                        disableDates: this.disabledDates,        // grey out occupied nights (non-selectable)
                        disableDatesGaps: true,                  // block a range spanning an occupied night
                        selectionDatesMode: 'multiple-ranged',   // pick arrival → departure
                        locale: this.locale,                     // localized months/weekdays
                        selectedTheme: 'light',
                        onClickDate: function (cal) { component.handleSelect(cal); },
                        onCreateDateEls: function (cal, dateEl) {
                            let date = dateEl.getAttribute('data-vc-date');
                            if ((component.windowFrom && date < component.windowFrom) || (component.windowMax && date > component.windowMax)) {
                                dateEl.setAttribute('data-contabai-closed', '');
                                return;
                            }
                            let morning = component.nightState(component.addDays(date, -1));
                            let afternoon = component.nightState(date);
                            if (morning) { dateEl.setAttribute('data-contabai-am', morning); }
                            if (afternoon) { dateEl.setAttribute('data-contabai-pm', afternoon); }
                            if (morning && afternoon) {
                                dateEl.setAttribute('data-contabai-booked', '');
                                return;
                            }
                            component.markDay(dateEl);
                            if (! component.checkoutOnly[date]) return;
                            let btn = dateEl.querySelector('[data-vc-date-btn]');
                            if (btn) { btn.setAttribute('title', component.checkoutOnlyLabel); }
                        }
                    };
                    // v3.4+ requires the months extension for multi-month display; register it always (extensions are constructor-only, so a later 1→2 month resize can't add it).
                    if (window.VanillaCalendarMonths) { calendarOptions.extensions = [window.VanillaCalendarMonths]; }
                    if (this.windowFrom) calendarOptions.dateToday = this.windowFrom;   // "today" = Laravel's UTC today, not the visitor's clock
                    if (this.windowMax) calendarOptions.displayDateMax = this.windowMax;   // clamp navigation to the booking horizon
                    return calendarOptions;
                },
                // Validate-on-complete: VCP has no native min/max stay-length rule, so enforce it here.
                // occupied-span is already prevented by disableDatesGaps; here we only guard nights range.
                handleSelect: function (cal) {
                    let dates = (cal.context && cal.context.selectedDates) || [];   // sorted YYYY-MM-DD[], first=arrival last=departure
                    if (dates.length < 2) {   // arrival picked (or cleared) — awaiting departure
                        if (dates[0] && this.occupied[dates[0]]) {
                            this.rejectRange(cal, this.checkoutOnlyErr);
                            return;
                        }
                        if (dates[0] && ! this.canArrive(dates[0])) {
                            this.rejectRange(cal, this.noArrivalErr);
                            return;
                        }
                        this.arrival = dates[0] || ''; this.departure = ''; this.nights = 0;
                        this.quote = null;
                        this.refreshMarks();
                        return;
                    }
                    let firstDate = dates[0], lastDate = dates[dates.length - 1];
                    let nights = Math.round((new Date(lastDate) - new Date(firstDate)) / 86400000);
                    if ((this.minNights && nights < this.minNights) || (this.maxNights && nights > this.maxNights)) {
                        this.rejectRange(cal, this.rangeErr);
                        return;
                    }
                    if (this.hasOccupiedNight(firstDate, lastDate)) {
                        this.rejectRange(cal, this.occupiedErr);
                        return;
                    }
                    this.arrival = firstDate; this.departure = lastDate; this.nights = nights;
                    this.refreshMarks();
                    this.fetchQuote();   // public quote — real price for everyone
                },
                rejectRange: function (cal, message) {
                    this.arrival = ''; this.departure = ''; this.nights = 0;
                    this.quote = null;
                    cal.set({ selectedDates: [] }, { month: false, year: false });
                    this.refreshMarks();
                    if (window.contabaiToast && message) contabaiToast(message, 'warning');
                },
                clearDates: function () {
                    this.arrival = ''; this.departure = ''; this.nights = 0;
                    this.quote = null;
                    this.calendar.set({ selectedDates: [] }, { month: false, year: false });
                    this.refreshMarks();
                },
                hasOccupiedNight: function (firstDate, lastDate) {
                    let parts = firstDate.split('-').map(Number);
                    let cursor = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2]));
                    let night = firstDate;
                    while (night < lastDate) {
                        if (this.occupied[night]) return true;
                        cursor.setUTCDate(cursor.getUTCDate() + 1);
                        night = cursor.toISOString().slice(0, 10);
                    }
                    return false;
                },
                addDays: function (date, days) {
                    let parts = date.split('-').map(Number);
                    return new Date(Date.UTC(parts[0], parts[1] - 1, parts[2] + days)).toISOString().slice(0, 10);
                },
                nightsFree: function (from, count) {
                    for (let i = 0; i < count; i++) {
                        if (this.occupied[this.addDays(from, i)]) return false;
                    }
                    return true;
                },
                nightState: function (night) {
                    if (! this.occupied[night]) return '';
                    return this.prep[night] ? 'prep' : 'taken';
                },
                canArrive: function (date) {
                    if (this.bookableFrom && date < this.bookableFrom) return false;
                    if (this.windowMax && date > this.windowMax) return false;
                    return this.nightsFree(date, this.minNights);
                },
                canDepart: function (arrival, date) {
                    let nights = Math.round((new Date(date) - new Date(arrival)) / 86400000);
                    if (nights < this.minNights || (this.maxNights && nights > this.maxNights)) return false;
                    return this.nightsFree(arrival, nights);
                },
                markDay: function (dateEl) {
                    let self = this;
                    dateEl.removeAttribute('data-contabai-can-pick');
                    dateEl.removeAttribute('data-contabai-no-pick');
                    let oldClear = dateEl.querySelector('.contabai-clear-date');
                    if (oldClear) { oldClear.remove(); }
                    if (! dateEl.querySelector('[data-vc-date-btn]') || dateEl.hasAttribute('data-contabai-closed') || dateEl.hasAttribute('data-contabai-booked')) return;
                    let date = dateEl.getAttribute('data-vc-date');
                    if (this.arrival && date === this.arrival) {
                        let clear = this.$refs.clearTpl.content.firstElementChild.cloneNode(true);
                        clear.addEventListener('click', function (event) {
                            event.preventDefault();
                            event.stopPropagation();
                            self.clearDates();
                        });
                        dateEl.appendChild(clear);
                    }
                    let picking = this.arrival && ! this.departure;
                    if (picking && date === this.arrival) return;
                    let ok = picking ? (date > this.arrival && this.canDepart(this.arrival, date)) : this.canArrive(date);
                    dateEl.setAttribute(ok ? 'data-contabai-can-pick' : 'data-contabai-no-pick', '');
                },
                refreshMarks: function () {
                    let self = this;
                    self.$refs.cal.querySelectorAll('[data-vc-date]').forEach(function (el) { self.markDay(el); });
                },
                fmt: function (d) {
                    try { return new Date(d + 'T00:00:00').toLocaleDateString(this.locale, { weekday: 'short', day: 'numeric', month: 'short' }); }
                    catch (e) { return d; }
                },
                rangeLabel: function () {
                    return this.nights ? (this.fmt(this.arrival) + ' → ' + this.fmt(this.departure) + ' · ' + this.nights + ' ' + (this.nights === 1 ? this.nightLabel : this.nightsLabel)) : '';
                },
                money: function (cents) {
                    if (cents === null || cents === undefined) return '';
                    return (this.currency || 'EUR') + ' ' + (cents / 100).toFixed(2);
                },
                fetchQuote: function () {   // public base-only quote — accommodation + deposit, no party
                    let self = this;
                    let arrival = self.arrival, departure = self.departure;
                    self.loadingQuote = true; self.quote = null;
                    fetch(self.quoteEndpoint, {
                        method: 'POST', credentials: 'same-origin',
                        headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                        body: JSON.stringify({ arrival: arrival, departure: departure })
                    })
                        .then(function (r) { return r.json().then(function (res) { return { ok: r.ok, status: r.status, res: res }; }); })
                        .then(function (out) {
                            if (self.arrival !== arrival || self.departure !== departure) return;
                            self.loadingQuote = false;
                            if (out.ok) { self.quote = (out.res && out.res.data && out.res.data.quote) || null; return; }
                            self.quoteFailed(out.status);
                        })
                        .catch(function () {
                            if (self.arrival !== arrival || self.departure !== departure) return;
                            self.loadingQuote = false;
                            self.quoteFailed(0);
                        });
                },
                quoteFailed: function (status) {
                    this.arrival = ''; this.departure = ''; this.nights = 0;
                    this.quote = null;
                    if (this.calendar) { this.calendar.set({ selectedDates: [] }, { month: false, year: false }); }
                    this.refreshMarks();
                    if (window.contabaiToast) { contabaiToast(contabaiStatusText(status, this.quoteErr), 'danger'); }
                },
                startBooking: function () {
                    if (! this.isLoggedIn) { window.location.href = this.loginUrl; return; }
                    if (! this.nights) { return; }
                    window.location.href = this.bookUrl
                        + '?listing=' + encodeURIComponent(this.listingId)
                        + '&arrival=' + encodeURIComponent(this.arrival)
                        + '&departure=' + encodeURIComponent(this.departure);
                },
                init: function () {
                    let self = this;
                    if (! window.VanillaCalendar) { setTimeout(function () { self.init(); }, 50); return; }
                    self.cols = self.monthsForWidth();
                    self.calendar = new window.VanillaCalendar(self.$refs.cal, self.options(self.cols));
                    self.calendar.init();
                    window.addEventListener('resize', function () {
                        let months = self.monthsForWidth();
                        if (months !== self.cols) { self.cols = months; self.calendar.set(self.options(months), { month: false, year: false, dates: false }); }
                    });
                }
            };
        });
    });
    </script>

    </div>
    <aside class="hidden lg:sticky lg:top-24 lg:block">
        <div class="rounded-2xl border border-neutral-200 bg-white p-6">
            <p class="text-sm text-neutral-500"><?php echo esc_html__('from', 'contabai'); ?> <strong class="contabai-book-price text-[34px] font-semibold leading-none text-neutral-900"><?php echo esc_html($priceLabel()); ?></strong> / <?php echo esc_html__('night', 'contabai'); ?></p>
            <button type="button" x-on:click="$refs.cal.scrollIntoView({ behavior: 'smooth', block: 'center' })" class="mt-5 grid w-full grid-cols-2 overflow-hidden rounded-xl border border-neutral-300 text-left transition hover:border-neutral-400">
                <span class="flex min-w-0 flex-col gap-0.5 border-r border-neutral-300 px-3.5 py-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-neutral-500"><?php echo esc_html__('Arrival', 'contabai'); ?></span>
                    <span class="truncate text-[15px] font-medium" x-bind:class="arrival ? 'text-neutral-900' : 'text-neutral-400'" x-text="arrival ? fmt(arrival) : '<?php echo esc_js(__('Pick a date', 'contabai')); ?>'"><?php echo esc_html__('Pick a date', 'contabai'); ?></span>
                </span>
                <span class="flex min-w-0 flex-col gap-0.5 px-3.5 py-3">
                    <span class="text-xs font-semibold uppercase tracking-wider text-neutral-500"><?php echo esc_html__('Departure', 'contabai'); ?></span>
                    <span class="truncate text-[15px] font-medium" x-bind:class="departure ? 'text-neutral-900' : 'text-neutral-400'" x-text="departure ? fmt(departure) : '<?php echo esc_js(__('Pick a date', 'contabai')); ?>'"><?php echo esc_html__('Pick a date', 'contabai'); ?></span>
                </span>
            </button>
            <button type="button" x-show="! nights" x-on:click="$refs.cal.scrollIntoView({ behavior: 'smooth', block: 'center' })" class="contabai-accent-bg mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3.5 text-sm font-semibold text-white"><?php echo \Contabai\Heroicon::outline('calendar-days', 'w-4 h-4'); ?><?php echo esc_html__('Check availability', 'contabai'); ?></button>
            <button type="button" x-show="nights" x-cloak x-on:click="startBooking()" class="contabai-accent-bg mt-3 inline-flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3.5 text-sm font-semibold text-white">
                <span x-show="isLoggedIn" class="inline-flex items-center gap-2"><?php echo \Contabai\Heroicon::outline('calendar-days', 'w-4 h-4'); ?><?php echo esc_html__('Book now', 'contabai'); ?></span>
                <span x-show="! isLoggedIn" class="inline-flex items-center gap-2"><?php echo \Contabai\Heroicon::outline('arrow-right-on-rectangle', 'w-4 h-4'); ?><?php echo esc_html__('Log in', 'contabai'); ?></span>
            </button>
            <template x-if="! isLoggedIn">
                <p class="mt-3 flex items-start gap-1 text-xs text-neutral-500"><?php echo \Contabai\Heroicon::outline('lock-closed', 'w-4 h-4 shrink-0'); ?> <?php echo esc_html__('Booking requires a verified account', 'contabai'); ?></p>
            </template>
            <div class="mt-5 border-t border-neutral-200 pt-4 text-sm">
                <dl class="m-0 flex flex-col gap-3">
                    <div x-show="nights" x-cloak class="flex justify-between gap-3">
                        <dt class="text-neutral-700" x-text="nights + ' ' + (nights === 1 ? nightLabel : nightsLabel)"></dt>
                        <dd class="m-0 font-semibold text-neutral-900" x-text="quote ? money(quote.accommodation_cents) : '…'"></dd>
                    </div>
                </dl>
                <?php if ($costDetails): ?>
                    <button type="button" x-on:click="showDetails = ! showDetails" x-bind:aria-expanded="showDetails ? 'true' : 'false'" class="mt-1 flex w-full items-center justify-between gap-2 py-2.5 text-left font-medium text-neutral-700">
                        <?php echo esc_html__('Additional costs', 'contabai'); ?>
                        <span class="text-neutral-400 transition" x-bind:class="showDetails ? 'rotate-180' : ''"><?php echo \Contabai\Heroicon::outline('chevron-down', 'w-4 h-4'); ?></span>
                    </button>
                    <div x-show="showDetails" x-collapse x-cloak>
                        <dl class="m-0 flex flex-col gap-3 pb-1 pt-2"><?php echo $costList . $depositRow; ?></dl>
                        <?php echo $notIncludedBox; ?>
                    </div>
                <?php endif; ?>
                <dl class="m-0 mt-3 flex flex-col gap-3"><?php echo $totalRow; ?></dl>
            </div>
            <?php if ($hostName !== ''): ?>
                <p class="mt-5 text-sm leading-relaxed text-neutral-500"><?php echo esc_html(sprintf(__('You book directly with %s. After your request you will receive the confirmation and payment details from the host.', 'contabai'), $hostName)); ?></p>
            <?php endif; ?>
            <?php if (! empty($host['host_id'])): ?>
                <a href="#contabai-host" class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-neutral-300 bg-white px-5 py-3 text-sm font-semibold text-neutral-800 no-underline transition hover:bg-neutral-50"><?php echo \Contabai\Heroicon::outline('chat-bubble-left-right', 'w-4 h-4'); ?><?php echo esc_html__('Chat with the host', 'contabai'); ?></a>
            <?php endif; ?>
            <div class="mt-5 flex flex-col gap-1 border-t border-neutral-200 pt-4 text-center text-xs text-neutral-500">
                <?php if (! empty($listing['min_nights']) || ! empty($listing['max_nights'])): ?>
                    <p><?php echo esc_html(__('Length of stay', 'contabai') . ': ' . sprintf(__('%1$s–%2$s nights', 'contabai'), (int) ($listing['min_nights'] ?? 0), (int) ($listing['max_nights'] ?? 0))); ?></p>
                <?php endif; ?>
                <p><?php echo esc_html(__('Check-in / Check-out', 'contabai') . ': ' . $formatHour($listing['checkin_from_hour'] ?? 0) . ' — ' . $formatHour($listing['checkout_by_hour'] ?? 0)); ?></p>
            </div>
        </div>
    </aside>
    </div>

</div>
