define(['core/log'], function(log) {
    return {
        init: function() {
            document.addEventListener('click', function(e) {
                const a = e.target.closest('a.externalcontactform-link');
                if (!a) { return; }
                // Force new tab for primary nav link (footer already has target).
                e.preventDefault();
                window.open(a.href, '_blank', 'noopener');
            }, true);
        }
    };
});
