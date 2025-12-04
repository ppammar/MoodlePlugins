define(['jquery'], function($) {

  function fixAll() {
    $('.editor_atto .CodeMirror').each(function() {
      const $cm = $(this);
      // Skip if already fixed.
      if ($cm.data('ltrfixed')) { return; }
      $cm.attr('dir', 'ltr')
         .css({direction: 'ltr', textAlign: 'left', minHeight: '200px'});
      $cm.find('.CodeMirror-scroll,.CodeMirror-sizer,.CodeMirror-lines,pre')
         .css({direction: 'ltr', textAlign: 'left'});
      $cm.closest('.editor_atto').find('.CodeMirror-gutters')
         .css({left: 0, right: 'auto'});
      $cm.data('ltrfixed', true);
    });
  }

  return {
    init: function() {
      // Initial pass (in case HTML view is already open).
      fixAll();

      // Watch for CodeMirror being inserted (when user clicks HTML button).
      const obs = new MutationObserver(function() { fixAll(); });
      obs.observe(document.body, { childList: true, subtree: true });

      // Also re-run when any Atto HTML button is clicked (various selectors).
      $(document).on('click', '.atto_html_button, [data-action="toggle_html"], button[aria-label*="HTML"], button[title*="HTML"]', function() {
        setTimeout(fixAll, 50);
      });
    }
  };
});

