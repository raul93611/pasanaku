// Pasanaku — app.js (no build step; SortableJS comes from the CDN)

const fmtBs = n => 'Bs ' + Math.round(n || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;
// Rewrites a status chip; lead is a dot by default, an icon class, or '' for none.
const setChip = (el, cls, label, icon) => {
  el.className = 'chip ' + cls;
  el.innerHTML = icon === undefined ? '<span class="dot"></span>' : icon ? `<i class="bi ${icon}" aria-hidden="true"></i>` : '';
  el.append(label);
};
const SPINNER = '<span class="spinner" aria-hidden="true"></span>';

async function postForm(url, params) {
  const res = await fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: params instanceof URLSearchParams ? params : new URLSearchParams(params),
  });
  if (!res.ok) throw new Error('HTTP ' + res.status);
  return res.json();
}

// Put a button into its in-flight state; returns a function that restores it.
function setLoading(btn, label) {
  const html = btn.innerHTML;
  btn.disabled = true;
  btn.classList.add('is-loading');
  btn.innerHTML = SPINNER + label;
  return () => { btn.disabled = false; btn.classList.remove('is-loading'); btn.innerHTML = html; };
}

// ── TOASTS ──────────────────────────────────────────────────────────────────
const TOAST_ICONS = { success: 'bi-check-lg', error: 'bi-exclamation-lg', warning: 'bi-exclamation-lg', info: 'bi-info-lg' };

function dismissToast(el) {
  if (!el || el.classList.contains('is-leaving')) return;
  el.classList.add('is-leaving');
  setTimeout(() => el.remove(), 250);
}
function armToast(el) {
  setTimeout(() => dismissToast(el), el.classList.contains('error') ? 5000 : 3200);
}

function showToast(title, type = 'success', detail = '') {
  const box = document.querySelector('.toasts');
  if (!box) return;
  const el = document.createElement('div');
  el.className = `pk-toast ${type}`;
  el.dataset.testid = 'toast';
  el.innerHTML = `<span class="t-ico"><i class="bi ${TOAST_ICONS[type] || TOAST_ICONS.info}" aria-hidden="true"></i></span>
    <div class="t-body"><strong></strong>${detail ? '<span></span>' : ''}</div>
    <button type="button" class="icon-btn" data-dismiss-toast aria-label="Cerrar aviso"><i class="bi bi-x-lg"></i></button>`;
  el.querySelector('strong').textContent = title;
  if (detail) el.querySelector('.t-body span').textContent = detail;
  [...box.children].slice(0, -2).forEach(dismissToast); // keep at most 3
  box.appendChild(el);
  armToast(el);
}

// ── SHEETS (bottom sheet on phone, centred dialog on desktop) ────────────────
const modalStack = [];

function openModal(id, opener) {
  const m = document.getElementById(id);
  if (!m) return;
  m.classList.add('is-open');
  m._opener = opener || document.activeElement;
  modalStack.push(m);
  document.documentElement.classList.add('modal-open');
  const first = m.querySelector('[data-autofocus]') || m.querySelector('input:not([type=hidden]):not([disabled]), textarea:not([readonly]), .sheet-foot .pk-btn:not([disabled])');
  first?.focus({ preventScroll: true });
}

function closeModal(id) {
  const m = typeof id === 'string' ? document.getElementById(id) : id;
  if (!m || !m.classList.contains('is-open') || m.dataset.busy) return;
  m.classList.remove('is-open');
  modalStack.splice(modalStack.indexOf(m), 1);
  if (!modalStack.length) document.documentElement.classList.remove('modal-open');
  m._opener?.focus?.({ preventScroll: true });
}

document.addEventListener('click', e => {
  const open = e.target.closest('[data-open-modal]');
  if (open) { openModal(open.dataset.openModal, open); return; }
  const close = e.target.closest('[data-close-modal], .sheet-bg');
  if (close) { closeModal(close.closest('.sheet-overlay')); return; }
  const dismiss = e.target.closest('[data-dismiss-toast]');
  if (dismiss) dismissToast(dismiss.closest('.pk-toast'));
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape' && modalStack.length) closeModal(modalStack[modalStack.length - 1]);
});

// Plain form posts: show the in-flight state on the submit button.
document.addEventListener('submit', e => {
  const form = e.target;
  if (!form.matches('[data-loading]') || e.defaultPrevented) return;
  const btn = form.querySelector('button[type=submit]');
  if (btn) setLoading(btn, form.dataset.loading);
  form.closest('.sheet-overlay')?.setAttribute('data-busy', '1');
});

