/**
 * Giga Checkout Optimizer - Frontend Runtime
 *
 * Applies lightweight checkout enhancements for classic and block checkout.
 *
 * @package Giga_Checkout_Optimizer
 * @since 1.0.0
 */

(function() {
    'use strict';

    const config = window.giga_co_frontend || {};

    if (!document.body || !Object.keys(config).length) {
        return;
    }

    const SELECTORS = {
        checkoutRoot: [
            '.wp-block-woocommerce-checkout',
            '.wc-block-checkout',
            '.woocommerce-checkout',
            'form.checkout'
        ],
        email: [
            '#billing_email_field',
            'input[name="billing_email"]',
            '#billing-email',
            '.wc-block-components-address-form__email input'
        ],
        phone: [
            '#billing_phone_field',
            'input[name="billing_phone"]',
            '#billing-phone',
            '.wc-block-components-address-form__phone input',
            'input[name="phone"]'
        ],
        company: [
            '#billing_company_field',
            '#shipping_company_field',
            'input[name="billing_company"]',
            'input[name="shipping_company"]',
            '#billing-company',
            '#shipping-company',
            '.wc-block-components-address-form__company input'
        ],
        address2: [
            '#billing_address_2_field',
            '#shipping_address_2_field',
            'input[name="billing_address_2"]',
            'input[name="shipping_address_2"]',
            '#billing-address_2',
            '#shipping-address_2',
            '.wc-block-components-address-form__address_2 input'
        ],
        orderNotes: [
            '#order_comments_field',
            'textarea[name="order_comments"]',
            '#order_comments',
            '.wc-block-components-checkout-step--additional-information',
            '.wc-block-components-checkout-step--order-notes',
            '[data-block-name="woocommerce/checkout-order-note-block"]'
        ],
        emailSection: [
            '.wc-block-components-checkout-step--contact-information .wc-block-components-checkout-step__container',
            '.wc-block-components-checkout-step--contact-information',
            '.woocommerce-billing-fields__field-wrapper',
            '.wc-block-components-address-form'
        ]
    };

    let observer = null;
    let applyTimer = null;

    function uniqueElements(elements) {
        return Array.from(new Set(elements.filter(Boolean)));
    }

    function getCheckoutRoots() {
        return uniqueElements(
            SELECTORS.checkoutRoot.reduce(function(accumulator, selector) {
                return accumulator.concat(Array.from(document.querySelectorAll(selector)));
            }, [])
        );
    }

    function getQueryContexts(scopeToCheckout) {
        if (!scopeToCheckout) {
            return [document];
        }

        const checkoutRoots = getCheckoutRoots();

        return checkoutRoots.length ? checkoutRoots : [document];
    }

    function queryFirst(selectors, scopeToCheckout) {
        const contexts = getQueryContexts(scopeToCheckout);

        for (let j = 0; j < contexts.length; j++) {
            const context = contexts[j];

            for (let i = 0; i < selectors.length; i++) {
                const element = context.querySelector(selectors[i]);

                if (element) {
                    return element;
                }
            }
        }

        return null;
    }

    function queryAll(selectors, scopeToCheckout) {
        const contexts = getQueryContexts(scopeToCheckout);

        return uniqueElements(
            contexts.reduce(function(accumulator, context) {
                return accumulator.concat(
                    selectors.reduce(function(matches, selector) {
                        return matches.concat(Array.from(context.querySelectorAll(selector)));
                    }, [])
                );
            }, [])
        );
    }

    function getFieldWrapper(element) {
        if (!element) {
            return null;
        }

        return element.closest(
            '.form-row,' +
            '.wc-block-components-text-input,' +
            '.wc-block-components-textarea,' +
            '.wc-block-components-combobox,' +
            '.wc-block-components-address-form__company,' +
            '.wc-block-components-address-form__address_2,' +
            '.wc-block-components-address-form__phone,' +
            '.wc-block-components-address-form__email,' +
            '.wc-block-components-checkout-step'
        ) || element;
    }

    function setElementsHidden(selectors, hidden) {
        queryAll(selectors, true).forEach(function(element) {
            const wrapper = getFieldWrapper(element);

            if (!wrapper || document.body === wrapper) {
                return;
            }

            wrapper.style.display = hidden ? 'none' : '';
            wrapper.classList.toggle('giga-co-hidden-field', hidden);
        });
    }

    function updatePhoneField() {
        const hidePhone = !!(config.fields_to_remove && config.fields_to_remove.billing_phone);

        queryAll(SELECTORS.phone, true).forEach(function(element) {
            const wrapper = getFieldWrapper(element);

            if (!wrapper) {
                return;
            }

            wrapper.style.display = hidePhone ? 'none' : '';

            if (hidePhone) {
                return;
            }

            if ('required' in element) {
                element.required = !!config.phone_required;
            }

            element.setAttribute('aria-required', config.phone_required ? 'true' : 'false');
            wrapper.classList.toggle('giga-co-phone-optional', !config.phone_required);

            const label = wrapper.querySelector('label');

            if (!label) {
                return;
            }

            const cleanLabel = label.textContent.replace(/\s*\(optional\)\s*/i, '').trim();
            label.textContent = config.phone_required
                ? cleanLabel
                : (cleanLabel + ' (' + (config.strings && config.strings.optional_suffix ? config.strings.optional_suffix : 'optional') + ')');
        });
    }

    function updateOrderNotes() {
        setElementsHidden(SELECTORS.orderNotes, !config.order_notes_enabled);
    }

    function moveEmailField(wrapper) {
        if (!wrapper || 'step1' !== config.email_position) {
            return;
        }

        const section = wrapper.closest('.woocommerce-billing-fields__field-wrapper, .wc-block-components-checkout-step__container, .wc-block-components-checkout-step, .wc-block-components-address-form')
            || queryFirst(SELECTORS.emailSection, true);

        if (!section || section.firstElementChild === wrapper) {
            return;
        }

        section.insertBefore(wrapper, section.firstElementChild);
    }

    function updateEmailField() {
        if (!config.email_enabled) {
            return;
        }

        queryAll(SELECTORS.email, true).forEach(function(element) {
            const wrapper = getFieldWrapper(element);

            if (!wrapper) {
                return;
            }

            wrapper.classList.add('giga-co-email-field');
            wrapper.classList.remove('giga-co-email-field-priority', 'giga-co-email-field-standard');
            wrapper.classList.add('step1' === config.email_position ? 'giga-co-email-field-priority' : 'giga-co-email-field-standard');

            moveEmailField(wrapper);
        });
    }

    function ensureTrustBadges(position) {
        if (!config.trust_badges_enabled || !config.trust_badges || !config.trust_badges[position]) {
            return;
        }

        if (document.querySelector('.giga-co-trust-badges-' + position)) {
            return;
        }

        const checkoutRoots = getCheckoutRoots();
        const target = checkoutRoots.length ? checkoutRoots[0] : null;

        if (!target) {
            return;
        }

        if ('top' === position) {
            target.insertAdjacentHTML('afterbegin', config.trust_badges[position]);
            return;
        }

        target.insertAdjacentHTML('beforeend', config.trust_badges[position]);
    }

    function applyFieldCleanup() {
        const fieldsToRemove = config.fields_to_remove || {};

        if (!config.fields_enabled) {
            setElementsHidden(SELECTORS.company, false);
            setElementsHidden(SELECTORS.address2, false);
        } else {
            setElementsHidden(
                SELECTORS.company,
                !!(fieldsToRemove.billing_company || fieldsToRemove.shipping_company)
            );
            setElementsHidden(
                SELECTORS.address2,
                !!(fieldsToRemove.billing_address_2 || fieldsToRemove.shipping_address_2)
            );
        }

        updatePhoneField();
        updateOrderNotes();
    }

    function applyEnhancements() {
        if (!getCheckoutRoots().length) {
            return;
        }

        applyFieldCleanup();
        updateEmailField();
        ensureTrustBadges('top');
        ensureTrustBadges('bottom');
    }

    function scheduleApply() {
        window.clearTimeout(applyTimer);
        applyTimer = window.setTimeout(applyEnhancements, 50);
    }

    function init() {
        applyEnhancements();

        observer = new MutationObserver(scheduleApply);
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', init);
        return;
    }

    init();
})();
