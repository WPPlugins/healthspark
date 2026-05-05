/**
 * HealthSpark Admin JavaScript
 */
(function($) {
    'use strict';

    var SV = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            // Scan buttons
            $('#healthspark-scan-btn, #healthspark-welcome-scan-btn').on('click', this.runScan.bind(this));

            // Toggle passed checks
            $(document).on('click', '.healthspark-toggle-passed', this.togglePassed);

            // Fix buttons
            $(document).on('click', '.healthspark-fix-btn', this.runFix.bind(this));
        },

        runScan: function(e) {
            e.preventDefault();
            var $btn = $(e.currentTarget);

            // Show scanning overlay
            $('#healthspark-scanning').fadeIn(200);
            $('#healthspark-welcome').hide();
            $btn.addClass('is-scanning').prop('disabled', true);

            // Reset progress bar animation
            var $bar = $('.healthspark-scanning__bar-fill');
            $bar.css({ width: 0, animation: 'none' });
            setTimeout(function() {
                $bar.css({ animation: '' });
            }, 10);

            $.ajax({
                url: healthsparkData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'healthspark_run_scan',
                    nonce: healthsparkData.nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Complete the progress bar
                        $bar.css({
                            animation: 'none',
                            width: '100%',
                            transition: 'width 0.3s ease'
                        });

                        setTimeout(function() {
                            $('#healthspark-scanning').fadeOut(300, function() {
                                // Reload the page to show fresh results
                                window.location.reload();
                            });
                        }, 600);
                    } else {
                        SV.showError(response.data || healthsparkData.i18n.error);
                    }
                },
                error: function() {
                    SV.showError(healthsparkData.i18n.error);
                },
                complete: function() {
                    $btn.removeClass('is-scanning').prop('disabled', false);
                }
            });
        },

        togglePassed: function(e) {
            e.preventDefault();
            var $btn = $(this);
            var $list = $btn.next('.healthspark-passed-list');

            $btn.toggleClass('is-open');
            $list.slideToggle(200);
        },

        runFix: function(e) {
            e.preventDefault();
            var $btn = $(e.currentTarget);
            var issueId = $btn.data('issue');
            var $issue = $btn.closest('.healthspark-issue');
            var $result = $issue.find('.healthspark-issue__fix-result');
            var originalText = $btn.html();

            // Disable button, show loading
            $btn.prop('disabled', true).html(
                '<svg class="healthspark-spin" xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 12a9 9 0 11-6.219-8.56"/></svg> Fixing...'
            );

            $.ajax({
                url: healthsparkData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'healthspark_run_fix',
                    nonce: healthsparkData.nonce,
                    issue_id: issueId
                },
                success: function(response) {
                    if (response.success) {
                        // Show success
                        $result.html(
                            '<div class="healthspark-fix-success">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg> ' +
                            (response.data.message || 'Fixed!') +
                            '</div>'
                        ).slideDown(200);

                        // Change button to fixed state
                        $btn.html('✓ Fixed').addClass('healthspark-fix-btn--done');

                        // Fade out the issue after delay
                        setTimeout(function() {
                            $issue.css({
                                'opacity': '0.5',
                                'border-left-color': '#10b981',
                                'background': '#f0fdf4'
                            });
                        }, 1000);
                    } else {
                        $result.html(
                            '<div class="healthspark-fix-error">' +
                            '⚠ ' + (response.data || 'Fix failed.') +
                            '</div>'
                        ).slideDown(200);
                        $btn.prop('disabled', false).html(originalText);
                    }
                },
                error: function() {
                    $result.html(
                        '<div class="healthspark-fix-error">⚠ An error occurred.</div>'
                    ).slideDown(200);
                    $btn.prop('disabled', false).html(originalText);
                }
            });
        },

        showError: function(message) {
            $('#healthspark-scanning').fadeOut(200);
            alert(message);
        }
    };

    $(document).ready(function() {
        SV.init();
    });

})(jQuery);
