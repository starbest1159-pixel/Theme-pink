(function () {
  'use strict';

  // เมนูมือถือ
  var sb = document.getElementById('sidebar');
  var tg = document.getElementById('sidebarToggle');
  if (sb && tg) {
    tg.addEventListener('click', function () { sb.classList.toggle('open'); });
    document.addEventListener('click', function (e) {
      if (sb.classList.contains('open') && !sb.contains(e.target) && !tg.contains(e.target)) sb.classList.remove('open');
    });
  }

  // ข้อความแจ้งผลจาก session (สำเร็จ/ผิดพลาด)
  var f = window.__flash || {};
  if (window.Swal) {
    if (f.success) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: f.success, showConfirmButton: false, timer: 3200, timerProgressBar: true });
    if (f.error) Swal.fire({ icon: 'error', title: 'ทำรายการไม่สำเร็จ', text: f.error, confirmButtonText: 'ตกลง', confirmButtonColor: '#A6192E' });
  }

  // ยืนยันก่อนลบ: <form data-confirm="ข้อความ">
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form.matches || !form.matches('form[data-confirm]') || form.dataset.confirmed) return;
    e.preventDefault();
    Swal.fire({
      title: 'ยืนยันการทำรายการ', text: form.dataset.confirm, icon: 'warning', showCancelButton: true,
      confirmButtonText: form.dataset.confirmLabel || 'ลบเลย', cancelButtonText: 'ยกเลิก',
      confirmButtonColor: '#A6192E', cancelButtonColor: '#667385', reverseButtons: true, focusCancel: true
    }).then(function (r) { if (r.isConfirmed) { form.dataset.confirmed = '1'; form.submit(); } });
  });

  // ตัวอย่างรูปก่อนอัปโหลด: <input type=file data-preview="#id">
  document.querySelectorAll('input[type=file][data-preview]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var img = document.querySelector(inp.dataset.preview);
      if (img && inp.files && inp.files[0]) img.src = URL.createObjectURL(inp.files[0]);
    });
  });

  // ตรวจค่าซ้ำ: <input data-dup="movie.title" data-ignore="5">
  var timer;
  document.querySelectorAll('input[data-dup]').forEach(function (inp) {
    var hint = document.createElement('div');
    hint.className = 'dup-hint';
    hint.textContent = 'มีข้อมูลนี้ในระบบแล้ว';
    inp.insertAdjacentElement('afterend', hint);
    inp.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(function () {
        if (!inp.value.trim()) { hint.classList.remove('show'); return; }
        var q = new URLSearchParams({ field: inp.dataset.dup, value: inp.value, ignore: inp.dataset.ignore || '' });
        fetch(window.__dupUrl + '?' + q, { headers: { 'Accept': 'application/json' } })
          .then(function (r) { return r.json(); })
          .then(function (d) { hint.classList.toggle('show', !!d.exists); })
          .catch(function () {});
      }, 350);
    });
  });

  // ป้องกันกดบันทึกซ้ำ
  document.addEventListener('submit', function (e) {
    var b = e.target.querySelector && e.target.querySelector('button[type=submit][data-once]');
    if (b && !e.defaultPrevented) { b.disabled = true; b.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>กำลังบันทึก'; }
  });
})();
