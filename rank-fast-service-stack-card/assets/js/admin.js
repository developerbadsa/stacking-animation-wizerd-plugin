/* Rank Fast Service Stack Card — admin scripts
 * Plugin credit: Rank Fast by Rahim Badsa
 */
(function ($) {
    'use strict';

    $(function () {
        // -------------------------------------------------------
        // Color picker
        // -------------------------------------------------------
        if ($.fn.wpColorPicker) {
            $('.rfsstack-color').wpColorPicker();
        }

        // -------------------------------------------------------
        // Copy shortcode
        // -------------------------------------------------------
        $('#rfsstack-copy-shortcode').on('click', function () {
            var $input = $('#rfsstack-shortcode-input');
            var $btn   = $(this);
            var input  = $input.get(0);

            if (!input) return;

            input.focus();
            input.select();
            input.setSelectionRange(0, 9999);

            var copied = false;

            try {
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText($input.val());
                    copied = true;
                } else {
                    copied = document.execCommand('copy');
                }
            } catch (err) {
                copied = false;
            }

            var original = $btn.text();
            $btn.text(copied ? 'Copied!' : 'Copy failed');

            setTimeout(function () {
                $btn.text(original);
            }, 1400);
        });

        // -------------------------------------------------------
        // Card collapse / expand
        // -------------------------------------------------------
        $('.rfsstack-card .rfsstack-card-header').on('click', function (e) {
            // Don't collapse when clicking interactive elements inside the header.
            if ($(e.target).closest('input, textarea, select, a').length) return;

            var $card = $(this).closest('.rfsstack-card');
            $card.toggleClass('is-collapsed');

            var $toggle = $card.find('.rfsstack-toggle');
            $toggle.attr('aria-expanded', $card.hasClass('is-collapsed') ? 'false' : 'true');
        });

        // -------------------------------------------------------
        // Media uploader (per card)
        // -------------------------------------------------------
        var mediaTitle  = (window.rfsstackAdmin && rfsstackAdmin.mediaTitle)  || 'Select or Upload Card Image';
        var mediaButton = (window.rfsstackAdmin && rfsstackAdmin.mediaButton) || 'Use this image';

        $(document).on('click', '.rfsstack-pick-image', function (e) {
            e.preventDefault();

            var $btn     = $(this);
            var $row     = $btn.closest('.rfsstack-media-row');
            var $url     = $row.find('.rfsstack-image-url');
            var $preview = $row.parent().find('.rfsstack-image-preview');

            if (typeof wp === 'undefined' || !wp.media) {
                window.alert('WordPress media library is not available.');
                return;
            }

            var frame = wp.media({
                title:    mediaTitle,
                button:   { text: mediaButton },
                library:  { type: ['image'] },
                multiple: false
            });

            frame.on('select', function () {
                var attachment = frame.state().get('selection').first().toJSON();
                if (!attachment || !attachment.url) return;

                $url.val(attachment.url).trigger('change');

                $preview.empty();
                $('<img />', { src: attachment.url, alt: '' }).appendTo($preview);
            });

            frame.open();
        });

        $(document).on('click', '.rfsstack-clear-image', function (e) {
            e.preventDefault();

            var $row     = $(this).closest('.rfsstack-media-row');
            var $url     = $row.find('.rfsstack-image-url');
            var $preview = $row.parent().find('.rfsstack-image-preview');

            $url.val('').trigger('change');
            $preview.empty();
        });

        // Live preview when typing/pasting a URL.
        $(document).on('change input', '.rfsstack-image-url', function () {
            var $input   = $(this);
            var url      = ($input.val() || '').trim();
            var $preview = $input.closest('.rfsstack-media-row').parent().find('.rfsstack-image-preview');

            $preview.empty();

            if (url) {
                $('<img />', {
                    src: url,
                    alt: '',
                    on:  { error: function () { $(this).remove(); } }
                }).appendTo($preview);
            }
        });
    });
})(jQuery);
