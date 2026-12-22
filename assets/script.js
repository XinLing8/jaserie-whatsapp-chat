/* Jaserie WhatsApp Chat - frontend behaviour (no dependencies). */
(function () {
    'use strict';

    var DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
    var BUBBLE_KEY = 'jaserieWhatsAppBubbleDismissed';

    /*
     * Office-hours rules. These match jaserie_whatsapp_is_within_office_hours() in PHP:
     * - opening time is inclusive, closing time is exclusive;
     * - a closed day is closed all day;
     * - if closing is earlier than opening, the shift runs past midnight and the
     *   early hours belong to the day the shift started;
     * - equal opening and closing times mean open all day.
     * schedule: { mon: { closed: bool, open: minutes, close: minutes }, ... }
     */
    function isOpen(schedule, day, minute) {
        var index = DAYS.indexOf(day);

        if (index === -1) {
            return false;
        }

        var today = schedule[day];
        var yesterday = schedule[DAYS[(index + 6) % 7]];

        if (today && !today.closed) {
            if (today.open === today.close) {
                return true;
            }

            if (today.open < today.close && minute >= today.open && minute < today.close) {
                return true;
            }

            if (today.open > today.close && minute >= today.open) {
                return true;
            }
        }

        if (yesterday && !yesterday.closed && yesterday.open > yesterday.close && minute < yesterday.close) {
            return true;
        }

        return false;
    }

    /*
     * Current weekday and minute of the day in the WordPress site timezone (not the visitor's).
     * Uses the named timezone when available, otherwise the site's fixed UTC offset.
     */
    function getSiteTime(config, date) {
        var now = date || new Date();

        if (config.timezone) {
            try {
                var parts = new Intl.DateTimeFormat('en-GB', {
                    timeZone: config.timezone,
                    weekday: 'short',
                    hour: '2-digit',
                    minute: '2-digit',
                    hourCycle: 'h23'
                }).formatToParts(now);

                var values = {};

                parts.forEach(function (part) {
                    values[part.type] = part.value;
                });

                var day = String(values.weekday).slice(0, 3).toLowerCase();
                var hour = parseInt(values.hour, 10) % 24;
                var minute = parseInt(values.minute, 10);

                if (DAYS.indexOf(day) !== -1 && !isNaN(hour) && !isNaN(minute)) {
                    return { day: day, minute: hour * 60 + minute };
                }
            } catch (error) {
                // Unknown timezone: fall back to the fixed offset below.
            }
        }

        var shifted = new Date(now.getTime() + (config.offsetMinutes || 0) * 60000);

        return {
            day: DAYS[(shifted.getUTCDay() + 6) % 7],
            minute: shifted.getUTCHours() * 60 + shifted.getUTCMinutes()
        };
    }

    var api = { isOpen: isOpen, getSiteTime: getSiteTime };

    // Allow the office-hours logic to be tested in Node. Only when there is no browser DOM,
    // so a global "module" object created by another script on the page cannot stop the widget.
    if (typeof document === 'undefined' && typeof module === 'object' && module && module.exports) {
        module.exports = api;
        return;
    }

    function readBubbleDismissed() {
        try {
            return window.sessionStorage.getItem(BUBBLE_KEY) === '1';
        } catch (error) {
            return false;
        }
    }

    function saveBubbleDismissed() {
        try {
            window.sessionStorage.setItem(BUBBLE_KEY, '1');
        } catch (error) {
            // Storage unavailable (e.g. blocked): the bubble stays closed for this page only.
        }
    }

    function init() {
        var widget = document.querySelector('.jaserie-whatsapp');

        if (!widget) {
            return;
        }

        var button = widget.querySelector('.jaserie-whatsapp-button');
        var bubble = widget.querySelector('.jaserie-whatsapp-bubble');
        var settings = window.jaserieWhatsApp || {};

        // Help bubble: shown unless closed earlier in this browser session.
        if (bubble) {
            if (!readBubbleDismissed()) {
                bubble.hidden = false;
            }

            var close = bubble.querySelector('.jaserie-whatsapp-bubble-close');

            if (close) {
                close.addEventListener('click', function () {
                    bubble.hidden = true;
                    saveBubbleDismissed();
                    requestCheck();

                    if (button) {
                        button.focus();
                    }
                });
            }
        }

        // Office hours: re-checked in the browser so cached pages still open and close on time.
        // Only the widget's hidden attribute is used for this.
        var officeHours = null;

        if (widget.hasAttribute('data-office-hours')) {
            try {
                officeHours = JSON.parse(widget.getAttribute('data-office-hours'));
            } catch (error) {
                officeHours = null;
            }
        }

        function applyOfficeHours() {
            if (!officeHours || !officeHours.schedule) {
                return;
            }

            var siteTime = getSiteTime(officeHours);
            var open = isOpen(officeHours.schedule, siteTime.day, siteTime.minute);

            if (widget.hidden === open) {
                widget.hidden = !open;
                checkOverlap();
            }
        }

        // Overlap guard: fade the widget out while its visible parts (the button, and the bubble
        // when shown) would cover important controls. The empty space inside the wrapper is ignored.
        // Uses its own class, separate from office hours and the bubble.
        var selectors = Array.isArray(settings.protectedSelectors)
            ? settings.protectedSelectors.join(',')
            : '';
        var ticking = false;
        var GAP = 8;

        function overlaps(a, b) {
            return a.left < b.right + GAP
                && a.right > b.left - GAP
                && a.top < b.bottom + GAP
                && a.bottom > b.top - GAP;
        }

        // Rectangles of the parts of the widget a visitor can see and tap.
        function visibleWidgetRects() {
            var rects = [];

            if (button) {
                rects.push(button.getBoundingClientRect());
            }

            if (bubble && !bubble.hidden) {
                rects.push(bubble.getBoundingClientRect());
            }

            return rects.filter(function (rect) {
                return rect.width > 0 && rect.height > 0;
            });
        }

        function checkOverlap() {
            ticking = false;

            if (!selectors || widget.hidden) {
                widget.classList.remove('jaserie-whatsapp-obstructing');
                return;
            }

            var widgetRects = visibleWidgetRects();
            var controls;

            try {
                controls = document.querySelectorAll(selectors);
            } catch (error) {
                // An invalid selector added through the filter: disable the guard.
                selectors = '';
                widget.classList.remove('jaserie-whatsapp-obstructing');
                return;
            }

            var covering = false;

            for (var i = 0; i < controls.length && !covering; i++) {
                if (widget.contains(controls[i])) {
                    continue;
                }

                var rect = controls[i].getBoundingClientRect();

                if (rect.width <= 0 || rect.height <= 0) {
                    continue;
                }

                for (var j = 0; j < widgetRects.length; j++) {
                    if (overlaps(widgetRects[j], rect)) {
                        covering = true;
                        break;
                    }
                }
            }

            widget.classList.toggle('jaserie-whatsapp-obstructing', covering);
        }

        function requestCheck() {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(checkOverlap);
            }
        }

        // Re-check when something other than the widget itself changes.
        function requestCheckUnlessWidget(target) {
            if (!target || !widget.contains(target)) {
                requestCheck();
            }
        }

        applyOfficeHours();
        checkOverlap();

        if (officeHours) {
            window.setInterval(applyOfficeHours, 30000);
        }

        window.addEventListener('scroll', requestCheck, { passive: true });
        window.addEventListener('resize', requestCheck);
        window.addEventListener('load', requestCheck);

        // Layout changes without scrolling, such as choosing a product variation or a sticky
        // add-to-cart bar appearing. Checks are batched into one per animation frame.
        if (typeof window.MutationObserver === 'function') {
            new window.MutationObserver(function (mutations) {
                for (var i = 0; i < mutations.length; i++) {
                    if (!widget.contains(mutations[i].target)) {
                        requestCheck();
                        return;
                    }
                }
            }).observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['class', 'style', 'hidden']
            });
        }

        // Size changes without DOM changes, e.g. images loading.
        if (typeof window.ResizeObserver === 'function') {
            new window.ResizeObserver(requestCheck).observe(document.body);
        }

        // Elements that slide or fade into place: check again once they have arrived.
        document.addEventListener('transitionend', function (event) {
            requestCheckUnlessWidget(event.target);
        }, true);
        document.addEventListener('animationend', function (event) {
            requestCheckUnlessWidget(event.target);
        }, true);

        // Pages restored from the back/forward cache: re-check the time and layout.
        window.addEventListener('pageshow', function () {
            applyOfficeHours();
            requestCheck();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
