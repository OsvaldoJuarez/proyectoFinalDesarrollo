/**
 * Wispy's Jerseys — JavaScript del cliente
 * 1. Menú móvil            5. Carrito con fetch (AJAX)
 * 2. Restricciones de rol  6. Detalle de producto (tallas y cantidad)
 * 3. Validación de forms   7. Catálogo (filtros dependientes)
 * 4. Contraseñas           8. Utilidades (toast, confirmaciones, pago)
 *
 * Nota: estas restricciones mejoran la experiencia, pero la seguridad real
 * está en PHP (require_login / require_admin y validación en el servidor).
 */
(function () {
  'use strict';

  const body = document.body;
  const BASE = body.dataset.base || '/';
  const LOGGED = body.dataset.logged === '1';
  const ROL = body.dataset.rol;          // visitante | cliente | admin
  const CSRF = body.dataset.csrf;
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /* ---------- 8. Utilidades ---------- */
  let toastTimer;
  function toast(msg, tipo = 'ok') {
    const t = $('#toast');
    if (!t) return;
    t.textContent = msg;
    t.className = 'toast show' + (tipo === 'error' ? ' error' : '');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 3000);
  }

  function irALogin() {
    const next = encodeURIComponent(location.pathname + location.search);
    location.href = BASE + 'login.php?next=' + next;
  }

  async function postCarrito(datos) {
    const fd = datos instanceof FormData ? datos : new FormData();
    if (!(datos instanceof FormData)) Object.entries(datos).forEach(([k, v]) => fd.append(k, v));
    if (!fd.has('csrf')) fd.append('csrf', CSRF);
    const resp = await fetch(BASE + 'api/carrito.php', {
      method: 'POST', body: fd, headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin',
    });
    if (resp.status === 401) { irALogin(); throw new Error('login'); }
    return resp.json();
  }

  function actualizarContador(n) {
    const c = $('#cart-count');
    if (!c) return;
    c.textContent = n;
    c.classList.remove('bump'); void c.offsetWidth; c.classList.add('bump');
  }

  // Cerrar alertas flash (y ocultarlas solas a los 6 s)
  $$('.alert-close').forEach(b => b.addEventListener('click', () => b.parentElement.remove()));
  setTimeout(() => $$('.flash-zone .alert-success, .flash-zone .alert-info').forEach(a => a.remove()), 6000);

  // Confirmación antes de acciones destructivas
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (!confirm(f.dataset.confirm)) { e.preventDefault(); e.stopImmediatePropagation(); }
  }));
  $$('[data-confirm-select]').forEach(btn => btn.addEventListener('click', e => {
    const sel = document.getElementById(btn.dataset.confirmSelect);
    if (!confirm('¿Cambiar el estatus a "' + sel.options[sel.selectedIndex].text + '"?')) e.preventDefault();
  }));
  $$('select[data-autosubmit]').forEach(s => s.addEventListener('change', () => {
    if (confirm('¿Cambiar el rol de este usuario?')) s.form.submit(); else s.form.reset();
  }));

  /* ---------- 1. Menú móvil ---------- */
  const toggle = $('.menu-toggle');
  const nav = $('#menu-principal');
  if (toggle && nav) {
    toggle.addEventListener('click', () => {
      const abierto = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', abierto);
      toggle.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
    });
  }

  /* ---------- 2. Restricciones por sesión y rol ---------- */
  // Elementos marcados con data-requires-login no se pueden usar sin sesión
  $$('a[data-requires-login]').forEach(a => a.addEventListener('click', e => {
    if (!LOGGED) { e.preventDefault(); irALogin(); }
  }));
  // Si alguien sin rol admin llega a una vista de administración (p. ej. caché), lo sacamos
  if (body.classList.contains('is-admin') && ROL !== 'admin') location.href = BASE + 'index.php';

  /* ---------- 3. Validación de formularios ---------- */
  const reglas = {
    email: v => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Escribe un correo válido.',
    strong: v => (v.length >= 8 && /[A-Z]/.test(v) && /\d/.test(v)) || 'Mínimo 8 caracteres, con una mayúscula y un número.',
  };

  function validarCampo(input) {
    if (input.disabled || input.type === 'hidden' || input.type === 'file' && !input.required) return true;
    const v = input.type === 'checkbox' ? input.checked : input.value.trim();
    let error = '';
    if (input.required && !v) {
      error = input.type === 'checkbox' ? 'Debes marcar esta casilla.' : 'Este campo es obligatorio.';
    } else if (v && input.type !== 'checkbox') {
      if (input.type === 'email') { const r = reglas.email(v); if (r !== true) error = r; }
      if (!error && input.hasAttribute('data-strong')) { const r = reglas.strong(v); if (r !== true) error = r; }
      if (!error && input.minLength > 0 && v.length < input.minLength) error = `Mínimo ${input.minLength} caracteres.`;
      if (!error && input.pattern && !new RegExp('^(?:' + input.pattern + ')$').test(v)) error = input.dataset.msg || 'Formato no válido.';
      if (!error && input.dataset.match) {
        const otro = document.getElementById(input.dataset.match);
        if (otro && otro.value !== input.value) error = 'Las contraseñas no coinciden.';
      }
      if (!error && input.type === 'number') {
        const n = Number(v);
        if (input.min !== '' && n < Number(input.min)) error = `El valor mínimo es ${input.min}.`;
        if (input.max !== '' && n > Number(input.max)) error = `El valor máximo es ${input.max}.`;
      }
    }
    mostrarError(input, error);
    return !error;
  }

  function mostrarError(input, error) {
    const cont = input.closest('.field') || input.closest('.check') || input.parentElement;
    let p = cont.querySelector('.field-error.js');
    // quita el error que vino del servidor cuando el usuario corrige
    cont.querySelectorAll('.field-error:not(.js)').forEach(n => n.remove());
    if (error) {
      if (!p) { p = document.createElement('p'); p.className = 'field-error js'; cont.appendChild(p); }
      p.textContent = error;
      input.classList.add('is-invalid');
      input.setAttribute('aria-invalid', 'true');
    } else {
      if (p) p.remove();
      input.classList.remove('is-invalid');
      input.removeAttribute('aria-invalid');
    }
  }

  $$('form[data-validate]').forEach(form => {
    const campos = () => $$('input, select, textarea', form).filter(i => i.name && i.type !== 'radio');
    campos().forEach(i => i.addEventListener('blur', () => validarCampo(i)));
    form.addEventListener('submit', e => {
      let ok = true;
      campos().forEach(i => { if (!validarCampo(i)) ok = false; });
      // grupos de radio obligatorios
      const radios = new Set($$('input[type=radio][required]', form).map(r => r.name));
      radios.forEach(n => { if (!form.querySelector(`input[name="${n}"]:checked`)) ok = false; });
      if (!ok) {
        e.preventDefault();
        const primero = $('.is-invalid', form);
        if (primero) primero.focus();
        toast('Revisa los campos marcados en rojo.', 'error');
      } else {
        const btn = form.querySelector('button[type=submit]');
        if (btn) { btn.disabled = true; btn.dataset.txt = btn.textContent; btn.textContent = 'Procesando…'; }
      }
    });
  });

  /* ---------- 4. Contraseñas: mostrar/ocultar y medidor ---------- */
  $$('.toggle-pass').forEach(b => b.addEventListener('click', () => {
    const inp = b.previousElementSibling;
    const ver = inp.type === 'password';
    inp.type = ver ? 'text' : 'password';
    b.textContent = ver ? 'Ocultar' : 'Ver';
    b.setAttribute('aria-label', ver ? 'Ocultar contraseña' : 'Mostrar contraseña');
  }));
  const barra = $('#strength-bar');
  const passFuerte = $('input[data-strong]');
  if (barra && passFuerte) {
    passFuerte.addEventListener('input', () => {
      const v = passFuerte.value;
      const pts = [v.length >= 8, /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v), v.length >= 12].filter(Boolean).length;
      barra.style.width = (pts * 20) + '%';
      barra.style.background = pts <= 2 ? 'var(--error)' : pts === 3 ? 'var(--aviso)' : 'var(--exito)';
    });
  }

  /* ---------- 5. Carrito con AJAX ---------- */
  const formAgregar = $('#form-agregar');
  if (formAgregar) {
    formAgregar.addEventListener('submit', async e => {
      e.preventDefault();
      if (!LOGGED) { irALogin(); return; }
      if (!formAgregar.querySelector('input[name=inventario_id]:checked')) { toast('Elige una talla.', 'error'); return; }
      const btn = formAgregar.querySelector('button[type=submit]');
      btn.disabled = true;
      try {
        const r = await postCarrito(new FormData(formAgregar));
        toast(r.mensaje, r.ok ? 'ok' : 'error');
        if (r.ok) actualizarContador(r.count);
      } catch (err) { if (err.message !== 'login') toast('No se pudo conectar. Intenta de nuevo.', 'error'); }
      btn.disabled = false;
    });
  }

  function pintarTotales(r) {
    if (r.subtotal) { $('#sum-subtotal').textContent = r.subtotal; $('#sum-envio').textContent = r.envio; $('#sum-total').textContent = r.total + ' MXN'; }
    Object.entries(r.lineas || {}).forEach(([id, imp]) => { const l = $(`[data-line="${id}"]`); if (l) l.textContent = imp; });
    actualizarContador(r.count);
    if (r.vacio) { const c = $('#carrito'); if (c) c.remove(); $('#carrito-vacio').classList.remove('hidden'); }
  }

  $$('.cart-qty-form').forEach(f => {
    const inp = f.querySelector('input[name=cantidad]');
    let t;
    inp.addEventListener('input', () => {
      clearTimeout(t);
      t = setTimeout(async () => {
        if (!validarCampo(inp)) return;
        const r = await postCarrito(new FormData(f));
        if (!r.ok) { toast(r.mensaje, 'error'); if (r.max) inp.value = r.max; return; }
        pintarTotales(r);
      }, 400);
    });
    f.addEventListener('submit', e => e.preventDefault());
  });

  $$('.cart-remove-form').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const r = await postCarrito(new FormData(f));
    if (r.ok) {
      f.closest('.cart-item').remove();
      pintarTotales(r);
      toast(r.mensaje);
    }
  }));

  /* ---------- 6. Detalle de producto ---------- */
  const cantidad = $('#cantidad');
  if (cantidad) {
    const hint = $('#stock-hint');
    $$('input[name=inventario_id]').forEach(r => r.addEventListener('change', () => {
      const s = Number(r.dataset.stock);
      cantidad.max = Math.min(s, 10);
      if (Number(cantidad.value) > cantidad.max) cantidad.value = cantidad.max;
      hint.textContent = s <= 3 ? `¡Últimas ${s} piezas en esta talla!` : `${s} piezas disponibles.`;
    }));
    $$('.qty-btn').forEach(b => b.addEventListener('click', () => {
      const n = Number(cantidad.value) + Number(b.dataset.step);
      if (n >= Number(cantidad.min) && n <= Number(cantidad.max)) cantidad.value = n;
    }));
  }

  /* ---------- 7. Catálogo: el select de equipo depende de la liga ---------- */
  const liga = $('#liga');
  const equipo = $('#equipo');
  if (liga && equipo) {
    const filtrarEquipos = () => {
      $$('option[data-liga]', equipo).forEach(o => {
        o.hidden = liga.value !== '' && o.dataset.liga !== liga.value;
      });
      const sel = equipo.selectedOptions[0];
      if (sel && sel.hidden) equipo.value = '';
    };
    liga.addEventListener('change', filtrarEquipos);
    filtrarEquipos();
  }
  // En escritorio el panel de filtros siempre está abierto
  const filtros = $('details.filters');
  if (filtros && window.matchMedia('(min-width: 1024px)').matches) filtros.open = true;

  /* ---------- 8b. Pago simulado ---------- */
  const datosTarjeta = $('#datos-tarjeta');
  if (datosTarjeta) {
    const info = $('#info-otro');
    const actualizarMetodo = () => {
      const m = $('input[name=metodo]:checked');
      const esTarjeta = m && m.value === 'tarjeta';
      datosTarjeta.classList.toggle('hidden', !esTarjeta);
      info.classList.toggle('hidden', esTarjeta);
      $$('input', datosTarjeta).forEach(i => { i.disabled = !esTarjeta; });
    };
    $$('input[name=metodo]').forEach(r => r.addEventListener('change', actualizarMetodo));
    actualizarMetodo();
    // formato 0000 0000 0000 0000
    const num = $('#tarjeta');
    num.addEventListener('input', () => {
      num.value = num.value.replace(/\D/g, '').slice(0, 16).replace(/(\d{4})(?=\d)/g, '$1 ');
    });
    const vence = $('#vence');
    vence.addEventListener('input', () => {
      let v = vence.value.replace(/\D/g, '').slice(0, 4);
      if (v.length > 2) v = v.slice(0, 2) + '/' + v.slice(2);
      vence.value = v;
    });
  }

  /* ---------- Vista previa de imagen en el panel ---------- */
  const fileImg = $('#imagen');
  const prev = $('#img-preview');
  if (fileImg && prev) {
    fileImg.addEventListener('change', () => {
      const f = fileImg.files[0];
      if (!f) return;
      if (f.size > 2 * 1024 * 1024) { toast('La imagen pesa más de 2 MB.', 'error'); fileImg.value = ''; return; }
      prev.src = URL.createObjectURL(f);
      prev.classList.remove('hidden');
    });
  }
})();
