/**
 * LearnHub LMS — Main JavaScript
 * Vanilla JS, no dependencies beyond Bootstrap 5
 */

'use strict';

/* ── Wishlist toggle (AJAX) ──────────────────────────── */
document.addEventListener('click', async e => {
  const btn = e.target.closest('.btn-wishlist');
  if (!btn) return;
  e.preventDefault();
  const courseId = btn.dataset.courseId;
  try {
    const res  = await fetch(`/lms/api/wishlist.php?course_id=${courseId}`, { method: 'POST' });
    const data = await res.json();
    if (data.status === 'added') {
      btn.classList.add('active');
      btn.innerHTML = '<i class="bi bi-heart-fill text-danger"></i>';
      showToast('Added to wishlist!', 'success');
    } else if (data.status === 'removed') {
      btn.classList.remove('active');
      btn.innerHTML = '<i class="bi bi-heart"></i>';
      showToast('Removed from wishlist.', 'info');
    } else if (data.status === 'login') {
      window.location.href = '/lms/login.php';
    }
  } catch (err) {
    showToast('Something went wrong.', 'error');
  }
});

/* ── Coupon validation (AJAX) ───────────────────────── */
const couponBtn = document.getElementById('apply-coupon-btn');
if (couponBtn) {
  couponBtn.addEventListener('click', async () => {
    const code     = document.getElementById('coupon-input')?.value.trim();
    const priceEl  = document.getElementById('enroll-price');
    const msgEl    = document.getElementById('coupon-msg');
    const courseId = couponBtn.dataset.courseId;
    if (!code) return;
    try {
      const res  = await fetch(`/lms/api/coupon.php?code=${encodeURIComponent(code)}&course_id=${courseId}`);
      const data = await res.json();
      if (data.valid) {
        msgEl.innerHTML = `<span class="text-success"><i class="bi bi-check-circle"></i> ${data.msg} — You save ₹${data.discount}</span>`;
        if (priceEl) priceEl.dataset.final = data.final;
        document.getElementById('final-price-display').textContent = '₹' + Number(data.final).toFixed(2);
        document.getElementById('coupon-hidden').value = code;
      } else {
        msgEl.innerHTML = `<span class="text-danger"><i class="bi bi-x-circle"></i> ${data.msg}</span>`;
      }
    } catch { msgEl.innerHTML = '<span class="text-danger">Error checking coupon.</span>'; }
  });
}

/* ── Mark lesson complete (AJAX) ────────────────────── */
const completeBtn = document.getElementById('mark-complete-btn');
if (completeBtn) {
  completeBtn.addEventListener('click', async () => {
    const lessonId = completeBtn.dataset.lessonId;
    const courseId = completeBtn.dataset.courseId;
    const res  = await fetch(`/lms/api/progress.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `lesson_id=${lessonId}&course_id=${courseId}`
    });
    const data = await res.json();
    if (data.ok) {
      completeBtn.innerHTML = '<i class="bi bi-check-circle-fill text-success me-2"></i>Completed!';
      completeBtn.disabled = true;
      // update sidebar
      const sideItem = document.querySelector(`.lesson-item[data-lesson-id="${lessonId}"]`);
      if (sideItem) {
        sideItem.querySelector('.check-icon')?.remove();
        const icon = document.createElement('i');
        icon.className = 'bi bi-check-circle-fill check-icon';
        sideItem.prepend(icon);
      }
      // update progress bar
      const bar = document.getElementById('course-progress-bar');
      if (bar && data.progress !== undefined) {
        bar.style.width = data.progress + '%';
        bar.textContent = data.progress + '%';
        bar.setAttribute('aria-valuenow', data.progress);
      }
      showToast('Lesson marked as complete!', 'success');
    }
  });
}

/* ── Star rating UI ─────────────────────────────────── */
document.querySelectorAll('.star-input input').forEach(radio => {
  radio.addEventListener('change', () => {
    document.querySelectorAll('.star-input label').forEach((lbl, idx) => {
      lbl.style.color = idx >= radio.value ? '#ccc' : '#f1c40f';
    });
  });
});

/* ── Toast helper ───────────────────────────────────── */
function showToast(message, type = 'info') {
  const container = document.querySelector('.lms-toast') || (() => {
    const d = document.createElement('div');
    d.className = 'lms-toast';
    document.body.appendChild(d);
    return d;
  })();

  const bgMap = { success: 'bg-success', error: 'bg-danger', info: 'bg-primary', warning: 'bg-warning text-dark' };
  const el = document.createElement('div');
  el.className = `toast align-items-center text-white ${bgMap[type] || 'bg-secondary'} border-0 show mb-2`;
  el.setAttribute('role', 'alert');
  el.innerHTML = `<div class="d-flex">
    <div class="toast-body">${message}</div>
    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
  </div>`;
  container.appendChild(el);
  setTimeout(() => el.remove(), 4000);
}

/* ── Image preview on file input ────────────────────── */
document.querySelectorAll('.img-preview-input').forEach(input => {
  input.addEventListener('change', () => {
    const file = input.files[0];
    const preview = document.getElementById(input.dataset.preview);
    if (file && preview) {
      preview.src = URL.createObjectURL(file);
      preview.style.display = 'block';
    }
  });
});

/* ── Admin: confirm dangerous actions ───────────────── */
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
  });
});

/* ── Course filter form auto-submit ─────────────────── */
const filterSelects = document.querySelectorAll('.auto-submit-filter');
filterSelects.forEach(sel => {
  sel.addEventListener('change', () => sel.closest('form').submit());
});

/* ── Dynamic lesson add (instructor course editor) ──── */
let lessonCount = document.querySelectorAll('.lesson-row').length;

document.getElementById('add-lesson-btn')?.addEventListener('click', () => {
  lessonCount++;
  const container = document.getElementById('lessons-container');
  const row = document.createElement('div');
  row.className = 'lesson-row border rounded p-3 mb-2';
  row.innerHTML = `
    <div class="row g-2 align-items-center">
      <div class="col-md-5">
        <input type="text" name="lesson_title[]" class="form-control form-control-sm" placeholder="Lesson title" required>
      </div>
      <div class="col-md-5">
        <input type="url" name="lesson_video[]" class="form-control form-control-sm" placeholder="Video URL or YouTube embed URL">
      </div>
      <div class="col-md-1">
        <input type="number" name="lesson_duration[]" class="form-control form-control-sm" placeholder="Min" min="0">
      </div>
      <div class="col-md-1 text-end">
        <button type="button" class="btn btn-sm btn-outline-danger remove-lesson-btn"><i class="bi bi-trash"></i></button>
      </div>
    </div>`;
  container?.appendChild(row);
});

document.addEventListener('click', e => {
  if (e.target.closest('.remove-lesson-btn')) {
    e.target.closest('.lesson-row').remove();
  }
});

/* ── Scroll-to-top ──────────────────────────────────── */
const scrollBtn = document.getElementById('scroll-top-btn');
if (scrollBtn) {
  window.addEventListener('scroll', () => {
    scrollBtn.style.display = window.scrollY > 400 ? 'flex' : 'none';
  });
  scrollBtn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
}

/* ── Initialize Bootstrap tooltips ─────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-bs-toggle="tooltip"]')
    .forEach(el => new bootstrap.Tooltip(el));
});
