/**
 * Giga Checkout Optimizer - Admin JavaScript
 *
 * Keeps the plugin settings UI lightweight and predictable.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

(function($) {
    'use strict';

    const config = window.giga_co_admin || {};
    const strings = config.strings || {};

    const GigaCOAdmin = {
        init: function() {
            this.$form = $('#giga-co-settings-form');
            this.bindTabNavigation();
            this.bindPresetActions();
            this.bindResetButton();
            this.bindFormState();
            this.restoreTabFromHash();
            this.updateCounts();
            this.updateFeatureCardStates();
        },

        bindTabNavigation: function() {
            $(document).on('click', '.giga-co-settings-tabs .nav-tab', function(event) {
                const target = $(this).data('tab');

                if (!target) {
                    return;
                }

                event.preventDefault();

                $('.giga-co-settings-tabs .nav-tab').removeClass('nav-tab-active');
                $('.giga-co-settings-panel').removeClass('active');

                $(this).addClass('nav-tab-active');
                $('#' + target).addClass('active');

                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, document.title, window.location.pathname + window.location.search + '#' + target);
                } else {
                    window.location.hash = target;
                }
            });
        },

        bindPresetActions: function() {
            $(document).on('click', '.giga-co-preset-card', function(event) {
                if ($(event.target).closest('button').length) {
                    return;
                }

                $(this).find('.giga-co-apply-preset').trigger('click');
            });

            $(document).on('click', '.giga-co-apply-preset', function(event) {
                event.preventDefault();

                const presetId = $(this).data('preset');

                if (!presetId) {
                    return;
                }

                GigaCOAdmin.applyPreset(presetId, $(this));
            });
        },

        bindResetButton: function() {
            $(document).on('click', '#giga-co-reset-settings', function(event) {
                if (!window.confirm(strings.confirm_reset || 'Reset the form changes?')) {
                    event.preventDefault();
                    return;
                }

                window.setTimeout(function() {
                    GigaCOAdmin.setDirtyState(false);
                    GigaCOAdmin.updateCounts();
                    GigaCOAdmin.updateFeatureCardStates();
                }, 0);
            });
        },

        bindFormState: function() {
            if (!this.$form.length) {
                return;
            }

            $(document).on('change input', '#giga-co-settings-form :input', function() {
                GigaCOAdmin.setDirtyState(true);
                GigaCOAdmin.updateCounts();
                GigaCOAdmin.updateFeatureCardStates();
            });

            this.$form.on('submit', function() {
                GigaCOAdmin.updateSaveState(strings.saving_state || 'Saving changes...', false);
            });
        },

        restoreTabFromHash: function() {
            const hash = window.location.hash ? window.location.hash.replace('#', '') : '';
            const $tab = $('.giga-co-settings-tabs .nav-tab[data-tab="' + hash + '"]');

            if ($tab.length) {
                $tab.trigger('click');
            }
        },

        applyPreset: function(presetId, $button) {
            const originalLabel = $button.text();

            $button.prop('disabled', true).text(strings.applying_preset || strings.apply_preset || originalLabel);

            $.post(config.ajax_url, {
                action: 'giga_co_apply_preset',
                nonce: config.preset_nonce,
                preset_id: presetId
            })
                .done(function(response) {
                    if (response && response.success) {
                        window.location.reload();
                        return;
                    }

                    GigaCOAdmin.showNotice('error', response && response.data && response.data.message ? response.data.message : (strings.ajax_error || 'Something went wrong.'));
                })
                .fail(function() {
                    GigaCOAdmin.showNotice('error', strings.ajax_error || 'Something went wrong.');
                })
                .always(function() {
                    $button.prop('disabled', false).text(originalLabel);
                });
        },

        updateCounts: function() {
            const featureCount = $('[data-giga-co-feature-toggle]:checked').length;
            const removedCount = $('[data-giga-co-remove-toggle]:checked').length;
            const badgeCount = $('[data-giga-co-badge-toggle]:checked').length;

            $('[data-giga-co-feature-count]').text(featureCount);
            $('[data-giga-co-removed-count]').text(removedCount);
            $('[data-giga-co-badge-count]').text(badgeCount);
        },

        updateFeatureCardStates: function() {
            $('[data-giga-co-feature-toggle]').each(function() {
                const $input = $(this);
                const $card = $input.closest('.giga-co-feature-card');
                const $state = $card.find('.giga-co-feature-card-state');
                const enabledLabel = $state.data('enabled-label') || 'Enabled';
                const disabledLabel = $state.data('disabled-label') || 'Disabled';
                const isEnabled = $input.is(':checked');

                $card.toggleClass('is-enabled', isEnabled);
                $card.toggleClass('is-disabled', !isEnabled);
                $state.text(isEnabled ? enabledLabel : disabledLabel);
            });
        },

        setDirtyState: function(isDirty) {
            this.updateSaveState(
                isDirty ? (strings.dirty_state || 'Unsaved changes') : (strings.clean_state || 'All changes saved'),
                isDirty
            );
        },

        updateSaveState: function(message, isDirty) {
            const $state = $('[data-giga-co-save-state]');

            if (!$state.length) {
                return;
            }

            $state.text(message);
            $state.toggleClass('is-dirty', !!isDirty);
        },

        showNotice: function(type, message) {
            $('.giga-co-inline-notice').remove();

            $('<div>', {
                'class': 'notice notice-' + type + ' is-dismissible giga-co-inline-notice giga-co-notice'
            })
                .append($('<p>').text(message))
                .insertAfter('.giga-co-page-hero');
        }
    };

    $(function() {
        GigaCOAdmin.init();
    });
})(jQuery);
