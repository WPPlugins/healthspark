/**
 * HealthSpark Admin JavaScript (XSS-safe DOM rendering)
 */
(function($) {
    'use strict';

    var SV = {
        init: function() {
            this.bindEvents();
        },

        bindEvents: function() {
            $('#healthspark-scan-btn, #healthspark-welcome-scan-btn').on('click', this.runScan.bind(this));
            $(document).on('click', '.healthspark-toggle-passed', this.togglePassed);
            $(document).on('click', '.healthspark-fix-btn', this.runFix.bind(this));
        },

        runScan: function(e) {
            e.preventDefault();
            var $btn = $(e.currentTarget);

            $('#healthspark-scanning').fadeIn(200);
            $('#healthspark-welcome').hide();
            $btn.addClass('is-scanning').prop('disabled', true);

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
                    if (response && response.success) {
                        $bar.css({
                            animation: 'none',
                            width: '100%',
                            transition: 'width 0.3s ease'
                        });

                        setTimeout(function() {
                            $('#healthspark-scanning').fadeOut(300, function() {
                                window.location.reload();
                            });
                        }, 600);
                    } else {
                        SV.showError((response && response.data) || healthsparkData.i18n.error);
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
            var originalHtml = $btn.html();

            $btn.prop('disabled', true).text((healthsparkData.i18n && healthsparkData.i18n.fixing) || 'Fixing...');

            $.ajax({
                url: healthsparkData.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'healthspark_run_fix',
                    nonce: healthsparkData.nonce,
                    issue_id: issueId
                },
                success: function(response) {
                    if (response && response.success) {
                        var $box = $('<div class="healthspark-fix-success"></div>');
                        $box.text('\u2713 ' + ((response.data && response.data.message) || 'Fixed!'));

                        if (response.data && response.data.edit_url) {
                            $box.append(' ');
                            var $link = $('<a></a>')
                                .attr('href', response.data.edit_url)
                                .attr('target', '_blank')
                                .attr('rel', 'noopener noreferrer')
                                .text(response.data.edit_label || 'Edit page');
                            $box.append($link);
                        }

                        $result.empty().append($box).slideDown(200);
                        $btn.text('\u2713 ' + ((healthsparkData.i18n && healthsparkData.i18n.fixed) || 'Fixed')).addClass('healthspark-fix-btn--done');

                        setTimeout(function() {
                            $issue.css({
                                opacity: '0.55',
                                'border-left-color': '#10b981',
                                background: '#f0fdf4'
                            });
                        }, 1000);
                    } else {
                        var $err = $('<div class="healthspark-fix-error"></div>');
                        $err.text('\u26A0 ' + ((response && response.data) || 'Fix failed.'));
                        $result.empty().append($err).slideDown(200);
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                },
                error: function() {
                    var $err = $('<div class="healthspark-fix-error"></div>');
                    $err.text('\u26A0 ' + ((healthsparkData.i18n && healthsparkData.i18n.error) || 'An error occurred.'));
                    $result.empty().append($err).slideDown(200);
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        },

        showError: function(message) {
            $('#healthspark-scanning').fadeOut(200);
            window.alert(String(message || 'An error occurred.'));
        }
    };

    $(document).ready(function() {
        SV.init();
    });

})(jQuery);
