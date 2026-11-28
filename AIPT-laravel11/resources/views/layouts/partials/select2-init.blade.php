{{-- Global Select2 initializer: opt-in only.
     Selects with class="select2" or data-select2 attribute are auto-Select2.
     Plain <select class="form-control"> are intentionally left as native HTML
     so pages with their own Select2 init (and so DataTable internal length
     selects) keep working without conflicts.
     If you want a select to skip the global init even when it has .select2,
     add data-no-select2 to it. --}}
<script>
(function ($) {
  'use strict';
  if (typeof $ === 'undefined' || !$.fn || !$.fn.select2) return;

  var SELECTOR = 'select.select2, select[data-select2]';

  function shouldSkip(el) {
    if (!el) return true;
    if (el.hasAttribute('data-no-select2')) return true;
    if (el.classList && el.classList.contains('no-select2')) return true;
    return false;
  }

  function initOne(el) {
    if (shouldSkip(el)) return;
    var $el = $(el);
    if ($el.data('select2')) return; // already initialized

    var opts = {
      theme: 'bootstrap4',
      width: '100%'
    };

    if (el.multiple) {
      opts.closeOnSelect = false;
    }

    // Better dropdown placement inside modals
    var $modal = $el.closest('.modal');
    if ($modal.length) {
      opts.dropdownParent = $modal;
    }

    try {
      $el.select2(opts);
    } catch (e) {
      // Page may run its own Select2 init with different options; ignore.
    }
  }

  function initAll(root) {
    var ctx = root || document;
    var nodes = ctx.querySelectorAll ? ctx.querySelectorAll(SELECTOR) : [];
    for (var i = 0; i < nodes.length; i++) initOne(nodes[i]);
  }

  $(function () {
    initAll(document);

    // Re-init for selects added dynamically inside modals.
    document.addEventListener('shown.bs.modal', function (e) {
      initAll(e.target);
    }, true);
  });
})(window.jQuery);
</script>

