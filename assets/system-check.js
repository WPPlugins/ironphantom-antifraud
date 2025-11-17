jQuery(document).ready(function ($) {

    const startBtn = $('#ironphantom-start');
    const checklist = $('#ironphantom-checklist');
    const resultBox = $('#ironphantom-result');

    function animateItem(item, status, label) {
        const el = checklist.find(`[data-check="${item}"]`);
        el.removeClass('ok fail warn running');
        el.addClass(status);

        let icon = '';
        if (status === 'ok') icon = '✅';
        else if (status === 'warn') icon = '⚠️';
        else icon = '❌';

        el.html(`<span class="check-icon">${icon}</span> ${label}`);
    }

    function startProgressAnimation() {
        resultBox.html('<div class="iron-progress"><div class="bar"></div></div>');
        const bar = $('.iron-progress .bar');
        let width = 0;
        const timer = setInterval(() => {
            width += 2;
            bar.css('width', width + '%');
            if (width >= 100) clearInterval(timer);
        }, 60);
    }

    startBtn.on('click', function (e) {
        e.preventDefault();
        startBtn.prop('disabled', true).text('Checking...');
        resultBox.empty();
        checklist.find('.check-item').each(function () {
            $(this).removeClass('ok fail warn').addClass('running').html('⏳ Checking...');
        });

        startProgressAnimation();

        $.post(IronPhantomAjax.ajax_url, {
            action: 'ironphantom_system_check',
            nonce: IronPhantomAjax.nonce
        }).done(function (response) {
            if (!response.success) {
                resultBox.html('<div class="iron-error">❌ Error: Unable to run system check.</div>');
                startBtn.prop('disabled', false).text('Start Check');
                return;
            }

            const results = response.data;
            $.each(results, function (key, data) {
                animateItem(key, data.status, `${data.label}`);
            });

            const allOK = Object.values(results).every(r => r.status === 'ok');
            if (allOK) {
                resultBox.html('<div class="iron-success">✅ System looks ready for IronPhantom.</div>');
            } else {
                resultBox.html('<div class="iron-warning">⚠️ Some checks returned warnings or errors. Please review above.</div>');
            }

            startBtn.prop('disabled', false).text('Re-run Check');
        }).fail(function () {
            resultBox.html('<div class="iron-error">❌ Connection error. Please try again.</div>');
            startBtn.prop('disabled', false).text('Start Check');
        });
    });

});
