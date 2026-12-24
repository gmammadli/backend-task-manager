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

// Форма задачи: удобный ввод процента и даты
$(function () {
    // Процент: при клике всё число выделяется, поэтому новая цифра заменяет 0
    $('#completion').on('focus', function () {
        var el = this;
        setTimeout(function () { el.select(); }, 0);
    });

    // Дата: обычное текстовое поле dd.mm.yyyy, точки ставятся автоматически
    var $due = $('#due_date');
    if (!$due.length) { return; }

    function maskDate(raw) {
        var iso = /^(\d{4})-(\d{2})-(\d{2})$/.exec(raw);          // вставили 2026-12-25
        if (iso) { return iso[3] + '.' + iso[2] + '.' + iso[1]; }
        var d = raw.replace(/\D/g, '').slice(0, 8);
        if (d.length > 4) { return d.slice(0, 2) + '.' + d.slice(2, 4) + '.' + d.slice(4); }
        if (d.length > 2) { return d.slice(0, 2) + '.' + d.slice(2); }
        return d;
    }
    $due.on('input', function () { this.value = maskDate(this.value); });

    // Кнопка календаря (необязательна: дату можно просто напечатать)
    var picker = document.getElementById('duePicker');
    var $btn = $('#dueCalendarBtn').prop('hidden', false);
    $btn.on('click', function () {
        var m = /^(\d{2})\.(\d{2})\.(\d{4})$/.exec($due.val());
        picker.value = m ? m[3] + '-' + m[2] + '-' + m[1] : '';
        if (picker.showPicker) { picker.showPicker(); } else { picker.focus(); picker.click(); }
    });
    $(picker).on('change', function () {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(picker.value);
        if (m) { $due.val(m[3] + '.' + m[2] + '.' + m[1]).trigger('focus'); }
    });
});