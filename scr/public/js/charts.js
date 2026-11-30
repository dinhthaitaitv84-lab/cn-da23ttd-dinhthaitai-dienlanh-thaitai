document.addEventListener('DOMContentLoaded', function () {
    var theme = window.getComputedStyle(document.documentElement);
    var primary = theme.getPropertyValue('--primary').trim();
    var muted = theme.getPropertyValue('--muted').trim();
    var border = theme.getPropertyValue('--border').trim();
    var barColor = theme.getPropertyValue('--chart-bar').trim();
    var colors = [
        theme.getPropertyValue('--chart-1').trim(),
        theme.getPropertyValue('--chart-2').trim(),
        theme.getPropertyValue('--chart-3').trim(),
        theme.getPropertyValue('--chart-4').trim(),
        theme.getPropertyValue('--chart-5').trim(),
        theme.getPropertyValue('--chart-6').trim()
    ];
    var statusColors = [
        theme.getPropertyValue('--badge-pending-text').trim(),
        theme.getPropertyValue('--badge-completed-text').trim(),
        theme.getPropertyValue('--badge-checking-text').trim()
    ];
    var formatNumber = new Intl.NumberFormat('vi-VN');
    var formatCompactNumber = new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 1 });

    function fillRoundedTop(context, x, y, width, height, radius) {
        var top = Math.min(radius, Math.max(0, height));
        context.beginPath();
        context.moveTo(x, y + height);
        context.lineTo(x, y + top);
        context.quadraticCurveTo(x, y, x + top, y);
        context.lineTo(x + width - top, y);
        context.quadraticCurveTo(x + width, y, x + width, y + top);
        context.lineTo(x + width, y + height);
        context.closePath();
        context.fill();
    }

    function readSeries(canvas) {
        try {
            var data = JSON.parse(canvas.dataset.series || '[]');
            return Array.isArray(data) ? data : [];
        } catch (error) {
            return [];
        }
    }

    function renderChartEmpty(canvas, message) {
        var container = canvas.parentElement;
        if (!container) {
            return;
        }
        canvas.hidden = true;
        container.classList.add('chart-empty');
        var emptyState = container.querySelector('.chart-empty-state');
        if (!emptyState) {
            emptyState = document.createElement('div');
            emptyState.className = 'empty-state chart-empty-state';
            emptyState.setAttribute('role', 'status');
            var icon = document.createElement('span');
            icon.className = 'empty-state-icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19V5"></path><path d="M4 19h16"></path><path d="m7 15 4-4 3 2 5-6"></path></svg>';
            var text = document.createElement('p');
            emptyState.appendChild(icon);
            emptyState.appendChild(text);
            container.appendChild(emptyState);
        }
        emptyState.querySelector('p').textContent = message;
    }

    function clearChartEmpty(canvas) {
        var container = canvas.parentElement;
        if (!container) {
            return;
        }
        canvas.hidden = false;
        container.classList.remove('chart-empty');
        var emptyState = container.querySelector('.chart-empty-state');
        if (emptyState) {
            container.removeChild(emptyState);
        }
    }

    function setupCanvas(canvas) {
        var rect = canvas.getBoundingClientRect();
        if (rect.width < 1) {
            return null;
        }
        var ratio = Math.max(1, window.devicePixelRatio || 1);
        var height = 300;
        canvas.width = Math.round(rect.width * ratio);
        canvas.height = Math.round(height * ratio);
        canvas.style.height = height + 'px';
        var context = canvas.getContext('2d');
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        context.clearRect(0, 0, rect.width, height);
        context.font = '12px system-ui, Segoe UI, sans-serif';
        return { context: context, width: rect.width, height: height };
    }

    function formatAxisValue(canvas, value) {
        if (canvas.dataset.valueUnit === 'count') {
            return formatNumber.format(Math.round(value));
        }
        if (canvas.dataset.valueUnit !== 'currency' || value < 1000) {
            return formatNumber.format(value);
        }
        if (value >= 1000000000) {
            return formatCompactNumber.format(value / 1000000000) + ' tỷ';
        }
        if (value >= 1000000) {
            return formatCompactNumber.format(value / 1000000) + ' tr';
        }
        return formatCompactNumber.format(value / 1000) + ' k';
    }

    function getScaleMax(maxValue, integerValues) {
        var safeValue = Math.max(0, maxValue);
        if (safeValue === 0) {
            return 1;
        }
        var roughStep = safeValue / 5;
        var magnitude = Math.pow(10, Math.floor(Math.log10(roughStep)));
        var normalizedStep = roughStep / magnitude;
        var stepSize = normalizedStep <= 1 ? 1 :
            normalizedStep <= 2 ? 2 :
                normalizedStep <= 2.5 ? 2.5 :
                    normalizedStep <= 5 ? 5 : 10;
        stepSize *= magnitude;
        if (integerValues) {
            stepSize = Math.max(1, Math.ceil(stepSize));
        }
        return Math.ceil(safeValue / stepSize) * stepSize;
    }

    function fitLabel(context, value, maxWidth) {
        var label = String(value || '');
        while (label.length > 1 && context.measureText(label).width > maxWidth) {
            label = label.slice(0, -2) + '…';
        }
        return label;
    }

    function drawGrid(context, canvas, width, margin, chartWidth, chartHeight, scaleMax) {
        context.font = '11px system-ui, Segoe UI, sans-serif';
        context.lineWidth = 1;
        context.strokeStyle = border;
        context.fillStyle = muted;
        context.textAlign = 'right';
        context.textBaseline = 'middle';
        var tickCount = canvas.dataset.valueUnit === 'count'
            ? Math.min(5, Math.max(1, Math.round(scaleMax)))
            : 5;
        context.save();
        context.globalAlpha = 0.7;
        for (var tick = 0; tick <= tickCount; tick++) {
            var y = margin.top + chartHeight - (chartHeight * tick / tickCount);
            var value = scaleMax * tick / tickCount;
            context.beginPath();
            context.moveTo(margin.left, y);
            context.lineTo(width - margin.right, y);
            context.stroke();
            context.fillText(formatAxisValue(canvas, value), margin.left - 10, y);
        }
        context.restore();
        return chartWidth;
    }

    function drawXLabels(context, series, width, height, margin, slot) {
        var maxLabels = width < 500 ? 5 : 8;
        var labelStep = Math.max(1, Math.ceil(series.length / maxLabels));
        var rotateLabels = series.length <= 10 && slot < 70;
        var labelWidth = rotateLabels
            ? Math.min(110, width < 500 ? 88 : 110)
            : Math.max(24, Math.min(slot * labelStep - 8, width < 500 ? 68 : 100));
        context.font = '11px system-ui, Segoe UI, sans-serif';
        context.fillStyle = muted;
        series.forEach(function (item, index) {
            if (index % labelStep !== 0 && index !== series.length - 1) {
                return;
            }
            var center = margin.left + slot * (index + 0.5);
            var label = fitLabel(context, item.label, labelWidth);
            if (rotateLabels) {
                context.save();
                context.translate(center, height - margin.bottom + 8);
                context.rotate(-Math.PI / 4);
                context.textAlign = 'right';
                context.textBaseline = 'middle';
                context.fillText(label, 0, 0, labelWidth);
                context.restore();
            } else {
                context.textAlign = 'center';
                context.textBaseline = 'top';
                context.fillText(label, center, height - margin.bottom + 10, labelWidth);
            }
        });
    }

    function drawBar(canvas, series, grouped) {
        var hasData = series.some(function (item) {
            if (grouped) {
                return Math.max(Number(item.assigned) || 0, Number(item.completed) || 0) > 0;
            }
            return (Number(item.value) || 0) > 0;
        });
        if (!hasData) {
            renderChartEmpty(canvas, canvas.dataset.emptyMessage || 'Chưa có dữ liệu trong kỳ báo cáo.');
            return;
        }
        clearChartEmpty(canvas);
        var surface = setupCanvas(canvas);
        if (!surface) {
            return;
        }
        var context = surface.context;
        var width = surface.width;
        var height = surface.height;
        var leftMargin = canvas.dataset.valueUnit === 'currency' ? 78 : 52;
        var estimatedSlot = Math.max(20, width - leftMargin - 20) / Math.max(1, series.length);
        var rotateLabels = series.length <= 10 && estimatedSlot < 70;
        var margin = {
            top: 22,
            right: 20,
            bottom: rotateLabels ? 90 : (grouped ? 68 : 48),
            left: leftMargin
        };
        var chartWidth = Math.max(20, width - margin.left - margin.right);
        var chartHeight = Math.max(20, height - margin.top - margin.bottom);
        var maxValue = 0;
        series.forEach(function (item) {
            maxValue = Math.max(maxValue, Number(item.value) || 0);
            if (grouped) {
                maxValue = Math.max(maxValue, Number(item.assigned) || 0, Number(item.completed) || 0);
            }
        });
        var scaleMax = getScaleMax(maxValue, canvas.dataset.valueUnit === 'count');
        drawGrid(context, canvas, width, margin, chartWidth, chartHeight, scaleMax);
        var slot = chartWidth / Math.max(1, series.length);
        var barWidth = grouped
            ? Math.max(2, Math.min(26, slot * 0.28))
            : Math.max(3, Math.min(38, slot * 0.56));
        var largestValue = -1;
        var largestIndex = -1;
        if (!grouped) {
            series.forEach(function (item, index) {
                var amount = Number(item.value) || 0;
                if (amount > largestValue) {
                    largestValue = amount;
                    largestIndex = index;
                }
            });
        }
        series.forEach(function (item, index) {
            var center = margin.left + slot * (index + 0.5);
            if (grouped) {
                var groupWidth = barWidth * 2 + 4;
                [
                    { value: Number(item.assigned) || 0, color: colors[0], x: center - groupWidth / 2 },
                    { value: Number(item.completed) || 0, color: colors[1], x: center - groupWidth / 2 + barWidth + 4 }
                ].forEach(function (bar) {
                    var barHeight = chartHeight * bar.value / scaleMax;
                    context.fillStyle = bar.color;
                    if (bar.value > 0) {
                        fillRoundedTop(context, bar.x, margin.top + chartHeight - barHeight, barWidth, Math.max(2, barHeight), 4);
                    }
                });
            } else {
                var amount = Number(item.value) || 0;
                var amountHeight = chartHeight * amount / scaleMax;
                context.fillStyle = index === largestIndex ? primary : barColor;
                if (amount > 0) {
                    fillRoundedTop(context, center - barWidth / 2, margin.top + chartHeight - amountHeight, barWidth, Math.max(2, amountHeight), 4);
                }
            }
        });
        drawXLabels(context, series, width, height, margin, slot);
        if (grouped) {
            var legendY = height - 15;
            context.textAlign = 'left';
            context.textBaseline = 'middle';
            context.fillStyle = colors[0];
            context.beginPath();
            context.arc(margin.left + 5, legendY, 4, 0, Math.PI * 2);
            context.fill();
            context.fillStyle = muted;
            context.font = '11px system-ui, Segoe UI, sans-serif';
            context.fillText('Được giao', margin.left + 14, legendY);
            context.fillStyle = colors[1];
            context.beginPath();
            context.arc(margin.left + 102, legendY, 4, 0, Math.PI * 2);
            context.fill();
            context.fillStyle = muted;
            context.fillText('Hoàn thành', margin.left + 111, legendY);
        }
    }

    function drawLine(canvas, series) {
        var hasData = series.some(function (item) {
            return (Number(item.value) || 0) > 0;
        });
        if (!hasData) {
            renderChartEmpty(canvas, canvas.dataset.emptyMessage || 'Chưa có dữ liệu trong kỳ báo cáo.');
            return;
        }
        clearChartEmpty(canvas);
        var surface = setupCanvas(canvas);
        if (!surface) {
            return;
        }
        var context = surface.context;
        var width = surface.width;
        var height = surface.height;
        var leftMargin = canvas.dataset.valueUnit === 'currency' ? 78 : 52;
        var estimatedSlot = Math.max(20, width - leftMargin - 22) / Math.max(1, series.length);
        var rotateLabels = series.length <= 10 && estimatedSlot < 70;
        var margin = {
            top: 24,
            right: 22,
            bottom: rotateLabels ? 90 : 48,
            left: leftMargin
        };
        var chartWidth = Math.max(20, width - margin.left - margin.right);
        var chartHeight = Math.max(20, height - margin.top - margin.bottom);
        var maxValue = series.reduce(function (maximum, item) {
            return Math.max(maximum, Number(item.value) || 0);
        }, 0);
        var scaleMax = getScaleMax(maxValue, canvas.dataset.valueUnit === 'count');
        drawGrid(context, canvas, width, margin, chartWidth, chartHeight, scaleMax);

        var slot = chartWidth / Math.max(1, series.length);
        var points = series.map(function (item, index) {
            var value = Math.max(0, Number(item.value) || 0);
            return {
                x: margin.left + slot * (index + 0.5),
                y: margin.top + chartHeight - chartHeight * value / scaleMax,
                value: value
            };
        });
        var baseline = margin.top + chartHeight;
        var gradient = context.createLinearGradient(0, margin.top, 0, baseline);
        gradient.addColorStop(0, primary);
        gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
        context.beginPath();
        context.moveTo(points[0].x, baseline);
        points.forEach(function (point) {
            context.lineTo(point.x, point.y);
        });
        context.lineTo(points[points.length - 1].x, baseline);
        context.closePath();
        context.save();
        context.globalAlpha = 0.14;
        context.fillStyle = gradient;
        context.fill();
        context.restore();

        context.beginPath();
        points.forEach(function (point, index) {
            if (index === 0) {
                context.moveTo(point.x, point.y);
            } else {
                context.lineTo(point.x, point.y);
            }
        });
        context.strokeStyle = primary;
        context.lineWidth = 3;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.stroke();

        var markerStep = Math.max(1, Math.ceil(points.length / 9));
        points.forEach(function (point, index) {
            if (index % markerStep !== 0 && index !== points.length - 1) {
                return;
            }
            context.beginPath();
            context.arc(point.x, point.y, 4, 0, Math.PI * 2);
            context.fillStyle = '#fff';
            context.fill();
            context.lineWidth = 2;
            context.strokeStyle = primary;
            context.stroke();
        });
        drawXLabels(context, series, width, height, margin, slot);
    }

    function drawPie(canvas, series) {
        var total = series.reduce(function (sum, item) {
            return sum + Math.max(0, Number(item.value) || 0);
        }, 0);
        if (!total) {
            renderChartEmpty(canvas, canvas.dataset.emptyMessage || 'Chưa có dữ liệu trong kỳ báo cáo.');
            return;
        }
        clearChartEmpty(canvas);
        var surface = setupCanvas(canvas);
        if (!surface) {
            return;
        }
        var context = surface.context;
        var width = surface.width;
        var height = surface.height;
        var radius = Math.max(20, Math.min(110, height * 0.34, width * 0.28));
        var compact = width < 360;
        var centerX = compact ? width / 2 : Math.min(width * 0.36, 155);
        var centerY = compact ? radius + 10 : height / 2;
        var angle = -Math.PI / 2;
        series.forEach(function (item, index) {
            var value = Math.max(0, Number(item.value) || 0);
            if (!total || !value) {
                return;
            }
            var nextAngle = angle + Math.PI * 2 * value / total;
            context.beginPath();
            context.moveTo(centerX, centerY);
            context.arc(centerX, centerY, radius, angle, nextAngle);
            context.closePath();
            context.fillStyle = canvas.dataset.valueUnit === 'count'
                ? statusColors[index % statusColors.length]
                : colors[index % colors.length];
            context.fill();
            angle = nextAngle;
        });
        context.save();
        context.globalCompositeOperation = 'destination-out';
        context.beginPath();
        context.arc(centerX, centerY, radius * 0.54, 0, Math.PI * 2);
        context.fill();
        context.restore();
        context.save();
        context.fillStyle = primary;
        context.font = '700 16px system-ui, Segoe UI, sans-serif';
        context.textAlign = 'center';
        context.textBaseline = 'middle';
        context.fillText(formatNumber.format(total), centerX, centerY);
        context.restore();

        var legendX = compact ? 14 : centerX + radius + 24;
        var legendY = compact ? centerY + radius + 22 : 38;
        context.textAlign = 'left';
        context.textBaseline = 'middle';
        series.forEach(function (item, index) {
            var y = legendY + index * (compact ? 22 : 24);
            if (y > height - 12) {
                return;
            }
            context.fillStyle = canvas.dataset.valueUnit === 'count'
                ? statusColors[index % statusColors.length]
                : colors[index % colors.length];
            context.fillRect(legendX, y - 6, 12, 12);
            context.fillStyle = muted;
            var label = String(item.label || '');
            var amount = Number(item.value) || 0;
            var unit = canvas.dataset.valueUnit === 'currency' ? '\u00a0₫' : '';
            var legendText = label + ': ' + formatNumber.format(amount) + unit;
            context.fillText(legendText, legendX + 18, y, Math.max(20, width - legendX - 24));
        });
    }

    function drawAll() {
        document.querySelectorAll('canvas.report-chart').forEach(function (canvas) {
            var series = readSeries(canvas);
            if (canvas.dataset.chart === 'pie') {
                drawPie(canvas, series);
            } else if (canvas.dataset.chart === 'line') {
                drawLine(canvas, series);
            } else {
                drawBar(canvas, series, canvas.dataset.chart === 'grouped-bar');
            }
        });
    }

    document.querySelectorAll('[data-report-quick]').forEach(function (button) {
        button.addEventListener('click', function () {
            var form = button.closest('form');
            var fromInput = form && form.querySelector('[name="from"]');
            var toInput = form && form.querySelector('[name="to"]');
            if (!fromInput || !toInput) {
                return;
            }
            var today = new Date();
            var start = new Date(today.getFullYear(), today.getMonth(), today.getDate());
            if (button.dataset.reportQuick === '7days') {
                start.setDate(start.getDate() - 6);
            } else if (button.dataset.reportQuick === '30days') {
                start.setDate(start.getDate() - 29);
            } else if (button.dataset.reportQuick === 'month') {
                start = new Date(today.getFullYear(), today.getMonth(), 1);
            } else if (button.dataset.reportQuick === 'year') {
                start = new Date(today.getFullYear(), 0, 1);
            }
            var dateValue = function (date) {
                return date.getFullYear() + '-' +
                    String(date.getMonth() + 1).padStart(2, '0') + '-' +
                    String(date.getDate()).padStart(2, '0');
            };
            fromInput.value = dateValue(start);
            toInput.value = dateValue(today);
            form.requestSubmit();
        });
    });

    document.querySelectorAll('[data-print-report]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });

    drawAll();
    var resizeFrame = 0;
    var scheduleRedraw = function () {
        window.cancelAnimationFrame(resizeFrame);
        resizeFrame = window.requestAnimationFrame(drawAll);
    };
    window.addEventListener('resize', scheduleRedraw);
    if ('ResizeObserver' in window) {
        var chartObserver = new ResizeObserver(scheduleRedraw);
        document.querySelectorAll('canvas.report-chart').forEach(function (canvas) {
            if (canvas.parentElement) {
                chartObserver.observe(canvas.parentElement);
            }
        });
    }
});
