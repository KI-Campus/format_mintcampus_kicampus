/**
 * mintcampus Course Format settings
 *
 * @package    format_mintcampus
 * @version    See the value of '$plugin->version' in the version.php file.
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */

define(['jquery','core/ajax',
        'core/notification',
        'core/pending'],
    function ($,Ajax,
              Notification,
              Pending) {

        /**
         * Init this module which allows activity completion state to be changed via ajax.
         * @method init
         * @param {string} fullName The current user's full name.
         * @private
         */
        const init = function (cmid) {

            var pendingPromise = new Pending('format_mintcampus/activitynavigation:init');

            var ispresent = $('.activity-header');
            if(ispresent.length){

               Ajax.call([{
                   methodname: 'format_mintcampus_get_activity_navigation',
                   args: {cmid: cmid}
               }])[0].then(function (activitydata) {
                   return activitydata;
               }).then(async function (activitydata) {

                   //apply activity data
                   $('#mintcampusactivityheader').html(activitydata['activityheader']);
                   $('#mintcampusactivityfooter').html(activitydata['activityfooter']);

                   //wait for courseindex to load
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
                   //end

               }).always(pendingPromise.resolve).catch(Notification.exception);

            }
        };
        return {
            init: init
        };
    });
