/**
 * Giga Checkout Optimizer - Admin JavaScript
 *
 * Keeps the admin workspace responsive while coordinating preset actions,
 * sortable field order, and live studio coverage feedback.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

(function($) {
    'use strict';

    const config = window.giga_co_admin || {};
    const strings = config.strings || {};
    const raf = window.requestAnimationFrame || function(callback) {
        return window.setTimeout(callback, 16);
    };

    const GigaCOAdmin = {
        init: function() {
            this.$form = $('#giga-co-settings-form');
            this.uiRefreshHandle = null;
            this.relocateExternalNotices();
            this.bindPresetActions();
            this.bindResetButton();
            this.bindFormState();
            this.initSortableLists();
            this.refreshUi();
        },

        relocateExternalNotices: function() {
            const $dock = $('#giga-co-global-notice-stack');

            if (!$dock.length) {
                return;
            }

            const selector = [
                '#wpbody-content > .notice:not(.giga-co-notice)',
                '#wpbody-content > .update-nag',
                '#wpbody-content > .error:not(.giga-co-notice)',
                '#wpbody-content > .updated:not(.giga-co-notice)',
                '.giga-co-admin-wrap .notice:not(.giga-co-notice)',
                '.giga-co-admin-wrap .update-nag',
                '.giga-co-admin-wrap .error:not(.giga-co-notice)',
                '.giga-co-admin-wrap .updated:not(.giga-co-notice)'
            ].join(', ');
            const $notices = $(selector).filter(function() {
                return !$(this).closest('#giga-co-global-notice-stack').length;
            });

            if (!$notices.length) {
                return;
            }

            const $body = $dock.find('.giga-co-global-notice-body');

            $notices.each(function() {
                $(this).addClass('giga-co-external-notice');
                $body.append(this);
            });

            $dock.prop('hidden', false);
        },

        bindPresetActions: function() {
            $(document).on('click', '.giga-co-preset-card', function(event) {
                if ($(event.target).closest('button, a').length) {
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
                    GigaCOAdmin.scheduleUiRefresh();
                }, 0);
            });

            $(document).on('click', '[name="giga_co_reset_defaults"]', function(event) {
                if (!window.confirm(strings.confirm_restore_defaults || 'Restore the plugin defaults?')) {
                    event.preventDefault();
                }
            });
        },

        bindFormState: function() {
            if (!this.$form.length) {
                return;
            }

            $(document).on('change input', '#giga-co-settings-form :input', function() {
                GigaCOAdmin.setDirtyState(true);
                GigaCOAdmin.scheduleUiRefresh();
            });

            this.$form.on('submit', function() {
                GigaCOAdmin.updateSaveState(strings.saving_state || 'Saving changes...', false);
            });
        },

        initSortableLists: function() {
            const $lists = $('[data-giga-co-sortable]');

            if (!$lists.length || !$.fn.sortable) {
                return;
            }

            $lists.sortable({
                handle: '.giga-co-sort-handle',
                placeholder: 'giga-co-sortable-placeholder',
                update: function() {
                    GigaCOAdmin.setDirtyState(true);
                    GigaCOAdmin.scheduleUiRefresh();
                }
            });
        },

        scheduleUiRefresh: function() {
            if (this.uiRefreshHandle) {
                return;
            }

            this.uiRefreshHandle = raf(function() {
                GigaCOAdmin.uiRefreshHandle = null;
                GigaCOAdmin.refreshUi();
            });
        },

        refreshUi: function() {
            this.updateCounts();
            this.updateFeatureCardStates();
            this.updateWorkspaceMetrics();
            this.updateMultistepPreview();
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

        getFeatureCount: function() {
            return $('[data-giga-co-feature-toggle]:checked').length;
        },

        getFeatureTotal: function() {
            return Math.max($('[data-giga-co-feature-toggle]').length, 1);
        },

        getRemovedCount: function() {
            return $('[data-giga-co-remove-toggle]:checked').length;
        },

        getRemovedTotal: function() {
            return Math.max($('[data-giga-co-remove-toggle]').length, 1);
        },

        getBadgeCount: function() {
            return $('[data-giga-co-badge-toggle]:checked').length;
        },

        getBadgeTotal: function() {
            return Math.max($('[data-giga-co-badge-toggle]').length, 1);
        },

        isMultistepEnabled: function() {
            return $('[name="giga_co_multistep_enabled"]').is(':checked');
        },

        isConsentEnabled: function() {
            return $('[name="giga_co_email_capture_consent_enabled"]').is(':checked');
        },

        getPercentage: function(current, total) {
            if (!total) {
                return 0;
            }

            return Math.round((current / total) * 100);
        },

        getRecoveryState: function() {
            if (this.isMultistepEnabled() && this.isConsentEnabled()) {
                return {
                    label: strings.recovery_active || 'Active',
                    value: strings.recovery_live || 'Live',
                    percentage: 100,
                    description: strings.recovery_description_active || 'Guided checkout and opt-in email save are both active, so the recovery prompt can appear without automatic capture.'
                };
            }

            if (this.isConsentEnabled()) {
                return {
                    label: strings.recovery_configured || 'Configured',
                    value: strings.recovery_consent_ready || 'Consent ready',
                    percentage: 70,
                    description: strings.recovery_description_configured || 'Opt-in email save is configured, but multi-step checkout is off so the recovery prompt is not currently surfaced.'
                };
            }

            return {
                label: strings.recovery_off || 'Off',
                value: strings.recovery_not_collecting || 'Not collecting',
                percentage: 25,
                description: strings.recovery_description_off || 'No checkout emails are stored today. The recovery foundation exists, but it is intentionally inactive.'
            };
        },

        updateCounts: function() {
            $('[data-giga-co-feature-count]').text(this.getFeatureCount());
            $('[data-giga-co-removed-count]').text(this.getRemovedCount());
            $('[data-giga-co-badge-count]').text(this.getBadgeCount());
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

        updateWorkspaceMetrics: function() {
            const featureCount = this.getFeatureCount();
            const removedCount = this.getRemovedCount();
            const badgeCount = this.getBadgeCount();
            const recoveryState = this.getRecoveryState();
            const signals = {
                modules: {
                    value: featureCount + ' / ' + this.getFeatureTotal(),
                    percentage: this.getPercentage(featureCount, this.getFeatureTotal())
                },
                fields: {
                    value: removedCount + ' / ' + this.getRemovedTotal(),
                    percentage: this.getPercentage(removedCount, this.getRemovedTotal())
                },
                badges: {
                    value: badgeCount + ' / ' + this.getBadgeTotal(),
                    percentage: this.getPercentage(badgeCount, this.getBadgeTotal())
                },
                recovery: recoveryState
            };
            const score = Math.round((signals.modules.percentage + signals.fields.percentage + signals.badges.percentage + signals.recovery.percentage) / 4);

            $('[data-giga-co-score-value]').text(score + '%');
            $('[data-giga-co-score-label]').text(score + '%');
            $('[data-giga-co-summary-score]').text(score + '%');
            $('[data-giga-co-summary-modules]').text(featureCount + '/' + this.getFeatureTotal());
            this.setMeter($('[data-giga-co-score-fill]'), score);

            this.updateSignal('modules', signals.modules);
            this.updateSignal('fields', signals.fields);
            this.updateSignal('badges', signals.badges);
            this.updateSignal('recovery', signals.recovery);

            $('[data-giga-co-recovery-summary]').text(recoveryState.value);
            $('[data-giga-co-recovery-description]').text(recoveryState.description);
            $('[data-giga-co-recovery-state], [data-giga-co-recovery-panel-state]').each(function() {
                GigaCOAdmin.setPillState($(this), recoveryState.label, 'Active' === recoveryState.label);
            });
        },

        updateSignal: function(key, signal) {
            $('[data-giga-co-signal-value="' + key + '"]').text(signal.value);
            this.setMeter($('[data-giga-co-signal-fill="' + key + '"]'), signal.percentage);
        },

        updateMultistepPreview: function() {
            const $preview = $('[data-giga-co-progress-preview]');

            if (!$preview.length) {
                return;
            }

            const radiusMap = {
                soft: '18px',
                rounded: '12px',
                pill: '999px'
            };
            const indexRadiusMap = {
                circle: '50%',
                square: '10px',
                pill: '999px'
            };
            const accent = $('[name="giga_co_multistep_style[accent]"]').val() || '#1d7a63';
            const activeSurface = $('[name="giga_co_multistep_style[active_surface]"]').val() || '#eef6f3';
            const inactiveSurface = $('[name="giga_co_multistep_style[inactive_surface]"]').val() || '#f7f6f3';
            const radius = $('[name="giga_co_multistep_style[radius]"]').val() || 'soft';
            const indexShape = $('[name="giga_co_multistep_style[index_shape]"]').val() || 'circle';

            $preview.css({
                '--giga-progress-accent': accent,
                '--giga-progress-active-surface': activeSurface,
                '--giga-progress-inactive-surface': inactiveSurface,
                '--giga-progress-radius': radiusMap[radius] || radiusMap.soft,
                '--giga-progress-index-radius': indexRadiusMap[indexShape] || indexRadiusMap.circle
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

        setMeter: function($elements, percentage) {
            $elements.css('width', percentage + '%');
        },

        setPillState: function($element, label, isLive) {
            $element
                .text(label)
                .toggleClass('giga-co-status-pill-live', !!isLive)
                .toggleClass('giga-co-status-pill-muted', !isLive);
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
