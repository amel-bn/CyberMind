$(function () {

    
    // 1. STICKY NAVIGATION + ACTIVE LINKS

    var $nav = $('#nav');
    var $links = $('#menu a');

    function updateNavigation() {
        var y = $(window).scrollTop();

        $nav.toggleClass('scrolled', y > 40);

        var currentSection = '';

        $links.each(function () {
            var href = $(this).attr('href');

            if (!href || href.charAt(0) !== '#') return;

            var $section = $(href);

            if ($section.length && $section.offset().top - 120 <= y) {
                currentSection = href;
            }
        });

        if (currentSection) {
            $links.removeClass('active');
            $links.filter('[href="' + currentSection + '"]').addClass('active');
        }
    }

    $(window).on('scroll', updateNavigation);
    updateNavigation();


    // =================================
    // 2. MOBILE MENU
    // =================================

    $('#burger').on('click', function () {
        var open = $('#menu').toggleClass('open').hasClass('open');
        $(this).attr('aria-expanded', open);
    });

    $('#menu a').on('click', function () {
        $('#menu').removeClass('open');
        $('#burger').attr('aria-expanded', false);
    });


    // =================================
    // 3. COUNTDOWN TO CYBERMIND 2027
    // =================================

    // May 20, 2027 at 09:00 AM (month 4 = May in JavaScript)
    (function () {
  var box = document.getElementById('countdown');
  if (!box) return;

  var target = new Date(box.dataset.start).getTime();
  var d = document.getElementById('cd-d');
  var h = document.getElementById('cd-h');
  var m = document.getElementById('cd-m');
  var s = document.getElementById('cd-s');
  var status = document.querySelector('.countdown-status');

  function pad(n, len) { return String(n).padStart(len, '0'); }

  function tick() {
    var diff = target - Date.now();

    if (diff <= 0) {
      d.textContent = '000'; h.textContent = '00';
      m.textContent = '00';  s.textContent = '00';
      if (status) status.textContent = 'LIVE NOW';
      return;
    }

    d.textContent = pad(Math.floor(diff / 86400000), 3);
    h.textContent = pad(Math.floor(diff / 3600000) % 24, 2);
    m.textContent = pad(Math.floor(diff / 60000) % 60, 2);
    s.textContent = pad(Math.floor(diff / 1000) % 60, 2);
  }

  tick();
  setInterval(tick, 1000);
})();


    // =================================
    // 4. PROGRAM: 4-DAY TABS
    // =================================

    var $tabs = $('.day-tab');

    function showDay($tab) {
        $tabs.removeClass('active').attr({ 'aria-selected': 'false', tabindex: '-1' });
        $tab.addClass('active').attr({ 'aria-selected': 'true', tabindex: '0' });

        $('.day-panel').attr('hidden', true);
        $('#' + $tab.attr('aria-controls')).removeAttr('hidden');
    }

    $tabs.on('click', function () { showDay($(this)); });

    // Arrow keys move between the day tabs
    $tabs.on('keydown', function (e) {
        var i = $tabs.index(this), n = $tabs.length, next = null;

        if (e.key === 'ArrowRight') next = (i + 1) % n;
        if (e.key === 'ArrowLeft')  next = (i - 1 + n) % n;
        if (next === null) return;

        e.preventDefault();
        showDay($tabs.eq(next));
        $tabs.eq(next).trigger('focus');
    });


    // =================================
    // 5. FAQ: ONE ANSWER OPEN AT A TIME
    // =================================

    $('.faq-item summary').on('click', function () {
        $('.faq-item[open]').not($(this).parent()).removeAttr('open');
    });


    // =================================
    // 6. CONTACT FORM VALIDATION
    // =================================

    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    function setError($field, message) {
        $field.addClass('is-invalid').siblings('.field-error').text(message);
        return false;
    }

    $('#contact-form').on('submit', function (e) {
        var $form = $(this);
        var valid = true;

        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.field-error').text('');
        $('#form-success').attr('hidden', true);

        var $name = $('#c-name'), $email = $('#c-email'),
            $subject = $('#c-subject'), $message = $('#c-message');

        if ($.trim($name.val()).length < 2) valid = setError($name, 'Please enter your name.');

        if (!$.trim($email.val())) valid = setError($email, 'Please enter your e-mail.');
        else if (!emailPattern.test($email.val())) valid = setError($email, 'This e-mail address is not valid.');

        if ($.trim($subject.val()).length < 3) valid = setError($subject, 'Please enter a subject.');

        if ($.trim($message.val()).length < 10) valid = setError($message, 'Your message must have at least 10 characters.');

        if (!valid) {
            e.preventDefault();
            $form.find('.is-invalid').first().trigger('focus');
            return;
        }

        // Demo mode: remove data-demo="true" from the form once contact.php is ready
        if ($form.data('demo')) {
            e.preventDefault();
            $('#form-success').removeAttr('hidden');
            $form[0].reset();
        }
    });

});