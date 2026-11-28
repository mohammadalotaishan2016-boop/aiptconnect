{{-- Patent module notifications only --}}
<script>
(function ($) {
    'use strict';

    var pollUrl = @json(route('patent.notifications.unread-count'));
    var notificationsUrl = @json(route('patent.notifications.index'));
    var pollMs = 30000;
    var lastCount = null;
    var lastPollAt = 0;
    var minPollGapMs = 10000;
    var titleNew = @json(__('You have new notifications'));
    var titleClick = @json(__('Click to open your notifications'));

    function parseBadgeCount() {
        var el = document.getElementById('navbar-notification-badge');
        if (!el || el.classList.contains('d-none')) {
            return 0;
        }

        var text = (el.textContent || '').trim();
        if (text.indexOf('+') !== -1) {
            return 100;
        }

        var count = parseInt(text, 10);
        return isNaN(count) ? 0 : count;
    }

    function setBadge(count) {
        var el = document.getElementById('navbar-notification-badge');
        if (!el) {
            return;
        }

        el.textContent = count > 99 ? '99+' : String(count);

        if (count > 0) {
            el.classList.remove('d-none');
        } else {
            el.classList.add('d-none');
        }
    }

    function ringBell() {
        var bell = document.querySelector('.patent-notification-bell');
        if (!bell) {
            return;
        }

        bell.classList.add('is-ringing');
        window.setTimeout(function () {
            bell.classList.remove('is-ringing');
        }, 700);
    }

    function showNewNotificationToast() {
        ringBell();

        if (typeof toastr !== 'undefined') {
            toastr.options = {
                closeButton: true,
                progressBar: true,
                positionClass: 'toast-top-right',
                timeOut: '12000',
                extendedTimeOut: '4000',
                onclick: function () {
                    window.location.href = notificationsUrl;
                }
            };
            toastr.info(titleClick, titleNew);
        }
    }

    function poll() {
        var now = Date.now();
        if (now - lastPollAt < minPollGapMs) {
            return;
        }

        lastPollAt = now;

        $.ajax({
            url: pollUrl,
            type: 'GET',
            dataType: 'json',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'application/json'
            }
        }).done(function (data) {
            var count = typeof data.count === 'number' ? data.count : 0;

            if (lastCount !== null && count > lastCount) {
                showNewNotificationToast();
            }

            lastCount = count;
            setBadge(count);
        });
    }

    $(function () {
        if (!document.getElementById('navbar-notification-badge')) {
            return;
        }

        lastCount = parseBadgeCount();
        setInterval(poll, pollMs);

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                poll();
            }
        });
    });
})(jQuery);
</script>
