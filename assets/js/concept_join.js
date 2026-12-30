/* حنیف — اعتبارسنجی ثبت‌نام و ورود + بررسی زندهٔ یکتایی نام کاربری */
(function () {
  'use strict';
  var H = window.HANIEF || {};
  function toEn(s) {
    return String(s).replace(/[۰-۹]/g, function (d) { return '0123456789'['۰۱۲۳۴۵۶۷۸۹'.indexOf(d)]; })
      .replace(/[٠-٩]/g, function (d) { return '0123456789'['٠١٢٣٤٥٦٧٨٩'.indexOf(d)]; });
  }
  function cleanPhone(s) { return toEn(s).replace(/[\s\-()]/g, ''); }
  function setErr(form, key, msg) {
    var el = form.querySelector('[data-err="' + key + '"]');
    if (!el) return;
    el.textContent = msg || '';
    el.classList.toggle('is-on', !!msg);
  }
  function clearErrs(form) {
    form.querySelectorAll('[data-err]').forEach(function (el) {
      el.textContent = '';
      el.classList.remove('is-on');
    });
  }
  function setMsg(form, key, msg, ok) {
    var el = form.querySelector('[data-msg="' + key + '"]');
    if (!el) return;
    el.textContent = msg || '';
    el.classList.toggle('is-on', !!msg);
    el.classList.toggle('is-ok', !!ok);
    el.classList.toggle('is-bad', !!msg && !ok);
  }
  var reg = document.getElementById('formRegister');
  if (reg) {
    var uInput = reg.querySelector('[name=username]');
    var timer = null;
    function checkUsername() {
      var val = (uInput.value || '').trim();
      if (!val) { setMsg(reg, 'username', '', false); return; }
      if (!/^[A-Za-z][A-Za-z0-9_]{2,19}$/.test(val)) {
        setMsg(reg, 'username', 'نام کاربری باید با حرف لاتین شروع شود و ۳ تا ۲۰ کاراکتر از حروف لاتین، عدد یا _ باشد.', false);
        uInput.classList.remove('is-ok');
        return;
      }
      fetch(H.base + 'auth/username-check?u=' + encodeURIComponent(val), {credentials: 'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.ok) {
            setMsg(reg, 'username', 'این نام کاربری آزاد است ✓', true);
            uInput.classList.add('is-ok');
          } else {
            setMsg(reg, 'username', 'این نام کاربری قبلاً گرفته شده است.', false);
            uInput.classList.remove('is-ok');
          }
        }).catch(function () { setMsg(reg, 'username', '', false); });
    }
    if (uInput) {
      uInput.addEventListener('input', function () {
        uInput.classList.remove('is-ok');
        setMsg(reg, 'username', '', false);
        clearTimeout(timer);
        timer = setTimeout(checkUsername, 380);
      });
    }
    reg.addEventListener('submit', function (e) {
      clearErrs(reg);
      var name = (reg.querySelector('[name=name]').value || '').trim();
      var contact = (reg.querySelector('[name=contact]').value || '').trim();
      var username = (reg.querySelector('[name=username]').value || '').trim();
      var pw = reg.querySelector('[name=password]').value || '';
      var pw2 = reg.querySelector('[name=password2]').value || '';
      var bad = false;
      if (name.length < 3) { setErr(reg, 'name', 'نام و نام خانوادگی حداقل ۳ حرف باشد.'); bad = true; }
      if (!/^09\d{9}$/.test(cleanPhone(contact))) { setErr(reg, 'contact', 'فقط شماره موبایل ایران (۰۹xxxxxxxxx) پذیرفته می‌شود.'); bad = true; }
      if (!/^[A-Za-z][A-Za-z0-9_]{2,19}$/.test(username)) { setErr(reg, 'username', 'نام کاربری معتبر نیست.'); bad = true; }
      if (pw.length < 8) { setErr(reg, 'password', 'رمز عبور حداقل ۸ کاراکتر باشد.'); bad = true; }
      if (pw !== pw2) { setErr(reg, 'password2', 'تکرار رمز عبور با رمز عبور یکسان نیست.'); bad = true; }
      if (bad) { e.preventDefault(); return; }
      var btn = reg.querySelector('button[type=submit]');
      if (btn) btn.disabled = true;
      setTimeout(function () { if (btn) btn.disabled = false; }, 6000);
    });
  }
  var login = document.getElementById('formLogin');
  if (login) {
    login.addEventListener('submit', function (e) {
      clearErrs(login);
      var id = (login.querySelector('[name=identifier]').value || '').trim();
      var pw = login.querySelector('[name=password]').value || '';
      if (!id || !pw) {
        setErr(login, !id ? 'identifier' : 'password', 'این فیلد را پر کن.');
        e.preventDefault();
        return;
      }
      var btn = login.querySelector('button[type=submit]');
      if (btn) btn.disabled = true;
      setTimeout(function () { if (btn) btn.disabled = false; }, 6000);
    });
  }
})();
