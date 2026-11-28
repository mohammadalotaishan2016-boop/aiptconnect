{{-- Laravel DB notifications: poll unread count, update badge, toastr when new items arrive. --}}
<script>
(function ($) {
  'use strict';
  var pollUrl = @json(route('notifications.unread-count'));
  var notificationsUrl = @json(route('notifications.index'));
  // SSE intentionally disabled: in production it pinned a PHP-FPM worker per
  // connected tab for ~25s, saturating workers. Polling is cheaper at scale.
  var pollMs = 60000; // 60s — server-side caches the count for 5s anyway.
  var lastCount = null;
  var lastPollAt = 0;
  var minPollGapMs = 15000; // throttle visibility-change re-polls
  var titleNew = @json(__('You have new notifications'));
  var titleClick = @json(__('Click to open your notifications'));

  function parseBadgeCount() {
    var el = document.getElementById('navbar-notification-badge');
    if (!el) return 0;
    var t = (el.textContent || '').trim();
    var n = parseInt(t, 10);
    return isNaN(n) ? 0 : n;
  }

  function setBadge(count) {
    var el = document.getElementById('navbar-notification-badge');
    if (!el) return;
    el.textContent = String(count);
  }

  function setTaskOpsAlertsBadge(count) {
    // TaskOps module sidebar badge (only exists on TaskOps pages)
    var el = document.getElementById('taskops-alerts-badge');
    if (!el) return;
    // mimic server rendering: cap at 99+
    var v = count > 99 ? '99+' : String(count);
    el.textContent = v;
  }

  function showNewNotificationToast() {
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
      return;
    }
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'info',
        title: titleNew,
        text: titleClick,
        showConfirmButton: false,
        timer: 12000,
        timerProgressBar: true,
        didOpen: function (toast) {
          toast.addEventListener('click', function () {
            window.location.href = notificationsUrl;
          });
        }
      });
    }
  }

  function poll() {
    var now = Date.now();
    if (now - lastPollAt < minPollGapMs) return;
    lastPollAt = now;
    $.ajax({
      url: pollUrl,
      type: 'GET',
      dataType: 'json',
      headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
    }).done(function (data) {
      var c = typeof data.count === 'number' ? data.count : 0;
      if (lastCount !== null && c > lastCount) {
        showNewNotificationToast();
      }
      lastCount = c;
      setBadge(c);
      setTaskOpsAlertsBadge(c);
    });
  }

  $(function () {
    if (!document.getElementById('navbar-notification-badge')) {
      return;
    }
    lastCount = parseBadgeCount();
    // First poll happens after the interval, not immediately — the badge is
    // already server-rendered with the cached count.
    setInterval(poll, pollMs);
    document.addEventListener('visibilitychange', function () {
      if (!document.hidden) {
        poll();
      }
    });
  });
})(jQuery);
</script>