// ── DETAIL: segmented panels (phone) ────────────────────────────────────────
function initSegmented() {
  const seg = document.querySelector('[data-testid=seg]');
  if (!seg) return;
  seg.addEventListener('click', e => {
    const btn = e.target.closest('[data-panel]');
    if (!btn) return;
    const name = btn.dataset.panel;
    seg.querySelectorAll('[data-panel]').forEach(b => b.setAttribute('aria-pressed', String(b === btn)));
    document.querySelectorAll('.panel').forEach(p => p.classList.toggle('is-active', p.dataset.panelName === name));
    // Remember the panel in the URL and in the round chips, so a reload or a
    // round change lands on the same panel.
    const url = new URL(location.href);
    url.searchParams.set('tab', name);
    history.replaceState(null, '', url);
    document.querySelectorAll('.rchip').forEach(a => {
      const u = new URL(a.href, location.href);
      u.searchParams.set('tab', name);
      a.href = u.toString();
    });
  });
}

function centerActiveRound() {
  const row = document.querySelector('.rounds');
  const chip = row?.querySelector('[aria-current="true"]');
  if (chip) row.scrollLeft = chip.offsetLeft - (row.clientWidth - chip.offsetWidth) / 2;
}

function currentDetailUrl(extra) {
  const url = new URL(location.href);
  Object.entries(extra).forEach(([k, v]) => url.searchParams.set(k, v));
  return url.toString();
}

// ── DETAIL: payment toggle ──────────────────────────────────────────────────
let pendingPay = null;

function renderToggle(btn, paid) {
  btn.setAttribute('aria-checked', String(paid));
  btn.innerHTML = paid
    ? '<i class="bi bi-check-circle-fill" aria-hidden="true"></i>Pagado'
    : '<i class="bi bi-circle" aria-hidden="true"></i>Pendiente';
}

// Every element that depends on the paid count of the shown round.
function syncPaymentUI(pagados) {
  const panel = document.getElementById('pagos-panel');
  if (!panel) return;
  const total = Number(panel.dataset.total);
  const monto = Number(panel.dataset.monto);
  const faltan = total - pagados;
  const pct = total ? Math.round(pagados / total * 100) + '%' : '0%';
  const set = (sel, fn) => document.querySelectorAll(sel).forEach(fn);

  set('[data-testid=pagos-count]', el => { el.textContent = `${pagados} de ${total} pagaron`; });
  set('[data-testid=seg-count]', el => { el.textContent = `${pagados}/${total}`; });
  set('#recaudado-amount', el => { el.textContent = fmtBs(pagados * monto); });
  set('#pagos-pct, #entrega-pct', el => {
    el.style.width = pct;
    el.parentElement.classList.toggle('amber', faltan > 0);
    el.parentElement.setAttribute('aria-valuenow', pagados);
  });
  set('#entrega-pagados', el => { el.textContent = `${pagados} de ${total}`; });
  set('[data-testid=entrega-faltan]', el => {
    if (faltan > 0) setChip(el, 'chip-amber', `Faltan ${faltan}`, '');
    else setChip(el, 'chip-green', 'Completo', 'bi-check-lg');
  });
  set('#btn-registrar-entrega', el => { el.disabled = faltan > 0; });
  set('#entrega-hint', el => {
    el.hidden = faltan <= 0;
    el.textContent = `Se habilita cuando todos hayan pagado (${plural(faltan, 'pendiente', 'pendientes')}).`;
  });
  // The header status chip follows the round in progress only.
  if (panel.dataset.enCurso === '1') {
    set('[data-testid=detail-head] [data-testid=status-chip]', el => setChip(el,
      faltan > 0 ? 'chip-amber' : 'chip-green',
      faltan > 0 ? plural(faltan, 'pago pendiente', 'pagos pendientes') : 'Listo para entregar'));
  }
}

async function doTogglePago(btn, fecha) {
  const row = btn.closest('.pay-row');
  const params = { participante_id: btn.dataset.partId, ronda: btn.dataset.ronda, pasanaku_id: btn.dataset.pasanakuId };
  if (fecha) params.fecha_pago = fecha;
  const wasPaid = btn.getAttribute('aria-checked') === 'true';

  btn.disabled = true;
  btn.innerHTML = SPINNER + 'Guardando';
  try {
    const data = await postForm('?page=pasanaku&action=togglePago', params);
    if (!data.ok) throw new Error('not ok');
    renderToggle(btn, data.pagado);
    const fechaEl = row.querySelector('.pay-date');
    if (fechaEl) {
      fechaEl.hidden = !data.pagado;
      if (data.pagado && data.fecha_pago) {
        const [y, m, d] = data.fecha_pago.split('-');
        fechaEl.textContent = `Pagó el ${d}/${m}/${y}`;
      }
    }
    syncPaymentUI(data.pagados_count);
    const nombre = row.querySelector('.p-name')?.textContent.trim() || '';
    showToast(data.pagado ? 'Pago registrado' : 'Pago revertido', data.pagado ? 'success' : 'warning', `${nombre} · Ronda ${btn.dataset.ronda}`);
  } catch (err) {
    renderToggle(btn, wasPaid);
    showToast('No se pudo guardar el pago', 'error', 'Revisa tu conexión e intenta de nuevo.');
  } finally {
    btn.disabled = false;
  }
}

