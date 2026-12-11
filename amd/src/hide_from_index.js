define(['jquery','core/ajax',
        'core/notification',
        'core/str',
        'core/templates',
        'core/modal_factory',
        'core/modal_events',
        'core/pending'],
    function ($,Ajax,
              Notification,
              Str,
              Templates,
              ModalFactory,
              ModalEvents,
              Pending) {
        /**
         * Init this module which allows activity completion state to be changed via ajax.
         * @method init
         * @param {string} fullName The current user's full name.
         * @private
         */
        const init = function (courseid) {

            var pendingPromise = new Pending('format_mintcampus/hide_from_index:init');

            function waitForElm(selector) {
                return new Promise(resolve => {
                    if (document.querySelector(selector)) {
                        return resolve(document.querySelector(selector));
                    }

                    const observer = new MutationObserver(mutations => {
                        if (document.querySelector(selector)) {
                            resolve(document.querySelector(selector));
                            observer.disconnect();
                        }
                    });

                    observer.observe(document.body, {
                        childList: true,
                        subtree: true
                    });
                });
            }

            waitForElm('#courseindex').then((elm) => {
                $("div.courseindex-section[data-number='0']").first().hide();
            });

        };
        return {
            init: init
        };
    });
