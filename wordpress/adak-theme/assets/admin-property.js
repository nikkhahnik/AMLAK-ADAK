jQuery(function ($) {
  var frame;
  function row(id, url, caption) {
    var html = '<div class="adak-photo-row" style="display:flex;gap:8px;align-items:center;margin:8px 0">';
    if (url) html += '<img src="' + url + '" alt="" width="72" height="72" style="object-fit:cover">';
    html += '<input type="hidden" name="adak_photo_id[]" value="' + id + '">';
    html += '<input type="text" name="adak_photo_caption[]" class="widefat" value="' + (caption || '') + '" placeholder="شرح عکس">';
    html += '<button type="button" class="button adak-photo-remove">حذف</button></div>';
    $('#adak-photos').append(html);
  }
  $('#adak-add-photos').on('click', function (event) {
    event.preventDefault();
    frame = wp.media({ title: 'عکس‌های ملک', multiple: true, library: { type: 'image' } });
    frame.on('select', function () {
      frame.state().get('selection').each(function (attachment) {
        var data = attachment.toJSON();
        var thumb = data.sizes && data.sizes.thumbnail ? data.sizes.thumbnail.url : data.url;
        row(data.id, thumb, '');
      });
    });
    frame.open();
  });
  $(document).on('click', '.adak-photo-remove', function (event) {
    event.preventDefault();
    $(this).closest('.adak-photo-row').remove();
  });
});
