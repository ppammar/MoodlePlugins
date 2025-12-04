<?php
defined('MOODLE_INTERNAL') || die();

function local_paymentgate_extend_navigation(\global_navigation $nav): void {
    global $USER, $PAGE;

    if (!isloggedin() || isguestuser()) {
        return;
    }

    $sysctx = \context_system::instance();
    $bypass = has_capability('local/paymentgate:bypass', $sysctx);
    $paid   = \local_paymentgate\api::user_is_paid($USER->id);

    // Optional quick "Pay now" link in nav.
    $node = $nav->add(
        get_string('nav_paynow', 'local_paymentgate'),
        new \moodle_url('/local/paymentgate/pay.php'),
        \navigation_node::TYPE_CUSTOM,
        null,
        'local_paymentgate_paynow'
    );
    $node->showinflatnavigation = true;

    // ----------------------------------------------------------------------
    // Gentle banner on Profile and My courses when unpaid (no disabling here).
    // ----------------------------------------------------------------------
    $amount = (float)(get_config('local_paymentgate', 'amount') ?? 0.0);
    if (!$paid && !$bypass && $amount > 0) {
        $onprofile   = $PAGE->url->compare(new \moodle_url('/user/profile.php'), URL_MATCH_BASE);
        $onmycourses = $PAGE->url->compare(new \moodle_url('/my/courses.php'), URL_MATCH_BASE);

        if ($onprofile || $onmycourses) {
            // Use courseid=0 for site-wide payment.
            $payurl   = (new \moodle_url('/local/paymentgate/pay.php', ['courseid' => 0]))->out(false);
            // Reuse existing message to avoid missing strings.
            $message  = get_string('msg_payment_required', 'local_paymentgate');
            $btntext  = get_string('paynow', 'local_paymentgate');

            $payurljs   = json_encode($payurl, JSON_UNESCAPED_SLASHES);
            $messagejs  = json_encode($message, JSON_UNESCAPED_UNICODE);
            $buttontext = json_encode($btntext, JSON_UNESCAPED_UNICODE);

            $jsbanner = <<<JS
(function(){
  function ready(fn){ if(document.readyState!=='loading'){fn();} else {document.addEventListener('DOMContentLoaded', fn);} }
  function findContainer(){
    return document.querySelector('#region-main .card .card-body, #region-main .generalbox, #region-main');
  }
  function injectBanner(){
    var container = findContainer();
    if(!container) return;
    if (container.querySelector('.local-paymentgate-alert')) return;
    var div = document.createElement('div');
    div.className = 'alert alert-warning local-paymentgate-alert';
    var msg = {$messagejs};
    var url = {$payurljs};
    var btn = {$buttontext};
    div.innerHTML = '<strong>' + msg + '</strong> ' +
                    '<a class="btn btn-primary btn-sm ms-2" href="' + url + '">' + btn + '</a>';
    container.insertBefore(div, container.firstChild);
  }
  ready(injectBanner);
})();
JS;
            $PAGE->requires->js_init_code($jsbanner);
        }
    }

    // ----------------------------------------------------------------------
    // Enrol page enforcement (disable button for unpaid; re-enable for paid).
    // ----------------------------------------------------------------------
    $isonenrolindex = ($PAGE->pagetype === 'enrol-index')
        || $PAGE->url->compare(new \moodle_url('/enrol/index.php'), URL_MATCH_BASE);

    if (!$isonenrolindex) {
        return;
    }

    // Common selectors.
    $selectors = implode(",\n", [
        '#region-main form#enrolselfbutton input[type=submit]',
        '#region-main form.enrolmentoptions input[type=submit]',
        '#region-main button[name="enrolme"]',
        '#region-main input#id_submitbutton',
        '#region-main .enrolbuttons input[type=submit]',
    ]);
    $selectorsjs = json_encode($selectors, JSON_UNESCAPED_SLASHES);

    if ($paid || $bypass) {
        // ==== PAID/BYPASS: inject inline <style> via JS + re-enable buttons ====
        $overridecss = $selectors . " {\n    pointer-events: auto !important;\n    opacity: 1 !important;\n}\n";
        $overridecssjs = '(function(){var css=' . json_encode($overridecss, JSON_UNESCAPED_SLASHES) . ';var s=document.createElement("style");s.textContent=css;document.head.appendChild(s);})();';
        $PAGE->requires->js_init_code($overridecssjs);

        $jsenable = <<<JS
(function(){
  function ready(fn){ if(document.readyState!=='loading'){fn();} else {document.addEventListener('DOMContentLoaded', fn);} }
  function enableNow(){
    document.querySelectorAll('fieldset[disabled]').forEach(function(fs){
      try { fs.removeAttribute('disabled'); } catch(e){}
    });
    var sel = {$selectorsjs};
    document.querySelectorAll(sel).forEach(function(b){
      try {
        var c = b.cloneNode(true);
        c.disabled = false;
        c.classList.remove('disabled');
        c.style.pointerEvents = '';
        c.removeAttribute('aria-disabled');
        if (c.title === 'Payment required') { c.removeAttribute('title'); }
        b.replaceWith(c);
      } catch(e){}
    });
    document.querySelectorAll('.enrolbuttons, form.mform').forEach(function(el){
      try { el.style.pointerEvents = ''; } catch(e){}
    });
    document.querySelectorAll('.local-paymentgate-alert').forEach(function(n){ try { n.remove(); } catch(e){} });
  }
  ready(function(){
    var tries = 0, max = 20;
    (function tick(){ enableNow(); if (++tries < max) { setTimeout(tick, 150); } })();
  });
})();
JS;
        $PAGE->requires->js_init_code($jsenable);
        return;
    }

    // ==== UNPAID on enrol page ====
    // Include the courseid from enrol page (if present) in the Pay Now link.
    $courseid = (int)($PAGE->url->param('id') ?? 0);

    $PAGE->requires->css(new \moodle_url('/local/paymentgate/styles.css'));

    $payurl   = (new \moodle_url('/local/paymentgate/pay.php', ['courseid' => $courseid]))->out(false);
    $message  = get_string('msg_payment_required', 'local_paymentgate');
    $payurljs = json_encode($payurl, JSON_UNESCAPED_SLASHES);
    $messagejs = json_encode($message, JSON_UNESCAPED_SLASHES);

    $jsdisable = <<<JS
(function(){
  function ready(fn){ if(document.readyState!=='loading'){fn();} else {document.addEventListener('DOMContentLoaded', fn);} }
  function disableButtons(){
    var sel = {$selectorsjs};
    document.querySelectorAll(sel).forEach(function(btn){
      try{
        btn.disabled = true;
        btn.classList.add('disabled');
        btn.style.pointerEvents = 'none';
        btn.setAttribute('aria-disabled','true');
        btn.title = 'Payment required';
      }catch(e){}
    });
  }
  function findContainer(){
    return document.querySelector('#region-main .card .card-body, #region-main .enrolmentoptions, #region-main .generalbox, #region-main');
  }
  function injectBanner(){
    var container = findContainer();
    if(!container) return;
    if (container.querySelector('.local-paymentgate-alert')) return;
    var div = document.createElement('div');
    div.className = 'alert alert-warning local-paymentgate-alert';
    var msg = {$messagejs};
    var url = {$payurljs};
    div.innerHTML = '<strong>' + msg + '</strong> ' +
                    '<a class="btn btn-primary btn-sm ms-2" href="' + url + '">Pay now</a>';
    container.insertBefore(div, container.firstChild);
  }
  function run(){ disableButtons(); injectBanner(); }
  ready(function(){
    var tries=0, max=20; (function tick(){ run(); if(++tries<max){ setTimeout(tick,150);} })();
  });
})();
JS;
    $PAGE->requires->js_init_code($jsdisable);
}
