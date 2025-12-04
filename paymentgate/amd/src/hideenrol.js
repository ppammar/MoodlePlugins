/**
 * Hide/disable "Enrol me" and show a Pay Now notice for unpaid users (Boost-safe).
 * Accepts init(payurl, message) OR init({payurl, message}).
 * Retries until the enrol controls exist in the DOM.
 * @module local_paymentgate/hideenrol
 */
define(['jquery'], function($) {

    function normalizeArgs(a, b) {
        if (typeof a === 'object' && a !== null) {
            return {
                payurl: a.payurl || '/local/paymentgate/pay.php',
                message: a.message || 'Payment not completed. Please pay to proceed.'
            };
        }
        return {
            payurl: (typeof a === 'string' && a) ? a : '/local/paymentgate/pay.php',
            message: (typeof b === 'string' && b) ? b : 'Payment not completed. Please pay to proceed.'
        };
    }

    function findContainer() {
        // Prefer Boost's main card body on enrol page, then common containers.
        return document.querySelector(
            '#region-main .card .card-body, ' + // Boost card
            '#region-main .enrolmentoptions, ' + // enrol options wrapper
            '#region-main .generalbox, ' +       // generic content
            '#region-main'                       // fallback
        );
    }

    function disableButtons() {
        const sel = [
            'form#enrolselfbutton input[type=submit]',
            'form.enrolmentoptions input[type=submit]',
            'button[name="enrolme"]',
            'input#id_submitbutton',
            '.enrolbuttons input[type=submit]',
        ].join(', ');
        const btns = document.querySelectorAll(sel);
        btns.forEach(btn => {
            btn.disabled = true;
            btn.classList.add('disabled');
            btn.style.pointerEvents = 'none';
            btn.setAttribute('aria-disabled', 'true');
            btn.title = 'Payment required';
        });
        return btns.length;
    }

    function injectBanner(message, payurl) {
        const container = findContainer();
        if (!container) { return false; }
        // If already injected, skip duplicates.
        if (container.querySelector('.local-paymentgate-alert')) { return true; }

        const div = document.createElement('div');
        div.className = 'alert alert-warning local-paymentgate-alert';
        div.innerHTML =
            `<strong>${message}</strong> ` +
            `<a class="btn btn-primary btn-sm ms-2" href="${payurl}">Pay now</a>`;
        // Prefer top of container.
        container.insertBefore(div, container.firstChild);
        return true;
    }

    function runOnce(message, payurl) {
        const found = disableButtons();
        // Always inject banner even if buttons not found yet (informative CTA).
        injectBanner(message, payurl);
        return found > 0;
    }

    function runWithRetries(message, payurl, attempts, intervalMs) {
        let tries = 0;
        const tick = function() {
            tries++;
            const done = runOnce(message, payurl);
            if (done || tries >= attempts) {
                return; // Stop retrying.
            }
            setTimeout(tick, intervalMs);
        };
        // Start when DOM is ready.
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', tick, {once: true});
        } else {
            tick();
        }
    }

    return {
        // Support init(payurl, message) and init({payurl, message})
        init: function(a, b) {
            const args = normalizeArgs(a, b);
            // Try up to 10 times every 150ms (~1.5s) to catch late-rendered buttons.
            runWithRetries(args.message, args.payurl, 10, 150);
        }
    };
});

