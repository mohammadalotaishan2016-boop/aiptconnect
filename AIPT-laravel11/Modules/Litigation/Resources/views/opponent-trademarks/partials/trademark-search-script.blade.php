<script>
  $('.select2-trademark-search').each(function () {
    $(this).select2({
      theme: 'bootstrap4',
      allowClear: true,
      placeholder: 'Select trademark',
      minimumInputLength: 2,
      ajax: {
        url: $(this).data('search-url'),
        dataType: 'json',
        delay: 250,
        data: function (params) {
          return { q: params.term, page: params.page || 1 };
        }
      }
    });
  });
</script>
