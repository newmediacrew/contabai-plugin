<?php

?>
<script>
window.contabaiCardHelpers = window.contabaiCardHelpers || function (config) {
    return {
        propertyTypes: config.propertyTypes || {},
        detailBase: config.detailBase || '',

        slides: function (listing) {
            return (listing.photos || []).slice(0, 4);
        },
        loopSlides: function (listing) {
            let slides = this.slides(listing);
            return slides.length > 1 ? slides.concat([slides[0]]) : slides;
        },
        typeLabel: function (listing) {
            return this.propertyTypes[listing.property_type] || listing.property_type;
        },
        countryName: function (listing) {
            return listing.country_name;
        },
        regionName: function (listing) {
            return listing.region_name;
        },
        areaName: function (listing) {
            return listing.area_name;
        },
        locationLabel: function (listing) {
            return [this.countryName(listing), this.regionName(listing), this.areaName(listing)]
                .filter(Boolean).join(' · ');
        },
        detailUrl: function (listing) {
            return this.detailBase + this.slugify(listing.country_name || listing.country).replace(/_/g, '-') + '/' + this.slugify(listing.region_name || listing.region).replace(/_/g, '-') + '/' + this.slugify(listing.title) + '-' + listing.id;
        },
        slugify: function (text) {
            return (text || '').toString().toLowerCase()
                .normalize('NFD').replace(/[̀-ͯ]/g, '')
                .replace(/&.+?;/g, '')
                .replace(/[\/.]/g, '-')
                .replace(/[^a-z0-9 _-]/g, '')
                .replace(/\s+/g, '-')
                .replace(/-+/g, '-')
                .replace(/(^-+|-+$)/g, '');
        },
        priceLabel: function (listing) {
            return (listing.currency || 'EUR') + ' ' + ((listing.from_price_cents || 0) / 100).toFixed(2);
        },
        reviewCount: function (listing) {
            return (listing.reviews && listing.reviews.count) || 0;
        },
        ratingLabel: function (listing) {
            return Number((listing.reviews && listing.reviews.average) || 0).toFixed(1);
        },
        reviewsLabel: function (listing) {
            let count = this.reviewCount(listing);
            if (count === 0) {
                return '<?php echo esc_js(__('No reviews yet', 'contabai')); ?>';
            }
            let label = count === 1
                ? '<?php echo esc_js(_n('%d review', '%d reviews', 1, 'contabai')); ?>'
                : '<?php echo esc_js(_n('%d review', '%d reviews', 2, 'contabai')); ?>';
            return '· ' + label.replace('%d', count);
        },
        guestsLabel: function (count) {
            return (count === 1
                ? '<?php echo esc_js(_n('%d guest', '%d guests', 1, 'contabai')); ?>'
                : '<?php echo esc_js(_n('%d guest', '%d guests', 2, 'contabai')); ?>').replace('%d', count);
        },
        detailsLabel: function (listing) {
            let bedrooms = listing.bedrooms || 0;
            let bathrooms = listing.bathrooms || 0;
            return [
                this.guestsLabel(listing.max_guests || 0),
                (bedrooms === 1
                    ? '<?php echo esc_js(_n('%d bedroom', '%d bedrooms', 1, 'contabai')); ?>'
                    : '<?php echo esc_js(_n('%d bedroom', '%d bedrooms', 2, 'contabai')); ?>').replace('%d', bedrooms),
                (bathrooms === 1
                    ? '<?php echo esc_js(_n('%d bathroom', '%d bathrooms', 1, 'contabai')); ?>'
                    : '<?php echo esc_js(_n('%d bathroom', '%d bathrooms', 2, 'contabai')); ?>').replace('%d', bathrooms)
            ].join(' · ');
        }
    };
};
</script>