function initPayToggles() {
  document.querySelectorAll('.pay-toggle[data-part-id]').forEach(btn => {
    btn.addEventListener('click', () => {
      if (btn.getAttribute('aria-checked') === 'true') { doTogglePago(btn, null); return; }
      pendingPay = btn;
      const nombre = btn.closest('.pay-row')?.querySelector('.p-name')?.textContent.trim() || '';
      document.getElementById('pago-nombre-label').textContent = nombre;
      const input = document.getElementById('pago-fecha-input');
      input.value = input.max;
      openModal('modal-fecha-pago', btn);
    });
  });
  document.getElementById('modal-fecha-pago')?.addEventListener('submit', e => {
    e.preventDefault();
    const fecha = document.getElementById('pago-fecha-input').value;
    const btn = pendingPay;
    pendingPay = null;
    closeModal('modal-fecha-pago');
    if (btn) doTogglePago(btn, fecha);
  });
}

// ── DETAIL: drag & drop through the handle only ─────────────────────────────
function initSortable() {
  const list = document.getElementById('sortable-participants');
  if (!list || typeof Sortable === 'undefined') return;
  Sortable.create(list, {
    handle: '.handle:not(.locked)',
    draggable: '.prow',
    animation: 150,
    onEnd: async evt => {
      if (evt.oldIndex === evt.newIndex) return;
      const body = new URLSearchParams();
      list.querySelectorAll('[data-part-id]').forEach(el => body.append('orden[]', el.dataset.partId));
      body.append('pasanaku_id', list.dataset.pasanakuId);
      try {
        const data = await postForm('?page=pasanaku&action=reordenar', body);
        if (!data.ok) throw new Error('not ok');
        showToast('Orden actualizado');
        // Receptor badges, round chips and the entrega panel all derive from the
        // order on the server: reload instead of recomputing them here.
        setTimeout(() => location.reload(), 800);
      } catch (err) {
        showToast('No se pudo guardar el orden', 'error', 'Se restaurará el orden anterior.');
        setTimeout(() => location.reload(), 1500);
      }
    },
  });
}

// ── DETAIL: entrega ─────────────────────────────────────────────────────────
function initEntrega() {
  const btn = document.getElementById('btn-registrar-entrega');
  const modal = document.getElementById('modal-entrega');
  if (!btn || !modal) return;
  btn.addEventListener('click', () => {
    const notas = document.getElementById('entrega-notas')?.value.trim() || '';
    const wrap = modal.querySelector('[data-notes-preview]');
    wrap.hidden = !notas;
    wrap.querySelector('.notes-ro').textContent = notas;
    openModal('modal-entrega', btn);
  });
  modal.querySelector('[data-testid=confirm-entrega]').addEventListener('click', async e => {
    const confirm = e.currentTarget;
    const restore = setLoading(confirm, 'Registrando…');
    modal.dataset.busy = '1';
    try {
      const data = await postForm('?page=pasanaku&action=registrarEntrega', {
        pasanaku_id: confirm.dataset.pasanakuId,
        participante_id: confirm.dataset.partId,
        ronda: confirm.dataset.ronda,
        notas: document.getElementById('entrega-notas')?.value ?? '',
      });
      if (!data.ok) throw new Error(data.msg || 'Error al registrar entrega');
      showToast('Entrega registrada', 'success', confirm.dataset.resumen);
      setTimeout(() => location.assign(currentDetailUrl({ ronda: confirm.dataset.ronda, tab: 'entrega' })), 900);
    } catch (err) {
      delete modal.dataset.busy;
      restore();
      closeModal(modal);
      showToast('No se pudo registrar la entrega', 'error', err.message === 'Failed to fetch' ? 'Error de conexión.' : err.message);
    }
  });
}

