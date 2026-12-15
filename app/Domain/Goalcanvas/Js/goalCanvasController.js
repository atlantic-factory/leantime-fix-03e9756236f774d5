leantime.goalCanvasController = (function () {

    var canvasName = 'goal';


    var setRowHeights = function () {

        var nbRows = 2;
        var rowHeight = jQuery("html").height() - 320 - 20 * nbRows - 25;

        /*
        var firstRowHeight = rowHeight / nbRows;
        jQuery("#firstRow div.contentInner").each(function(){
            if(jQuery(this).height() > firstRowHeight){
                firstRowHeight = jQuery(this).height() + 50;
            }
        });
        jQuery("#firstRow .column .contentInner").css("height", firstRowHeight);

        var secondRowHeight = rowHeight / nbRows;
        jQuery("#secondRow div.contentInner").each(function(){
            if(jQuery(this).height() > secondRowHeight){
                secondRowHeight = jQuery(this).height() + 50;
            }
        });

        jQuery("#secondRow .column .contentInner").css("height", secondRowHeight);

         */

    };

    // --- Internal (not to be changed beyond this point) ---

    var closeModal = false;

    //Variables
    var canvasoptions = function () {
        return {
            sizes: {
                minW:  700,
                minH: 1000,
            },
            resizable: true,
            autoSizable: true,
            callbacks: {
                beforeShowCont: function () {
                    jQuery(".showDialogOnLoad").show();
                    if (closeModal == true) {
                        closeModal = false;
                        location.reload();
                    }
                },
                afterShowCont: function () {
                    window.htmx.process('.nyroModalCont');
                    jQuery("." + canvasName + "CanvasModal, #commentForm, ." + canvasName + "CanvasMilestone .deleteMilestone").nyroModal(canvasoptions());

                },
                beforeClose: function () {
                    location.reload();
                }
            },
            titleFromIframe: true

        }
    };

    var _initModals = function () {
        jQuery("." + canvasName + "CanvasModal, #commentForm, ." + canvasName + "CanvasMilestone .deleteMilestone").nyroModal(canvasoptions());
    };



    var openModalManually = function (url) {
        jQuery.nmManual(url, canvasoptions);
    };

    var toggleMilestoneSelectors = function (trigger) {
        if (trigger == 'existing') {
            jQuery('#newMilestone, #milestoneSelectors').hide('fast');
            jQuery('#existingMilestone').show();
            _initModals();
        }
        if (trigger == 'new') {
            jQuery('#newMilestone').show();
            jQuery('#existingMilestone, #milestoneSelectors').hide('fast');
            _initModals();
        }

        if (trigger == 'hide') {
            jQuery('#newMilestone, #existingMilestone').hide('fast');
            jQuery('#milestoneSelectors').show('fast');
        }
    };

    var setCloseModal = function () {
        closeModal = true;
    };

    var initProgressChart = function (chartId, complete, incomplete ) {
        var config = {
            type: 'doughnut',

            data: {
                datasets: [{
                    data: [
                        complete,
                        incomplete

                    ],
                    backgroundColor: [
                        leantime.dashboardController.chartColors.green,
                        leantime.dashboardController.chartColors.grey

                    ],
                    label: leantime.i18n.__("label.project_done")
                }],
                labels: [
                    complete + '%',
                ]
            },
            options: {
                maintainAspectRatio : true,
                responsive: true,
                plugins: {
                    legend: {
                        position: 'none',
                    },
                    title: {
                        display: false,
                        text: 'Complete'
                    }
                },
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
            }
        };

        var ctx = document.getElementById(chartId).getContext('2d');
        _progressChart = new Chart(ctx, config);
    };


    // Same output as $roFmt in partials/progressReadout.blade.php (PHP number_format).
    var formatMetric = function (value, type) {
        var format = function (v, digits) {
            return v.toLocaleString('en-US', { minimumFractionDigits: digits, maximumFractionDigits: digits });
        };
        if (type === 'currency') {
            return '$' + format(value, value === Math.floor(value) ? 0 : 2);
        }
        var trimmed = format(value, 2).replace(/0+$/, '').replace(/\.$/, '');
        return type === 'percent' ? trimmed + '%' : trimmed;
    };
    // The readout partial renders SAVED values. A goal being created has none
    // yet, so it showed "Start 0 · Now 0 · Goal 0 · 0%" against whatever was
    // typed. Redraw it from the form's Type / Start / Now / Goal fields
    // instead, with the partial's math, so it follows the inputs live.
    var initProgressReadout = function () {
        var readout = document.getElementById('gvReadout');
        var form = readout ? readout.closest('form') : null;
        if (!form) {
            return;
        }
        var fieldValue = function (name) {
            var field = form.querySelector('[name="' + name + '"]');
            return field ? (parseFloat(field.value) || 0) : 0;
        };
        var update = function () {
            var typeField = form.querySelector('[name="metricType"]');
            var type = typeField && typeField.value ? typeField.value : 'number';
            var start = fieldValue('startValue');
            var current = fieldValue('currentValue');
            var goal = fieldValue('endValue');
            var hasRange = (goal - start) !== 0;
            var pct = hasRange ? Math.max(0, Math.min(100, ((current - start) / (goal - start)) * 100)) : 0;
            var marker = readout.querySelector('.gv-marker');
            var now = readout.querySelector('.gv-mb-now');
            readout.querySelector('.gv-scale-col--start .gv-scale-val').textContent = formatMetric(start, type);
            readout.querySelector('.gv-scale-col--goal .gv-scale-val').textContent = formatMetric(goal, type);
            if (now) {
                now.textContent = formatMetric(current, type);
            }
            readout.querySelector('.gv-fill').style.width = pct + '%';
            marker.style.left = pct + '%';
            marker.style.display = pct > 0 && pct < 100 ? '' : 'none';
            readout.querySelector('.gv-mb-pct').textContent = Math.round(pct) + '%';
            readout.querySelector('.gv-mb-top').style.display = hasRange ? '' : 'none';
            readout.querySelector('.gv-mb-togo').textContent = hasRange && pct >= 100
                ? readout.dataset.goalReached
                : readout.dataset.toGo.replace('%s', formatMetric(Math.abs(goal - current), type));
        };
        form.addEventListener('input', update);
        form.addEventListener('change', update);
    };
    // Make public what you want to have public, everything else is private
    return {
        setCloseModal:setCloseModal,
        toggleMilestoneSelectors: toggleMilestoneSelectors,
        openModalManually:openModalManually,
        setRowHeights:setRowHeights,
        initProgressChart:initProgressChart,
        initProgressReadout:initProgressReadout
    };

})();
