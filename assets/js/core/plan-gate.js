/* Plan awareness in the browser: what the plan allows for each operation (locked, unavailable, beta), its cost and how many files one call may carry.
   The state comes from the server (Dvx.config.gate), which reads it from the plan data. Nothing is hard-coded here. */
(function () {
    'use strict';

    window.DvxGate = {
        state: function (id) { var g = (Dvx.config.gate || {})[id]; return g ? g.state : 'unknown'; },
        allowed: function (id) { var s = window.DvxGate.state(id); return s !== 'locked' && s !== 'unavailable'; },
        info: function (id) { return (Dvx.config.gate || {})[id] || null; }
    };
})();