// ── DETAIL: add / remove participants ───────────────────────────────────────
function initParticipantes() {
  const add = document.getElementById('modal-add-participante');
  add?.addEventListener('change', () => {
    const n = add.querySelectorAll('input[type=checkbox]:checked').length;
    add.querySelector('#add-count-label').textContent =
      n === 0 ? 'Ninguna seleccionada' : n === 1 ? '1 persona seleccionada' : n + ' personas seleccionadas';
    add.querySelector('#btn-add-submit').disabled = n === 0;
  });
  document.addEventListener('click', e => {
    const btn = e.target.closest('[data-remove-part]');
    if (!btn) return;
    const m = document.getElementById('modal-remove-part');
    m.querySelector('[name=participante_id]').value = btn.dataset.removePart;
    m.querySelector('[data-nombre]').textContent = btn.dataset.nombre;
    openModal('modal-remove-part', btn);
  });
}

// ── PERSONAS ────────────────────────────────────────────────────────────────
function initPersonas() {
  const search = document.getElementById('persona-search');
  if (search) {
    const items = [...document.querySelectorAll('[data-search]')];
    const empty = document.querySelector('[data-testid=personas-no-results]');
    const count = document.getElementById('personas-count');
    const filter = () => {
      const q = search.value.trim().toLowerCase();
      const shown = new Set();
      items.forEach(el => {
        const hit = el.dataset.search.includes(q);
        el.hidden = !hit;
        if (hit) shown.add(el.dataset.id);
      });
      empty.hidden = shown.size > 0;
      empty.querySelector('[data-query]').textContent = search.value.trim();
      document.querySelectorAll('[data-results]').forEach(el => { el.hidden = shown.size === 0; });
      count.textContent = q ? `${shown.size} ${shown.size === 1 ? 'resultado' : 'resultados'}` : count.dataset.all;
    };
    search.addEventListener('input', filter);
    document.querySelector('[data-clear-search]')?.addEventListener('click', () => { search.value = ''; filter(); search.focus(); });
  }

  document.addEventListener('click', e => {
    const edit = e.target.closest('[data-edit-persona]');
    if (edit) {
      const m = document.getElementById('modal-edit-persona');
      m.querySelector('[name=id]').value = edit.dataset.id;
      m.querySelector('[name=nombre]').value = edit.dataset.nombre;
      m.querySelector('[name=telefono]').value = edit.dataset.telefono || '';
      openModal('modal-edit-persona', edit);
      return;
    }
    const del = e.target.closest('[data-delete-persona]');
    if (del) {
      const m = document.getElementById('modal-delete-persona');
      const grupos = Number(del.dataset.grupos);
      m.querySelector('[name=id]').value = del.dataset.id;
      m.querySelectorAll('[data-nombre]').forEach(el => { el.textContent = del.dataset.nombre; });
      m.querySelector('[data-grupos]').textContent = grupos === 1 ? '1 pasanaku activo' : `${grupos} pasanakus activos`;
      m.querySelectorAll('[data-if-blocked]').forEach(el => { el.hidden = grupos === 0; });
      m.querySelectorAll('[data-if-free]').forEach(el => { el.hidden = grupos > 0; });
      openModal('modal-delete-persona', del);
    }
  });
}

// ── LOGIN ───────────────────────────────────────────────────────────────────
function initLogin() {
  const toggle = document.querySelector('[data-toggle-password]');
  toggle?.addEventListener('click', () => {
    const input = document.getElementById(toggle.dataset.togglePassword);
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
    toggle.querySelector('i').className = 'bi ' + (show ? 'bi-eye-slash' : 'bi-eye');
  });
}

// ── INSTALL (Chrome on Android) ─────────────────────────────────────────────
// Listeners are registered right away: Chrome can offer the install early.
if (/Android/i.test(navigator.userAgent)) {
  const card = document.getElementById('install-card'); // only in Perfil
  let offer = null;
  const setOffer = ev => { offer = ev; if (card) card.hidden = !ev; };

  window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); setOffer(e); });
  window.addEventListener('appinstalled', () => {
    setOffer(null);
    showToast('Pasanaku se instaló en tu teléfono');
  });
  document.getElementById('btn-instalar')?.addEventListener('click', async () => {
    const used = offer;
    if (!used) return;
    offer = null; // each offer can be prompted only once
    try {
      await used.prompt();
      await used.userChoice;
    } catch { /* the offer expired: hide the card like a cancel */ }
    if (!offer) setOffer(null); // keep the card if Chrome made a new offer meanwhile
  });
}

// ── INIT ────────────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.toasts .pk-toast').forEach(armToast);
  initSegmented();
  centerActiveRound();
  initPayToggles();
  initSortable();
  initEntrega();
  initParticipantes();
  initPersonas();
  initLogin();
});
