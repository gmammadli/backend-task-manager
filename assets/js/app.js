$(function () {
    var csrf = $('meta[name="csrf-token"]').attr('content');

    function toast(message, isError) {
        var $t = $('<div class="toast" role="status"></div>').text(message);
        if (isError) { $t.css('background', '#c0392b'); }
        $('body').append($t);
        setTimeout(function () { $t.fadeOut(300, function () { $t.remove(); }); }, 2200);
    }

    // Подтверждение для форм с data-confirm (удаление)
    $('form[data-confirm]').on('submit', function (e) {
        if (!window.confirm($(this).data('confirm'))) { e.preventDefault(); }
    });

    // Смена статуса прямо из таблицы
    $('.status-select').on('change', function () {
        var $sel = $(this);
        $sel.prop('disabled', true);
        $.ajax({
            url: 'actions/update_status.php',
            method: 'POST',
            dataType: 'json',
            data: { id: $sel.data('id'), status: $sel.val(), csrf: csrf }
        }).done(function (res) {
            toast(res.message);
            // Перезагружаем, чтобы обновились карточки, прогресс и фильтры
            setTimeout(function () { window.location.reload(); }, 700);
        }).fail(function (xhr) {
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Request failed.';
            toast(msg, true);
            $sel.prop('disabled', false);
        });
    });
});

// Печать
$(function () {
    $('#btnPrint').on('click', function () { window.print(); });
});
