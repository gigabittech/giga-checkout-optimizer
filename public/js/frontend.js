/**
 * Giga Checkout Optimizer - Frontend Runtime
 *
 * Applies checkout enhancements for classic and block checkout.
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
        classicForm: 'form.checkout',
        classicBillingWrapper: '.woocommerce-billing-fields__field-wrapper',
        classicShippingWrapper: '.woocommerce-shipping-fields__field-wrapper',
        classicShippingSection: '.woocommerce-shipping-fields, .shipping_address',
        classicReview: '#order_review',
        classicPayment: '#payment, .woocommerce-checkout-payment',
        classicPlaceOrder: '#place_order, .place-order',
        blockContactStep: '.wc-block-components-checkout-step--contact-information',
        blockShippingStep: '.wc-block-components-checkout-step--shipping-address, .wc-block-components-checkout-step--shipping-methods',
        blockPaymentStep: '.wc-block-components-checkout-step--payment-method, .wc-block-components-checkout-step--payment',
        blockPlaceOrder: '.wc-block-components-checkout-place-order-button, .wc-block-checkout__actions_row',
        blockOrderNotes: '.wc-block-components-checkout-step--additional-information, .wc-block-components-checkout-step--order-notes, [data-block-name="woocommerce/checkout-order-note-block"]'
    };

    const FIELD_SELECTORS = {
        billing_email: ['#billing_email_field', 'input[name="billing_email"]', '#billing-email', '.wc-block-components-address-form__email input'],
        billing_first_name: ['#billing_first_name_field', 'input[name="billing_first_name"]', '#billing-first_name'],
        billing_last_name: ['#billing_last_name_field', 'input[name="billing_last_name"]', '#billing-last_name'],
        billing_company: ['#billing_company_field', 'input[name="billing_company"]', '#billing-company', '.wc-block-components-address-form__company input'],
        billing_country: ['#billing_country_field', 'select[name="billing_country"]', '#billing-country'],
        billing_address_1: ['#billing_address_1_field', 'input[name="billing_address_1"]', '#billing-address_1'],
        billing_address_2: ['#billing_address_2_field', 'input[name="billing_address_2"]', '#billing-address_2', '.wc-block-components-address-form__address_2 input'],
        billing_city: ['#billing_city_field', 'input[name="billing_city"]', '#billing-city'],
        billing_state: ['#billing_state_field', 'select[name="billing_state"]', 'input[name="billing_state"]', '#billing-state'],
        billing_postcode: ['#billing_postcode_field', 'input[name="billing_postcode"]', '#billing-postcode'],
        billing_phone: ['#billing_phone_field', 'input[name="billing_phone"]', '#billing-phone', '.wc-block-components-address-form__phone input', 'input[name="phone"]'],
        shipping_first_name: ['#shipping_first_name_field', 'input[name="shipping_first_name"]', '#shipping-first_name'],
        shipping_last_name: ['#shipping_last_name_field', 'input[name="shipping_last_name"]', '#shipping-last_name'],
        shipping_company: ['#shipping_company_field', 'input[name="shipping_company"]', '#shipping-company'],
        shipping_country: ['#shipping_country_field', 'select[name="shipping_country"]', '#shipping-country'],
        shipping_address_1: ['#shipping_address_1_field', 'input[name="shipping_address_1"]', '#shipping-address_1'],
        shipping_address_2: ['#shipping_address_2_field', 'input[name="shipping_address_2"]', '#shipping-address_2'],
        shipping_city: ['#shipping_city_field', 'input[name="shipping_city"]', '#shipping-city'],
        shipping_state: ['#shipping_state_field', 'select[name="shipping_state"]', 'input[name="shipping_state"]', '#shipping-state'],
        shipping_postcode: ['#shipping_postcode_field', 'input[name="shipping_postcode"]', '#shipping-postcode'],
        order_comments: ['#order_comments_field', 'textarea[name="order_comments"]', '#order_comments', SELECTORS.blockOrderNotes]
    };

    let observer = null;
    let applyTimer = null;
    let emailCaptured = false;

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

    function queryAll(selectors, scopeToCheckout) {
        const selectorList = Array.isArray(selectors) ? selectors : [selectors];
        const contexts = getQueryContexts(scopeToCheckout);

        return uniqueElements(
            contexts.reduce(function(accumulator, context) {
                return accumulator.concat(
                    selectorList.reduce(function(matches, selector) {
                        if (!selector) {
                            return matches;
                        }

                        return matches.concat(Array.from(context.querySelectorAll(selector)));
                    }, [])
                );
            }, [])
        );
    }

    function queryFirst(selectors, scopeToCheckout) {
        const results = queryAll(selectors, scopeToCheckout);

        return results.length ? results[0] : null;
    }

    function getFieldWrapper(element) {
        if (!element) {
            return null;
        }

        return element.closest(
            '.form-row,' +
            '.woocommerce-input-wrapper,' +
            '.wc-block-components-text-input,' +
            '.wc-block-components-textarea,' +
            '.wc-block-components-combobox,' +
            '.wc-block-components-checkbox,' +
            '.wc-block-components-address-form__email,' +
            '.wc-block-components-address-form__phone,' +
            '.wc-block-components-address-form__company,' +
            '.wc-block-components-address-form__address_2'
        ) || element;
    }

    function getFieldElement(fieldKey) {
        return queryFirst(FIELD_SELECTORS[fieldKey] || [], true);
    }

    function getFieldWrapperByKey(fieldKey) {
        return getFieldWrapper(getFieldElement(fieldKey));
    }

    function setWrapperHidden(wrapper, hidden) {
        if (!wrapper) {
            return;
        }

        wrapper.style.display = hidden ? 'none' : '';
        wrapper.classList.toggle('giga-co-hidden-field', !!hidden);
    }

    function setElementsHidden(selectors, hidden) {
        queryAll(selectors, true).forEach(function(element) {
            setWrapperHidden(getFieldWrapper(element), hidden);
        });
    }

    function setLabelText(wrapper, text) {
        const label = wrapper ? wrapper.querySelector('label') : null;

        if (!label || !text) {
            return;
        }

        label.textContent = text;
    }

    function applySingleFieldConfig(fieldKey, settings) {
        const selectors = FIELD_SELECTORS[fieldKey] || [];

        queryAll(selectors, true).forEach(function(element) {
            const wrapper = getFieldWrapper(element);
            const labelText = settings && settings.label ? settings.label : '';
            const placeholder = settings && Object.prototype.hasOwnProperty.call(settings, 'placeholder') ? settings.placeholder : '';
            const visible = !settings || !Object.prototype.hasOwnProperty.call(settings, 'visible') ? true : !!settings.visible;
            const required = !!(settings && settings.required);

            setWrapperHidden(wrapper, !visible);

            if (!visible) {
                return;
            }

            if (placeholder && 'placeholder' in element) {
                element.setAttribute('placeholder', placeholder);
            }

            if ('required' in element) {
                element.required = required;
            }

            element.setAttribute('aria-required', required ? 'true' : 'false');

            if (labelText) {
                setLabelText(wrapper, labelText);
            }

            if ('billing_phone' === fieldKey) {
                wrapper.classList.toggle('giga-co-phone-optional', !required);

                if (!required && labelText) {
                    setLabelText(wrapper, labelText + ' (' + (config.strings && config.strings.optional_suffix ? config.strings.optional_suffix : 'optional') + ')');
                }
            }
        });
    }

    function applyFieldConfig() {
        const fieldConfig = config.field_config || {};

        Object.keys(fieldConfig).forEach(function(fieldKey) {
            applySingleFieldConfig(fieldKey, fieldConfig[fieldKey]);
        });

        if (!config.order_notes_enabled) {
            setElementsHidden(FIELD_SELECTORS.order_comments, true);
        }
    }

    function moveFieldWrapper(wrapper, container) {
        if (!wrapper || !container || wrapper.parentNode === container) {
            return;
        }

        container.appendChild(wrapper);
    }

    function applyFieldOrder() {
        const order = config.field_order || [];
        const billingContainer = queryFirst(SELECTORS.classicBillingWrapper, true);
        const shippingContainer = queryFirst(SELECTORS.classicShippingWrapper, true);

        order.forEach(function(fieldKey) {
            const wrapper = getFieldWrapperByKey(fieldKey);

            if (!wrapper) {
                return;
            }

            if (fieldKey.indexOf('billing_') === 0 && billingContainer) {
                moveFieldWrapper(wrapper, billingContainer);
            }

            if (fieldKey.indexOf('shipping_') === 0 && shippingContainer) {
                moveFieldWrapper(wrapper, shippingContainer);
            }
        });
    }

    function moveEmailField() {
        if (!config.email_enabled || 'step1' !== config.email_position) {
            return;
        }

        const emailWrapper = getFieldWrapperByKey('billing_email');
        const billingContainer = queryFirst(SELECTORS.classicBillingWrapper, true);

        if (!emailWrapper || !billingContainer || billingContainer.firstElementChild === emailWrapper) {
            return;
        }

        billingContainer.insertBefore(emailWrapper, billingContainer.firstElementChild);
        emailWrapper.classList.add('giga-co-email-field', 'giga-co-email-field-priority');
    }

    function ensureBadgeMarkup(position, target) {
        const markup = config.trust_badges && config.trust_badges[position] ? config.trust_badges[position] : '';

        if (!markup || !target) {
            return;
        }

        if (target.querySelector('.giga-co-trust-badges-' + position)) {
            return;
        }

        if ('top' === position) {
            target.insertAdjacentHTML('afterbegin', markup);
            return;
        }

        target.insertAdjacentHTML('beforeend', markup);
    }

    function applyTrustBadges() {
        if (!config.trust_badges_enabled) {
            return;
        }

        const checkoutRoot = queryFirst(SELECTORS.checkoutRoot, true);
        const paymentRoot = queryFirst(SELECTORS.classicPayment + ', ' + SELECTORS.blockPaymentStep, true);
        const orderButtonRoot = queryFirst(SELECTORS.classicPlaceOrder + ', ' + SELECTORS.blockPlaceOrder, true);

        ensureBadgeMarkup('top', checkoutRoot);
        ensureBadgeMarkup('below_payment_form', paymentRoot);
        ensureBadgeMarkup('below_order_button', orderButtonRoot ? orderButtonRoot.parentNode || orderButtonRoot : null);

        (config.trust_badges && config.trust_badges.custom ? config.trust_badges.custom : []).forEach(function(item) {
            if (!item || !item.selector || !item.markup) {
                return;
            }

            const target = document.querySelector(item.selector);
            const badgeIdMatch = item.markup.match(/data-badge-id=\"([^\"]+)\"/);
            const badgeId = badgeIdMatch && badgeIdMatch[1] ? badgeIdMatch[1] : '';

            if (!target || (badgeId && target.querySelector('[data-badge-id=\"' + badgeId + '\"]'))) {
                return;
            }

            target.insertAdjacentHTML('beforeend', item.markup);
        });
    }

    function getVisibleRequiredFields(container) {
        if (!container) {
            return [];
        }

        return uniqueElements(Array.from(container.querySelectorAll('input, select, textarea')).filter(function(element) {
            const wrapper = getFieldWrapper(element);

            if (!wrapper || wrapper.classList.contains('giga-co-hidden-field') || 'none' === window.getComputedStyle(wrapper).display) {
                return false;
            }

            return !!element.required;
        }));
    }

    function setInlineError(wrapper, message) {
        if (!wrapper) {
            return;
        }

        let error = wrapper.querySelector('.giga-co-inline-error');

        if (!error) {
            error = document.createElement('small');
            error.className = 'giga-co-inline-error';
            wrapper.appendChild(error);
        }

        error.textContent = message || '';
        wrapper.classList.toggle('giga-co-field-invalid', !!message);
    }

    function validateField(element) {
        const wrapper = getFieldWrapper(element);
        const value = (element.value || '').trim();
        const valid = !element.required || value.length > 0;

        setInlineError(wrapper, valid ? '' : (config.strings && config.strings.field_required ? config.strings.field_required : 'This field is required.'));

        return valid;
    }

    function validateVisibleFields(container) {
        const fields = getVisibleRequiredFields(container);
        let firstInvalid = null;
        let valid = true;

        fields.forEach(function(field) {
            const isValid = validateField(field);

            if (!isValid && !firstInvalid) {
                firstInvalid = field;
                valid = false;
            }
        });

        if (firstInvalid) {
            firstInvalid.focus();
        }

        return valid;
    }

    function bindInlineValidation(context) {
        if (!context || context.dataset.gigaCoValidationBound) {
            return;
        }

        context.dataset.gigaCoValidationBound = '1';

        context.addEventListener('blur', function(event) {
            const target = event.target;

            if (!target || !('required' in target)) {
                return;
            }

            validateField(target);
        }, true);
    }

    function ensureConsentField(emailWrapper) {
        if (!config.multistep_enabled || !config.email_consent_enabled || !emailWrapper) {
            return null;
        }

        let consent = document.querySelector('.giga-co-email-consent input');

        if (consent) {
            return consent;
        }

        const wrapper = document.createElement('p');
        wrapper.className = 'form-row form-row-wide giga-co-email-consent';
        wrapper.innerHTML = '<label><input type="checkbox" /> ' + (config.strings && config.strings.consent_label ? config.strings.consent_label : 'Save my email so I can continue this checkout later.') + '</label>';
        emailWrapper.insertAdjacentElement('afterend', wrapper);

        return wrapper.querySelector('input');
    }

    function captureEmailEarly() {
        if (
            emailCaptured ||
            !config.multistep_enabled ||
            !config.email_consent_enabled ||
            !config.ajax_url ||
            !config.capture_nonce
        ) {
            return;
        }

        const emailInput = getFieldElement('billing_email');

        if (!emailInput || !emailInput.value) {
            return;
        }

        const consentInput = document.querySelector('.giga-co-email-consent input');

        if (!consentInput || !consentInput.checked) {
            return;
        }

        const formData = new window.FormData();
        formData.append('action', 'giga_co_capture_email');
        formData.append('nonce', config.capture_nonce);
        formData.append('email', emailInput.value);
        formData.append('consent', consentInput && consentInput.checked ? '1' : '0');

        window.fetch(config.ajax_url, {
            method: 'POST',
            credentials: 'same-origin',
            body: formData
        }).then(function(response) {
            return response.json();
        }).then(function(payload) {
            if (payload && payload.success) {
                emailCaptured = true;
            }
        }).catch(function() {
            // Silent by design. Checkout must continue even if capture fails.
        });
    }

    function createProgressMarkup() {
        const steps = [
            config.strings && config.strings.step_contact ? config.strings.step_contact : 'Contact',
            config.strings && config.strings.step_shipping ? config.strings.step_shipping : 'Shipping',
            config.strings && config.strings.step_payment ? config.strings.step_payment : 'Payment'
        ];

        return '<div class="giga-co-progress" data-giga-co-progress>' +
            steps.map(function(label, index) {
                return '<div class="giga-co-progress-step" data-step="' + (index + 1) + '"><span class="giga-co-progress-index">' + (index + 1) + '</span><span class="giga-co-progress-label">' + label + '</span></div>';
            }).join('') +
        '</div>';
    }

    function updateProgress(root, step) {
        queryAll('.giga-co-progress-step', false).forEach(function(item) {
            const itemStep = parseInt(item.getAttribute('data-step') || '1', 10);
            item.classList.toggle('is-active', itemStep === step);
            item.classList.toggle('is-complete', itemStep < step);
        });

        if (root) {
            root.setAttribute('data-giga-co-step', String(step));
        }
    }

    function initClassicMultistep(form) {
        if (!config.multistep_enabled || !form || form.dataset.gigaCoMultistepReady) {
            return;
        }

        const billingContainer = queryFirst(SELECTORS.classicBillingWrapper, true);
        const shippingSection = queryFirst(SELECTORS.classicShippingSection, true);
        const paymentSection = queryFirst(SELECTORS.classicPayment, true);
        const reviewSection = queryFirst(SELECTORS.classicReview, true);
        const emailWrapper = getFieldWrapperByKey('billing_email');
        const contactFields = ['billing_email', 'billing_first_name', 'billing_last_name', 'billing_phone'];
        const addressFields = ['billing_company', 'billing_country', 'billing_address_1', 'billing_address_2', 'billing_city', 'billing_state', 'billing_postcode'];

        if (!billingContainer || !reviewSection) {
            return;
        }

        form.dataset.gigaCoMultistepReady = '1';
        form.classList.add('giga-co-multistep-form');
        form.insertAdjacentHTML('afterbegin', createProgressMarkup());
        ensureConsentField(emailWrapper);
        bindInlineValidation(form);

        const nav = document.createElement('div');
        nav.className = 'giga-co-step-actions';
        nav.innerHTML = '<button type="button" class="button giga-co-step-back">' + (config.strings && config.strings.back ? config.strings.back : 'Back') + '</button><button type="button" class="button button-primary giga-co-step-next">' + (config.strings && config.strings.continue ? config.strings.continue : 'Continue') + '</button>';
        billingContainer.parentNode.appendChild(nav);

        const backButton = nav.querySelector('.giga-co-step-back');
        const nextButton = nav.querySelector('.giga-co-step-next');

        function setStep(step) {
            contactFields.forEach(function(fieldKey) {
                setWrapperHidden(getFieldWrapperByKey(fieldKey), 1 !== step);
            });

            addressFields.forEach(function(fieldKey) {
                setWrapperHidden(getFieldWrapperByKey(fieldKey), 2 !== step);
            });

            if (shippingSection) {
                shippingSection.classList.toggle('giga-co-hidden-step', 2 !== step);
                shippingSection.style.display = 2 === step ? '' : 'none';
            }

            if (paymentSection) {
                paymentSection.classList.toggle('giga-co-hidden-step', 3 !== step);
                paymentSection.style.display = 3 === step ? '' : 'none';
            }

            reviewSection.classList.add('giga-co-order-summary-live');
            nav.dataset.step = String(step);
            backButton.style.visibility = step > 1 ? 'visible' : 'hidden';
            nextButton.style.display = step < 3 ? '' : 'none';
            updateProgress(form, step);
        }

        backButton.addEventListener('click', function() {
            const current = parseInt(nav.dataset.step || '1', 10);
            setStep(Math.max(1, current - 1));
        });

        nextButton.addEventListener('click', function() {
            const current = parseInt(nav.dataset.step || '1', 10);
            const validateContainer = 1 === current ? billingContainer : billingContainer.parentNode;

            if (!validateVisibleFields(validateContainer)) {
                return;
            }

            if (1 === current) {
                captureEmailEarly();
            }

            setStep(Math.min(3, current + 1));
        });

        setStep(1);
    }

    function initBlockProgress() {
        if (!config.multistep_enabled) {
            return;
        }

        const blockRoot = queryFirst(['.wp-block-woocommerce-checkout', '.wc-block-checkout'], true);

        if (!blockRoot || blockRoot.querySelector('[data-giga-co-progress]')) {
            return;
        }

        blockRoot.insertAdjacentHTML('afterbegin', createProgressMarkup());
        updateProgress(blockRoot, 1);
    }

    function applyEnhancements() {
        if (!getCheckoutRoots().length) {
            return;
        }

        applyFieldConfig();
        applyFieldOrder();
        moveEmailField();
        applyTrustBadges();
        initClassicMultistep(queryFirst(SELECTORS.classicForm, true));
        initBlockProgress();
    }

    function scheduleApply() {
        window.clearTimeout(applyTimer);
        applyTimer = window.setTimeout(applyEnhancements, 60);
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
