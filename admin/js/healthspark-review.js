jQuery(function($) {
            $('.healthspark-dismiss-review').on('click', function() {
                $.post(ajaxurl, {
                    action: 'healthspark_dismiss_review',
                    nonce: $(this).data('nonce')
                });
                $(this).closest('.healthspark-review-notice').fadeOut();
            });
            $('.healthspark-remind-later').on('click', function() {
                $.post(ajaxurl, {
                    action: 'healthspark_remind_later',
                    nonce: $(this).data('nonce')
                });
                $(this).closest('.healthspark-review-notice').fadeOut();
            });
        });
