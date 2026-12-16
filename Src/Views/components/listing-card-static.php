<?php
$itemUrl     = \Contabai\Controllers\ListingRewriteController::listing_url($item);
$itemPlace   = implode(' · ', array_filter([(string) ($item['country_name'] ?? ''), (string) ($item['region_name'] ?? ''), (string) ($item['area_name'] ?? '')]));
$itemReviews = (int) ($item['reviews']['count'] ?? 0);
?>
<div class="group block">
    <div class="relative aspect-[4/3] overflow-hidden rounded-2xl bg-neutral-100">
        <?php
        $badge_variant = 'bg-white/90 text-neutral-800  backdrop-blur';
        $badge_extra = 'pointer-events-none absolute left-2.5 top-2.5 z-20 capitalize';
        $badge_body = esc_html($propertyTypes[$item['property_type'] ?? ''] ?? ($item['property_type'] ?? ''));
        include \Contabai\View::path('components.badge');
        ?>
    </div>
    <a href="<?php echo esc_url($itemUrl); ?>" class="block pt-2.5 no-underline">
        <p class="contabai-seo-place truncate font-semibold text-neutral-900"><?php echo esc_html($item['title'] ?? ''); ?></p>
        <p class="truncate text-sm text-neutral-500"><?php echo esc_html($itemPlace); ?></p>
        <p class="mt-1 flex items-center gap-1 text-sm text-neutral-500">
            <?php if ($itemReviews > 0): ?>
                <span class="text-amber-400"><?php echo \Contabai\Heroicon::solid('star', 'w-4 h-4'); ?></span>
                <span class="font-medium text-neutral-900"><?php echo esc_html(number_format((float) $item['reviews']['average'], 1, '.', '')); ?></span>
                <span class="truncate">· <?php echo esc_html(sprintf(_n('%d review', '%d reviews', $itemReviews, 'contabai'), $itemReviews)); ?></span>
            <?php else: ?>
                <span class="truncate"><?php echo esc_html__('No reviews yet', 'contabai'); ?></span>
            <?php endif; ?>
        </p>
        <?php
        $itemGuests = (int) ($item['max_guests'] ?? 0);
        $itemBedrooms = (int) ($item['bedrooms'] ?? 0);
        $itemBathrooms = (int) ($item['bathrooms'] ?? 0);
        $itemFacts = [
            ['users', sprintf(_n('%d guest', '%d guests', $itemGuests, 'contabai'), $itemGuests)],
            ['home', sprintf(_n('%d bedroom', '%d bedrooms', $itemBedrooms, 'contabai'), $itemBedrooms)],
            ['home-modern', sprintf(_n('%d bathroom', '%d bathrooms', $itemBathrooms, 'contabai'), $itemBathrooms)],
        ];
        ?>
        <p class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-sm text-neutral-500">
            <?php foreach ($itemFacts as [$itemFactIcon, $itemFactText]): ?>
                <span class="inline-flex items-center gap-1"><?php echo \Contabai\Heroicon::outline($itemFactIcon, 'w-4 h-4 shrink-0 text-neutral-400'); ?><span><?php echo esc_html($itemFactText); ?></span></span>
            <?php endforeach; ?>
        </p>
        <div class="mt-2 flex items-baseline gap-1">
            <span class="text-sm text-neutral-500"><?php echo esc_html__('from', 'contabai'); ?></span>
            <span class="font-bold text-neutral-900"><?php echo esc_html(($item['currency'] ?? 'EUR') . ' ' . number_format(((int) ($item['from_price_cents'] ?? 0)) / 100, 2, '.', '')); ?></span>
            <span class="text-sm text-neutral-500"><?php echo esc_html__('/ night', 'contabai'); ?></span>
        </div>
    </a>
</div>
