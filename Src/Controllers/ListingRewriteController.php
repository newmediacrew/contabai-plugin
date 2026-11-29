<?php

namespace Contabai\Controllers;

class ListingRewriteController
{

    public static function listing_url(array $listing): string
    {
        $id = (int) ($listing['id'] ?? 0);
        $country = str_replace('_', '-', sanitize_title((string) ($listing['country_name'] ?? $listing['country'] ?? '')));
        $region = str_replace('_', '-', sanitize_title((string) ($listing['region_name'] ?? $listing['region'] ?? '')));
        $titleSlug = sanitize_title((string) ($listing['title'] ?? ''));

        return home_url('/' . CONTABAI_LISTING_PAGE_SLUG . '/' . $country . '/' . $region . '/' . $titleSlug . '-' . $id);
    }

    public function __construct()
    {
        add_filter('query_vars', [$this, 'add_query_var']);
        add_action('init', [$this, 'add_rewrite_rule']);
        add_action('template_redirect', [$this, 'handle_template_redirect']);
        add_filter('redirect_canonical', [$this, 'disable_canonical_redirect'], 10, 2);
        add_action('update_option_contabai_listing_page_slug', [$this, 'invalidate_rewrite_cache']);
    }

    public function add_query_var(array $vars): array
    {
        $vars[] = 'contabai_listing_id';
        $vars[] = 'contabai_short_listing_id';
        $vars[] = 'contabai_review_booking_id';

        return $vars;
    }

    public function add_rewrite_rule(): void
    {
        add_rewrite_rule('^contabai-listing-link/([0-9]+)/?$', 'index.php?contabai_short_listing_id=$matches[1]', 'top');
        add_rewrite_rule('^contabai-review-link/([0-9]+)/?$', 'index.php?contabai_review_booking_id=$matches[1]', 'top');

        $listing_page = get_page_by_path(CONTABAI_LISTING_PAGE_SLUG);
        if ($listing_page) {

            add_rewrite_rule(
                '^' . CONTABAI_LISTING_PAGE_SLUG . '/(.+)-([0-9]+)/?$',
                'index.php?page_id=' . $listing_page->ID . '&contabai_listing_id=$matches[2]',
                'top'
            );
        }

        $version = (string) get_file_data(CONTABAI_PLUGIN_DIR . 'contabai.php', ['Version' => 'Version'])['Version'];
        if (get_option('contabai_rewrite_version') !== $version) {
            update_option('contabai_rewrite_version', $version);
            delete_option('rewrite_rules');
        }
    }

    public function handle_template_redirect(): void
    {
        $reviewId = (int) get_query_var('contabai_review_booking_id');
        if ($reviewId > 0) {
            wp_safe_redirect(add_query_arg('booking', $reviewId, home_url('/' . CONTABAI_BOOKINGS_PAGE_SLUG . '/')), 302);
            exit;
        }

        $shortId = (int) get_query_var('contabai_short_listing_id');
        if ($shortId > 0) {
            [$data] = ListingController::get($shortId);
            $listing = $data['data']['listing'] ?? null;
            $target = ($listing && ListingController::hostAllows($listing))
                ? self::listing_url($listing)
                : home_url('/' . CONTABAI_LISTINGS_PAGE_SLUG);
            wp_safe_redirect($target, 302);
            exit;
        }

        if (! is_page(CONTABAI_LISTING_PAGE_SLUG)) {
            return;
        }

        $id = (int) get_query_var('contabai_listing_id');

        if ($id < 1) {
            wp_safe_redirect(home_url('/' . CONTABAI_LISTINGS_PAGE_SLUG), 302);
            exit;
        }

        [$data] = ListingController::get($id);
        $listing = $data['data']['listing'] ?? null;
        if ($listing && ListingController::hostAllows($listing)) {
            $canonical = self::listing_url($listing);
            $canonicalPath = untrailingslashit((string) parse_url($canonical, PHP_URL_PATH));
            $currentPath = untrailingslashit((string) strtok($_SERVER['REQUEST_URI'] ?? '', '?'));
            if ($currentPath !== $canonicalPath) {
                wp_safe_redirect($canonical, 301);
                exit;
            }
        }
    }

    public function disable_canonical_redirect($redirect_url, $requested_url): mixed
    {
        if (get_query_var('contabai_short_listing_id') || get_query_var('contabai_review_booking_id')) {
            return false;
        }

        if (is_page(CONTABAI_LISTING_PAGE_SLUG) && get_query_var('contabai_listing_id')) {
            return false;
        }

        return $redirect_url;
    }

    public function invalidate_rewrite_cache(): void
    {
        delete_option('rewrite_rules');
    }
}
