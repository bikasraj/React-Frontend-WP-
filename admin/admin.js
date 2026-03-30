(function ($) {
    'use strict';

    // Sync color picker ↔ text input
    $(document).on('input change', '.rfwp-color-picker', function () {
        var val = $(this).val();
        var name = $(this).attr('name');
        $('[data-sync="' + name + '"]').val(val);
        updatePreview();
    });

    $(document).on('input', '.rfwp-color-text', function () {
        var val = $(this).val().trim();
        var syncTarget = $(this).data('sync');
        if (/^#[0-9a-fA-F]{3,6}$/.test(val)) {
            $('#' + syncTarget).val(val);
            updatePreview();
        }
    });

    // Preloader radio selection visual
    $(document).on('change', '[name="rfwp_preloader"]', function () {
        $('.rfwp-preloader-option').removeClass('rfwp-preloader-option--active');
        $(this).closest('.rfwp-preloader-option').addClass('rfwp-preloader-option--active');
        updatePreview();
    });

    // Clear cache button
    $('#rfwp-clear-cache').on('click', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('Clearing…');
        $.post(RFWP_ADMIN.ajaxUrl, {
            action: 'rfwp_clear_cache',
            nonce: RFWP_ADMIN.nonce
        }, function (res) {
            if (res.success) {
                $btn.text('✓ Cache Cleared (' + res.data.cleared + ' items)');
                setTimeout(function () {
                    $btn.prop('disabled', false).html('<span class="dashicons dashicons-trash"></span> Clear Page Cache');
                }, 3000);
            } else {
                $btn.prop('disabled', false).text('Error — try again');
            }
        });
    });

    // Live preview
    function updatePreview() {
        var type   = $('[name="rfwp_preloader"]:checked').val() || 'spinner';
        var color  = $('#rfwp_preloader_color').val() || '#6c63ff';
        var bg     = $('#rfwp_preloader_bg').val() || '#ffffff';
        var $box   = $('#rfwp-preview-box .rfwp-preview-inner');
        var $anim  = $('#rfwp-preview-anim');

        $box.css('background', bg);
        $anim.empty();

        var html = '';
        var style = 'color:' + color + ';border-color:' + color + ';';

        switch (type) {
            case 'spinner':
                html = '<div style="width:36px;height:36px;border:3px solid rgba(0,0,0,.08);border-top-color:' + color + ';border-radius:50%;animation:rfwp-spin 0.8s linear infinite;"></div>';
                break;
            case 'dots':
                html = '<div style="display:flex;gap:8px;">' +
                    ['0s','0.15s','0.3s'].map(function(d){ return '<div style="width:10px;height:10px;background:'+color+';border-radius:50%;animation:rfwp-bounce 0.7s ease-in-out '+d+' infinite alternate;"></div>'; }).join('') +
                    '</div>';
                break;
            case 'bar':
                html = '<div style="width:120px;height:4px;background:rgba(0,0,0,.08);border-radius:4px;overflow:hidden;"><div style="height:100%;background:'+color+';border-radius:4px;animation:rfwp-bar-fill 1.2s ease-in-out infinite;"></div></div>';
                break;
            case 'pulse':
                html = '<div style="width:30px;height:30px;background:'+color+';border-radius:50%;animation:rfwp-pulse-anim 1s ease-in-out infinite;"></div>';
                break;
            case 'ring':
                html = '<div style="width:36px;height:36px;position:relative;">' +
                    [0,1,2,3].map(function(i){ return '<div style="position:absolute;inset:0;border:2px solid '+color+';border-radius:50%;opacity:'+(1-i*0.25)+';animation:rfwp-spin '+(0.8+i*0.15)+'s linear infinite '+(i*-0.1)+'s;"></div>'; }).join('') +
                    '</div>';
                break;
            case 'ripple':
                html = '<div style="position:relative;width:40px;height:40px;">' +
                    [0,1].map(function(i){ return '<div style="position:absolute;inset:0;border:2px solid '+color+';border-radius:50%;opacity:1;animation:rfwp-ripple 1.5s cubic-bezier(0,0.2,0.8,1) '+(i*0.5)+'s infinite;"></div>'; }).join('') +
                    '</div>';
                break;
            case 'logo':
                html = '<div style="font-size:13px;color:'+color+';font-weight:600;">🖼 Logo Preloader</div>';
                break;
            case 'none':
                html = '<div style="font-size:13px;color:#9ca3af;">No preloader</div>';
                break;
        }

        $anim.html(html);
    }

    // Inject preview keyframes if not already added
    if (!document.getElementById('rfwp-preview-keyframes')) {
        var kf = document.createElement('style');
        kf.id = 'rfwp-preview-keyframes';
        kf.textContent = [
            '@keyframes rfwp-spin { to { transform: rotate(360deg); } }',
            '@keyframes rfwp-bounce { from { transform: translateY(0); } to { transform: translateY(-8px); } }',
            '@keyframes rfwp-bar-fill { 0%,100% { transform: translateX(-100%); } 50% { transform: translateX(0); } }',
            '@keyframes rfwp-pulse-anim { 0%,100% { transform: scale(1); opacity:1; } 50% { transform: scale(1.3); opacity:.6; } }',
            '@keyframes rfwp-ripple { 0% { transform: scale(.3); opacity:1; } 100% { transform: scale(1.4); opacity:0; } }',
        ].join('');
        document.head.appendChild(kf);
    }

    // Initial preview on load
    updatePreview();

})(jQuery);
