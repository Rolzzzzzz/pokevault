/* PokéVault page scripts (plain JS, no build step needed).
   Bootstrap's own JS (modals, dropdowns) comes from the Vite bundle or the CDN fallback. */
(() => {
  const $ = (sel, el = document) => el.querySelector(sel);
  const $$ = (sel, el = document) => Array.from(el.querySelectorAll(sel));
  const money = (v) => '$' + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  /* ---------- confirm before buying / deleting ----------
     <form data-confirm="What happens" data-confirm-title="Question?" data-confirm-ok="Button text"> */
  const confirmModal = $('#confirmModal');
  let confirmForm = null;
  document.addEventListener('submit', (e) => {
    const form = e.target;
    const msg = form.dataset.confirm;
    if (!msg || form.dataset.confirmed) return;
    if (!confirmModal || !window.bootstrap) {
      if (!window.confirm(msg)) e.preventDefault();
      return;
    }
    e.preventDefault();
    confirmForm = form;
    $('#confirmTitle').textContent = form.dataset.confirmTitle || 'Are you sure?';
    $('#confirmText').textContent = msg;
    $('#confirmOk').textContent = form.dataset.confirmOk || 'Continue';
    window.bootstrap.Modal.getOrCreateInstance(confirmModal).show();
  });
  $('#confirmOk')?.addEventListener('click', () => {
    if (!confirmForm) return;
    confirmForm.dataset.confirmed = '1';
    confirmForm.requestSubmit();
  });

  /* ---------- stop double submits (buying twice, adding a card twice) ---------- */
  document.addEventListener('submit', (e) => {
    if (e.defaultPrevented || e.target.method === 'get') return;
    setTimeout(() => $$('button:not([type=button])', e.target).forEach((b) => { b.disabled = true; }), 0);
  });
  window.addEventListener('pageshow', (e) => { if (e.persisted) $$('button:disabled').forEach((b) => { b.disabled = false; }); });

  /* ---------- demo account on the login page ---------- */
  $('[data-demo-email]')?.addEventListener('click', (e) => {
    const d = e.currentTarget.dataset;
    $('#email').value = d.demoEmail;
    $('#password').value = d.demoPassword;
    $('#email').form.requestSubmit();
  });

  /* ---------- card viewer: front / back / 3D tilt ---------- */
  $$('.viewer').forEach((viewer) => {
    const stage = $('.js-tilt', viewer);
    let tilt = false;
    const setSide = (side) => {
      $$('[data-side-panel]', viewer).forEach((p) => p.classList.toggle('d-none', p.dataset.sidePanel !== side));
      $$('[data-side]', viewer).forEach((b) => b.classList.toggle('active', b.dataset.side === side));
    };
    $$('[data-side]', viewer).forEach((b) => b.addEventListener('click', () => setSide(b.dataset.side)));
    const tiltBtn = $('[data-tilt]', viewer);
    if (tiltBtn) {
      tiltBtn.addEventListener('click', () => {
        tilt = !tilt;
        tiltBtn.classList.toggle('active', tilt);
        if (!tilt && stage) stage.style.transform = '';
      });
    }
    viewer.addEventListener('pointermove', (e) => {
      if (!tilt || !stage) return;
      const r = viewer.getBoundingClientRect();
      const x = (e.clientX - r.left) / r.width - 0.5;
      const y = (e.clientY - r.top) / r.height - 0.5;
      stage.style.transform = `perspective(1200px) rotateY(${x * 28}deg) rotateX(${-y * 18}deg)`;
    });
    viewer.addEventListener('pointerleave', () => { if (stage) stage.style.transform = ''; });
  });

  /* ---------- photo inputs outside the wizard (edit page) ---------- */
  $$('.drop input[type=file]').filter((i) => !i.closest('#wizard')).forEach((input) => {
    input.addEventListener('change', () => {
      const file = input.files && input.files[0];
      if (!file) return;
      const drop = input.closest('.drop');
      const reader = new FileReader();
      reader.onload = () => { $('.preview', drop).src = reader.result; drop.classList.add('filled'); };
      reader.readAsDataURL(file);
    });
  });

  /* ---------- add card wizard ---------- */
  const wiz = $('#wizard');
  if (wiz) {
    const steps = $$('.wstep', wiz);
    const total = steps.length;
    let cur = 1;
    let prices = null; // { "PSA 10": 1280, RAW: 210 } for the picked catalog card
    const stepNames = steps.map((s) => $('h2', s)?.textContent || '');

    const visibleFields = (step) => $$('input, select, textarea', step).filter((f) => !f.disabled && f.type !== 'hidden' && f.offsetParent !== null);
    const validateStep = (n) => {
      for (const f of visibleFields(steps[n - 1])) {
        if (!f.checkValidity()) { f.reportValidity(); return false; }
      }
      return true;
    };

    const refresh = () => {
      const val = (id) => ($('#' + id)?.value || '').trim();
      const graded = val('grader') !== 'RAW';
      const done = {
        identify: val('card_name') !== '',
        details: val('set_name') !== '' && (graded ? val('grade') !== '' : true),
        photos: $('#drop-front')?.classList.contains('filled') && $('#drop-back')?.classList.contains('filled'),
        purchase: val('purchase_price') !== '',
      };
      Object.entries(done).forEach(([k, ok]) => $('[data-check="' + k + '"]')?.classList.toggle('ok', !!ok));
      $('#sumName').textContent = val('card_name') || 'Your card';
      const gradeTxt = graded ? `${val('grader')} ${val('grade')}`.trim() : `Raw ${val('condition') || 'NM'}`;
      $('#sumMeta').textContent = [gradeTxt, val('set_name'), val('number') ? '#' + val('number') : ''].filter(Boolean).join(', ');

      // Estimated value for the picked card and grade
      const key = graded ? `${val('grader')} ${val('grade')}` : 'RAW';
      const price = prices ? prices[key] : null;
      $('#sumValue').textContent = price ? money(price) : '–';
      $('#sumValueNote').innerHTML = price ? 'From recent<br>sales'
        : !prices ? 'Pick a card<br>and grade'
        : graded && !val('grade') ? 'Pick a grade' : 'No sales for<br>this grade yet';
    };

    const show = (n) => {
      cur = Math.max(1, Math.min(total, n));
      steps.forEach((s) => {
        const k = Number(s.dataset.step);
        s.classList.toggle('is-hidden', k !== cur);
        s.classList.toggle('cur', k === cur);
      });
      $$('[data-step-dot]').forEach((d) => {
        const k = Number(d.dataset.stepDot);
        d.classList.toggle('cur', k === cur);
        d.classList.toggle('done', k < cur);
      });
      $$('.stepper-m .bars i').forEach((b, i) => {
        b.className = i + 1 < cur ? 'done' : i + 1 === cur ? 'cur' : '';
      });
      const lbl = $('#stepLabel');
      if (lbl) lbl.textContent = `Step ${cur} of ${total}`;
      const nm = $('#stepName');
      if (nm) nm.textContent = stepNames[cur - 1];
      refresh();
    };

    $$('[data-next]', wiz).forEach((b) => b.addEventListener('click', () => { if (validateStep(cur)) { show(cur + 1); wiz.scrollIntoView({ behavior: 'smooth' }); } }));
    $$('[data-prev]', wiz).forEach((b) => b.addEventListener('click', () => { show(cur - 1); wiz.scrollIntoView({ behavior: 'smooth' }); }));
    // Step dots: going back is free, going forward checks the steps in between
    $$('[data-step-dot]').forEach((d) => d.addEventListener('click', () => {
      const target = Number(d.dataset.stepDot);
      while (cur < target) {
        if (!validateStep(cur)) return;
        show(cur + 1);
      }
      show(target);
    }));
    $('#typeMyself')?.addEventListener('click', () => setTimeout(() => $('#card_name').focus(), 0));

    // Graded vs raw fields
    const grader = $('#grader');
    const syncGrader = () => {
      const graded = grader.value !== 'RAW';
      $$('.only-graded', wiz).forEach((el) => {
        el.classList.toggle('d-none', !graded);
        $$('input, select', el).forEach((f) => { f.disabled = !graded; });
      });
      $$('.only-raw', wiz).forEach((el) => {
        el.classList.toggle('d-none', graded);
        $$('input, select', el).forEach((f) => { f.disabled = graded; });
      });
      const g = $('#grade');
      if (g) g.required = graded;
      refresh();
    };
    grader.addEventListener('change', syncGrader);
    syncGrader();

    // Certification lookup
    const lookupBtn = $('#lookupBtn');
    const resultBox = $('#lookupResult');
    const errorBox = $('#lookupError');
    const setVal = (id, v) => { const el = $('#' + id); if (el && v !== null && v !== undefined) el.value = v; };
    const fillCard = (c) => {
      prices = c.prices || {};
      setVal('card_id', c.id);
      setVal('card_name', c.name);
      setVal('set_name', c.set);
      setVal('number', c.number || '');
      setVal('year', c.year || '');
      setVal('language', c.language || 'English');
      setVal('rarity', c.rarity || '');
      setVal('type', c.type || '');
      $('#resultImg').src = c.image;
      if (!$('#drop-front').classList.contains('filled')) $('#sumImg').src = c.image;
      errorBox.classList.add('d-none');
      resultBox.classList.remove('d-none');
    };
    const pick = (c) => {
      fillCard(c);
      $('#resultTitle').textContent = `${c.name}, ${c.meta}`;
      $('#resultNote').textContent = 'Picked from the catalog. Continue to check the details.';
      refresh();
    };
    const fill = (data) => {
      const c = data.card;
      fillCard(c);
      setVal('grader', data.grader);
      syncGrader();
      setVal('grade', data.grade);
      $('#resultTitle').textContent = `${c.name}, ${data.grader} ${data.grade} ${data.grade_label || ''}`.trim();
      $('#resultNote').textContent = data.already_owned
        ? 'This slab is already in your vault.'
        : `Found in the ${data.grader} registry (population ${data.population}). We filled in the details.`;
      refresh();
    };

    // Catalog search: type a name, set or number and pick the card from the pictures
    const searchInput = $('#catalogSearch');
    const results = $('#catalogResults');
    let searchTimer = null;
    let searchRun = 0;
    const renderResults = (cards, q) => {
      results.replaceChildren();
      if (!cards.length) {
        const p = document.createElement('p');
        p.className = 'text-mist fs-14 mb-0';
        p.textContent = `No card matches "${q}". Choose "Not listed, type it myself" to add it by hand.`;
        results.append(p);
        return;
      }
      cards.forEach((c) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'cat-hit';
        const img = Object.assign(document.createElement('img'), { src: c.image, alt: '' });
        const name = Object.assign(document.createElement('b'), { textContent: c.name });
        const meta = Object.assign(document.createElement('small'), { textContent: c.meta });
        b.append(img, name, meta);
        b.addEventListener('click', () => {
          pick(c);
          results.replaceChildren();
          searchInput.value = '';
        });
        results.append(b);
      });
    };
    searchInput?.addEventListener('input', () => {
      clearTimeout(searchTimer);
      const q = searchInput.value.trim();
      const run = ++searchRun;
      if (q.length < 2) { results.replaceChildren(); return; }
      searchTimer = setTimeout(async () => {
        try {
          const res = await fetch(`${wiz.dataset.search}?q=${encodeURIComponent(q)}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
          const data = await res.json();
          if (run === searchRun) renderResults(data.cards || [], q);
        } catch (err) {
          if (run === searchRun) results.textContent = 'The search did not load. Check your connection and try again.';
        }
      }, 220);
    });
    searchInput?.addEventListener('keydown', (e) => {
      if (e.key !== 'Enter') return;
      e.preventDefault(); // Enter picks the first result instead of sending the form
      $('.cat-hit', results)?.click();
    });
    $('#cert_number')?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); lookupBtn.click(); } });
    if (lookupBtn) {
      lookupBtn.addEventListener('click', async () => {
        const cert = ($('#cert_number').value || '').trim();
        resultBox.classList.add('d-none');
        errorBox.classList.add('d-none');
        if (grader.value === 'RAW' || !cert) {
          errorBox.textContent = 'Pick PSA, BGS or CGC and type the cert number first.';
          errorBox.classList.remove('d-none');
          return;
        }
        lookupBtn.disabled = true;
        try {
          const url = `${wiz.dataset.lookup}?grader=${encodeURIComponent(grader.value)}&cert=${encodeURIComponent(cert)}`;
          const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
          const data = await res.json();
          if (!res.ok || !data.found) throw new Error(data.message || 'Cert not found.');
          fill(data);
        } catch (err) {
          errorBox.textContent = err.message;
          errorBox.classList.remove('d-none');
        } finally {
          lookupBtn.disabled = false;
        }
      });
    }

    // Typing a different name, set or number means it is no longer the picked catalog card
    ['card_name', 'set_name', 'number'].forEach((id) => $('#' + id)?.addEventListener('input', () => {
      setVal('card_id', '');
      prices = null;
      refresh();
    }));

    // Photo previews
    $$('.drop input[type=file]', wiz).forEach((input) => {
      input.addEventListener('change', () => {
        const drop = input.closest('.drop');
        const file = input.files && input.files[0];
        if (!file) { drop.classList.remove('filled'); refresh(); return; }
        const reader = new FileReader();
        reader.onload = () => {
          $('.preview', drop).src = reader.result;
          drop.classList.add('filled');
          if (drop.id === 'drop-front' && $('#sumImg')) $('#sumImg').src = reader.result;
          refresh();
        };
        reader.readAsDataURL(file);
      });
    });

    $$('input, select', wiz).forEach((f) => f.addEventListener('input', refresh));

    // Validate everything on submit (the form uses novalidate so hidden steps don't block silently)
    wiz.addEventListener('submit', (e) => {
      for (let n = 1; n <= total; n++) {
        const bad = visibleFieldsAll(steps[n - 1]).find((f) => !f.checkValidity());
        if (bad) {
          e.preventDefault();
          show(n);
          setTimeout(() => bad.reportValidity(), 50);
          return;
        }
      }
    });
    const visibleFieldsAll = (step) => $$('input, select, textarea', step).filter((f) => !f.disabled && f.type !== 'hidden');

    // Open the first step that has a server-side error, otherwise step 1
    const firstError = $('.is-invalid', wiz);
    show(firstError ? Number(firstError.closest('.wstep').dataset.step) : 1);

    // Opened from "Add to my vault" in the price guide
    if (wiz.dataset.picked && !firstError) pick(JSON.parse(wiz.dataset.picked));
  }

  /* ---------- make an offer modal ---------- */
  const offerModal = $('#offerModal');
  if (offerModal) {
    const form = $('form', offerModal);
    const amount = $('#offer_amount');
    const trade = $('#trade_item_id');
    let price = 0;

    const calc = () => {
      const cash = Math.max(0, Number(amount.value) || 0);
      const fee = cash * 0.015;
      $('[data-o="cash"]', offerModal).textContent = money(cash);
      $('[data-o="fee"]', offerModal).textContent = money(fee);
      $('[data-o="total"]', offerModal).textContent = money(cash + fee);
      const opt = trade.options[trade.selectedIndex];
      $('[data-o="trade"]', offerModal).textContent = trade.value ? opt.textContent.trim() : 'None';
      const under = price > 0 ? ((price - cash) / price) * 100 : 0;
      $('[data-o="under"]', offerModal).textContent = cash === 0 ? 'No cash' : Math.abs(under) < 0.05 ? 'Asking price' : under > 0 ? `${under.toFixed(1)}% under listing` : `${Math.abs(under).toFixed(1)}% over listing`;
    };

    const load = (d, keepValues) => {
      price = Number(d.price) || 0;
      form.action = d.action;
      $('#offer_listing_id').value = d.id;
      $('[data-o="img"]', offerModal).src = d.image;
      $('[data-o="name"]', offerModal).textContent = d.name;
      $('[data-o="meta"]', offerModal).textContent = d.meta;
      $('[data-o="seller"]', offerModal).textContent = d.seller;
      $('[data-o="sellerFirst"]', offerModal).textContent = d.seller.split(' ')[0];
      $('[data-o="avatar"]', offerModal).src = d.avatar;
      $('[data-o="price"]', offerModal).textContent = money(price);
      $('[data-o="avg"]', offerModal).textContent = d.avg ? `Guide price ${money(d.avg)}` : '';
      $$('[data-pct]', offerModal).forEach((chip) => {
        const exact = price * (1 - Number(chip.dataset.pct) / 100);
        const v = price < 100 ? Math.round(exact * 100) / 100 : Math.round(exact);
        chip.dataset.value = v;
        chip.textContent = `${chip.dataset.pct}% under, ${money(v).replace('.00', '')}`;
      });
      if (!keepValues) amount.value = price.toFixed(2);
      calc();
    };
    offerModal.addEventListener('show.bs.modal', (e) => {
      if (e.relatedTarget) load(e.relatedTarget.dataset, false);
    });
    $$('[data-pct]', offerModal).forEach((chip) => chip.addEventListener('click', () => {
      amount.value = Number(chip.dataset.value).toFixed(2);
      calc();
    }));
    amount.addEventListener('input', calc);
    trade.addEventListener('change', calc);

    // Open the modal again after a validation error, with the values the user typed
    const again = offerModal.dataset.reopen && $(`[data-bs-target="#offerModal"][data-id="${offerModal.dataset.reopen}"]`);
    if (again && window.bootstrap) {
      load(again.dataset, true);
      window.bootstrap.Modal.getOrCreateInstance(offerModal).show();
    }
  }
})();
