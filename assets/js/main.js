/**
 * 花语鲜花预订配送管理系统 — 公共 JS
 */

document.addEventListener('DOMContentLoaded', function () {

    // 自动隐藏 alert
    setTimeout(function () {
        document.querySelectorAll('.alert-dismissible').forEach(function (el) {
            var bsAlert = new bootstrap.Alert(el);
            bsAlert.close();
        });
    }, 4000);

    // 购物车数量输入验证
    document.querySelectorAll('input[name="quantity"]').forEach(function (input) {
        input.addEventListener('change', function () {
            var val = parseInt(this.value);
            var max = parseInt(this.getAttribute('max'));
            var min = parseInt(this.getAttribute('min')) || 1;
            if (isNaN(val) || val < min) this.value = min;
            if (val > max) this.value = max;
        });
    });

    // 配送日期默认最小值为今天
    var dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(function (input) {
        if (!input.getAttribute('min')) {
            var today = new Date().toISOString().split('T')[0];
            input.setAttribute('min', today);
        }
    });

    // 确认删除的按钮
    document.querySelectorAll('.confirm-delete').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm('确定要执行此操作吗？此操作不可撤销。')) {
                e.preventDefault();
            }
        });
    });

    // 配送倒计时
    var countdownEl = document.querySelector('.countdown-timer');
    if (countdownEl) {
        var eta = parseInt(countdownEl.getAttribute('data-eta'));
        var hoursEl = document.getElementById('countdown-hours');
        var minutesEl = document.getElementById('countdown-minutes');
        var secondsEl = document.getElementById('countdown-seconds');
        var labelEl = document.getElementById('countdown-label');

        function tick() {
            var remaining = eta - Math.floor(Date.now() / 1000);
            if (remaining <= 0) {
                if (hoursEl) hoursEl.textContent = '00';
                if (minutesEl) minutesEl.textContent = '00';
                if (secondsEl) secondsEl.textContent = '00';
                if (labelEl) labelEl.textContent = '已超时，请耐心等待';
                labelEl.parentElement.classList.add('bg-warning', 'text-dark');
                labelEl.parentElement.classList.remove('bg-primary');
                return;
            }
            var h = Math.floor(remaining / 3600);
            var m = Math.floor((remaining % 3600) / 60);
            var s = remaining % 60;
            if (hoursEl) hoursEl.textContent = String(h).padStart(2, '0');
            if (minutesEl) minutesEl.textContent = String(m).padStart(2, '0');
            if (secondsEl) secondsEl.textContent = String(s).padStart(2, '0');
            if (labelEl) {
                if (h > 0) labelEl.textContent = h + '小时后送达';
                else if (m > 0) labelEl.textContent = m + '分钟后送达';
                else labelEl.textContent = '即将送达';
            }
        }
        setInterval(tick, 1000);
    }

    // 配送日期变化时自动过滤已过时段
    var deliveryDateInput = document.getElementById('delivery_date');
    var deliveryTimeSelect = document.getElementById('delivery_time');
    if (deliveryDateInput && deliveryTimeSelect) {
        // 保存所有时段选项
        var allOptions = [];
        for (var i = 0; i < deliveryTimeSelect.options.length; i++) {
            allOptions.push({
                value: deliveryTimeSelect.options[i].value,
                text: deliveryTimeSelect.options[i].text,
                disabled: false
            });
        }

        function filterTimeSlots() {
            var selectedDate = deliveryDateInput.value;
            var today = new Date().toISOString().split('T')[0];
            var currentHour = new Date().getHours();

            // 清空
            deliveryTimeSelect.innerHTML = '';
            var hasValid = false;
            var selectedVal = deliveryTimeSelect.getAttribute('data-selected') || '';

            allOptions.forEach(function (opt) {
                if (!opt.value) {
                    // 占位选项 "请选择时段"
                    var optionEl = document.createElement('option');
                    optionEl.value = '';
                    optionEl.textContent = opt.text;
                    deliveryTimeSelect.appendChild(optionEl);
                    return;
                }
                var match = opt.value.match(/(\d{2}):\d{2}-(\d{2}):\d{2}/);
                var slotEndHour = match ? parseInt(match[2]) : 24;
                var isPast = (selectedDate === today && slotEndHour <= currentHour + 2);

                var optionEl = document.createElement('option');
                optionEl.value = opt.value;
                optionEl.textContent = opt.text + (isPast ? ' (已过期)' : '');
                optionEl.disabled = isPast;
                if (isPast) optionEl.classList.add('text-muted');
                if (opt.value === selectedVal && !isPast) optionEl.selected = true;
                if (!isPast) hasValid = true;
                deliveryTimeSelect.appendChild(optionEl);
            });

            // 提示
            var warningEl = document.getElementById('slot-warning');
            if (warningEl) {
                warningEl.style.display = hasValid ? 'none' : 'block';
            }
        }

        deliveryDateInput.addEventListener('change', filterTimeSlots);
        // 初始加载时也执行一次
        filterTimeSlots();
    }
});
