<div x-data="contabaiConsent()" x-show="open" x-cloak
     role="region" aria-label="<?php esc_attr_e('Cookie consent', 'contabai'); ?>"
     class="contabai-consent"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-3"
     x-transition:enter-end="opacity-100 translate-y-0"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0 translate-y-3">
    <div class="contabai-consent-card rounded-2xl border border-neutral-200 bg-white text-sm text-neutral-700">
        <p class="m-0 min-w-0 flex-1 leading-relaxed">
            <?php esc_html_e('We use cookies from Google Analytics to see how visitors find and use this site. They are only set if you accept.', 'contabai'); ?>
            <?php if ($privacyUrl !== '') : ?>
                <a href="<?php echo esc_url($privacyUrl); ?>" class="font-medium text-neutral-900 underline underline-offset-2"><?php esc_html_e('Privacy', 'contabai'); ?></a>
            <?php endif; ?>
        </p>
        <div class="contabai-consent-actions">
            <button type="button" x-on:click="accept()" class="contabai-consent-btn">
                <?php echo \Contabai\Heroicon::outline('check', 'w-4 h-4'); ?>
                <span><?php esc_html_e('Accept', 'contabai'); ?></span>
            </button>
            <button type="button" x-on:click="decline()" class="contabai-consent-btn">
                <?php echo \Contabai\Heroicon::outline('x-mark', 'w-4 h-4'); ?>
                <span><?php esc_html_e('Decline', 'contabai'); ?></span>
            </button>
        </div>
    </div>
</div>
<script>
document.addEventListener('alpine:init', function () {
    Alpine.data('contabaiConsent', function () {
        return {
            open: false,
            init: function () {
                const self = this;
                self.open = self.choice() === '';
                document.addEventListener('click', function (e) {
                    const link = e.target.closest('a[href$="#cookie-settings"]');
                    if (! link) { return; }
                    e.preventDefault();
                    self.open = true;
                });
            },
            choice: function () {
                const entry = document.cookie.split('; ').find(function (part) { return part.indexOf('contabai_consent=') === 0; });
                return entry ? entry.slice('contabai_consent='.length) : '';
            },
            store: function (value) {
                document.cookie = 'contabai_consent=' + value + '; max-age=' + (180 * 24 * 60 * 60) + '; path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
            },
            accept: function () {
                this.store('granted');
                this.open = false;
                window.contabaiLoadGoogleTag();
            },
            decline: function () {
                const wasGranted = this.choice() === 'granted' || window.contabaiGoogleTagLoaded === true;
                this.store('denied');
                this.open = false;
                if (! wasGranted) { return; }
                const names = document.cookie.split('; ').map(function (part) { return part.split('=')[0]; }).filter(function (name) { return name.indexOf('_ga') === 0 || name === '_gid'; });
                const labels = location.hostname.split('.');
                const domains = [''];
                for (let index = 0; index < labels.length - 1; index++) {
                    domains.push('; domain=.' + labels.slice(index).join('.'));
                }
                names.forEach(function (name) {
                    domains.forEach(function (domain) {
                        document.cookie = name + '=; max-age=0; path=/' + domain;
                    });
                });
                location.reload();
            }
        };
    });
});
</script>
