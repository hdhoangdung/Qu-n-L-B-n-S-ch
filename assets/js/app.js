document.documentElement.classList.add('js-ready');

window.addEventListener('pageshow', () => document.body?.classList.remove('page-leaving'));

document.addEventListener('DOMContentLoaded', () => {
  const decorateTextInput = (input) => {
    if (input.type === 'hidden' || input.type === 'checkbox' || input.type === 'radio' || input.type === 'file' || input.type === 'date' || input.type === 'time' || input.type === 'button' || input.type === 'submit' || input.type === 'reset' || input.hasAttribute('data-date-picker') || (input.type === 'number' && input.closest('[data-quantity-stepper]'))) return;
    input.classList.add('bookshop-input-motion');
    if (input.dataset.motionReady) return;
    input.dataset.motionReady = '1';
    let label = input.labels?.[0] || input.closest('.form-group')?.querySelector(':scope > label') || null;
    let labelText = label?.textContent.trim() || input.getAttribute('aria-label') || input.placeholder || '';
    if (!labelText) {
      const cell = input.closest('td,th');
      labelText = cell?.closest('table')?.querySelectorAll('thead th')[cell.cellIndex]?.textContent.trim() || input.name.replace(/\[\]/g, '').replace(/([a-z])([A-Z])/g, '$1 $2') || 'Nhập thông tin';
    }
    const field = document.createElement('div'); field.className = 'bookshop-input-field';
    if (input.style.width) field.style.width = input.style.width;
    if (input.style.maxWidth) field.style.maxWidth = input.style.maxWidth;
    const parent = input.parentNode;
    parent.insertBefore(field, label?.parentNode === parent ? label : input);
    if (label && label !== input) label.remove();
    else label = document.createElement('label');
    if (!label.textContent.trim()) label.textContent = labelText;
    if (!input.id) input.id = `bookshop-input-${Math.random().toString(36).slice(2, 9)}`;
    label.htmlFor = input.id; label.classList.add('bookshop-input-label');
    field.append(input, label);
    const underline = document.createElement('span'); underline.className = 'bookshop-input-underline'; underline.setAttribute('aria-hidden', 'true'); field.append(underline);
    const syncValue = () => input.classList.toggle('has-value', input.value !== '');
    input.addEventListener('input', syncValue);
    input.addEventListener('change', syncValue);
    syncValue();
  };
  document.querySelectorAll('input').forEach(decorateTextInput);

  const starLabels = ['', '1 sao — Không hài lòng', '2 sao — Chưa tốt', '3 sao — Bình thường', '4 sao — Hài lòng', '5 sao — Tuyệt vời'];
  document.querySelectorAll('[data-star-rating]').forEach((group) => {
    const input = group.querySelector('input[name="SoSao"]');
    const stars = [...group.querySelectorAll('[data-star]')];
    const label = group.querySelector('[data-rating-label]');
    if (!input || !stars.length) return;
    const paint = (value) => {
      stars.forEach((star) => {
        const active = Number(star.dataset.star) <= value;
        star.classList.toggle('is-active', active);
        star.setAttribute('aria-checked', String(Number(star.dataset.star) === value));
      });
      if (label) label.textContent = starLabels[value] || `${value} sao`;
    };
    let selected = Number(input.value) || 0;
    paint(selected);
    stars.forEach((star) => {
      const value = Number(star.dataset.star);
      star.addEventListener('mouseenter', () => paint(value));
      star.addEventListener('focus', () => paint(value));
      star.addEventListener('click', () => { selected = value; input.value = String(value); paint(selected); });
      star.addEventListener('keydown', (event) => {
        if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const next = event.key === 'Home' ? 1 : event.key === 'End' ? 5 : Math.max(1, Math.min(5, value + (event.key === 'ArrowRight' ? 1 : -1)));
        stars[next - 1]?.focus(); selected = next; input.value = String(next); paint(selected);
      });
    });
    group.addEventListener('mouseleave', () => paint(selected));
    group.addEventListener('focusout', (event) => { if (!group.contains(event.relatedTarget)) paint(selected); });
  });

  document.querySelectorAll('[data-quantity-stepper]').forEach((stepper) => {
    const input = stepper.querySelector('input[type="number"]');
    const buttons = [...stepper.querySelectorAll('[data-quantity-change]')];
    if (!input) return;
    const sync = () => {
      const value = Number(input.value) || Number(input.min) || 1;
      buttons.forEach((button) => {
        const step = Number(button.dataset.quantityChange);
        button.disabled = step < 0 ? value <= Number(input.min || 1) : value >= Number(input.max || Infinity);
      });
    };
    buttons.forEach((button) => button.addEventListener('click', () => {
      const min = Number(input.min || 1);
      const max = Number(input.max || Infinity);
      input.value = String(Math.max(min, Math.min(max, (Number(input.value) || min) + Number(button.dataset.quantityChange))));
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
      sync();
    }));
    input.addEventListener('input', sync);
    input.addEventListener('change', () => {
      const min = Number(input.min || 1);
      const max = Number(input.max || Infinity);
      input.value = String(Math.max(min, Math.min(max, Number(input.value) || min)));
      sync();
    });
    sync();
  });

  const customerHeader = document.querySelector('.customer-home .site-header');
  if (customerHeader) {
    const updateHeader = () => customerHeader.classList.toggle('is-scrolled', window.scrollY > 36);
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
  }

  document.querySelector('[data-add-author-input]')?.addEventListener('click', () => {
    const list = document.querySelector('[data-author-entries]');
    const input = document.createElement('input');
    input.name = 'TacGiaTen[]'; input.dataset.suggest = 'author-options'; input.autocomplete = 'off'; input.placeholder = 'Nhập tên tác giả';
    list?.append(input); decorateTextInput(input); bindSuggestions(input); input.focus();
  });

  const optionFor = (input) => [...document.getElementById(input.dataset.suggest)?.options || []]
    .find((option) => option.value.trim().toLocaleLowerCase('vi') === input.value.trim().toLocaleLowerCase('vi'));

  document.querySelectorAll('[data-suggestion-source]').forEach((source) => { source.hidden = true; });
  const bindSuggestions = (input) => {
    if (input.dataset.suggestionReady) return;
    decorateTextInput(input);
    const source = document.getElementById(input.dataset.suggest);
    if (!source) return;
    input.dataset.suggestionReady = '1';
    const wrap = document.createElement('div'); wrap.className = 'suggest-field';
    const inputField = input.closest('.bookshop-input-field') || input;
    inputField.parentNode.insertBefore(wrap, inputField); wrap.append(inputField);
    const popup = document.createElement('div'); popup.className = 'suggest-menu'; popup.setAttribute('role', 'listbox'); popup.hidden = true;
    wrap.append(popup);
    input.setAttribute('aria-autocomplete', 'list'); input.setAttribute('aria-expanded', 'false');
    const close = () => { popup.hidden = true; input.setAttribute('aria-expanded', 'false'); };
    const show = () => {
      const query = input.value.trim().toLocaleLowerCase('vi');
      const options = [...source.options].filter((option) => !query || option.value.toLocaleLowerCase('vi').includes(query)).slice(0, 8);
      popup.replaceChildren();
      options.forEach((option) => {
        const choice = document.createElement('button'); choice.type = 'button'; choice.className = 'suggest-option'; choice.setAttribute('role', 'option');
        const main = document.createElement('span'); main.textContent = option.value; choice.append(main);
        if (option.textContent.trim()) { const detail = document.createElement('small'); detail.textContent = option.textContent.trim(); choice.append(detail); }
        choice.addEventListener('mousedown', (event) => event.preventDefault());
        choice.addEventListener('click', () => { input.value = option.value; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); close(); input.focus(); });
        popup.append(choice);
      });
      if (!options.length) { const empty = document.createElement('div'); empty.className = 'suggest-empty'; empty.textContent = 'Chưa có gợi ý phù hợp'; popup.append(empty); }
      const rect = input.getBoundingClientRect();
      const openUp = window.innerHeight - rect.bottom < 220 && rect.top > 220;
      popup.classList.toggle('open-up', openUp);
      popup.style.position = 'fixed'; popup.style.left = `${rect.left}px`; popup.style.width = `${rect.width}px`;
      popup.style.top = openUp ? 'auto' : `${rect.bottom + 5}px`; popup.style.bottom = openUp ? `${window.innerHeight - rect.top + 5}px` : 'auto';
      popup.hidden = false; input.setAttribute('aria-expanded', 'true');
    };
    input.addEventListener('focus', show); input.addEventListener('input', show);
    input.addEventListener('keydown', (event) => {
      if (popup.hidden) return;
      const choices = [...popup.querySelectorAll('.suggest-option')];
      if (event.key === 'Escape') { close(); return; }
      if (event.key === 'ArrowDown' && choices.length) { event.preventDefault(); choices[0].focus(); }
    });
    popup.addEventListener('keydown', (event) => {
      const choices = [...popup.querySelectorAll('.suggest-option')]; const index = choices.indexOf(document.activeElement);
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); choices[(index + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length]?.focus(); }
      if (event.key === 'Escape') { close(); input.focus(); }
      if (event.key === 'Tab') close();
    });
    input.addEventListener('blur', () => window.setTimeout(close, 120));
  };
  document.querySelectorAll('[data-suggest]').forEach(bindSuggestions);

  const closeCustomMenus = (except) => document.querySelectorAll('.select-control.is-open, .date-picker.is-open').forEach((menu) => { if (menu !== except && !menu.contains(except)) menu.classList.remove('is-open'); });
  document.querySelectorAll('select').forEach((select, index) => {
    const wrap = document.createElement('div'); wrap.className = 'select-control';
    if (select.style.width) wrap.style.width = select.style.width;
    if (select.style.maxWidth) wrap.style.maxWidth = select.style.maxWidth;
    select.parentNode.insertBefore(wrap, select); wrap.append(select);
    const wasRequired = select.required; select.required = false; select.classList.add('select-native'); select.tabIndex = -1; select.setAttribute('aria-hidden', 'true');
    const button = document.createElement('button'); button.type = 'button'; button.className = 'select-trigger'; button.id = `custom-select-${index}`; button.setAttribute('role', 'combobox'); button.setAttribute('aria-haspopup', 'listbox'); button.setAttribute('aria-expanded', 'false');
    const label = select.labels?.[0]; if (label) { button.setAttribute('aria-label', label.textContent.trim()); label.htmlFor = button.id; }
    if (wasRequired) button.dataset.requiredSelect = '1';
    const popup = document.createElement('div'); popup.className = 'select-menu'; popup.setAttribute('role', 'listbox');
    const sync = () => { button.textContent = select.selectedOptions[0]?.textContent.trim() || 'Chọn mục'; [...popup.children].forEach((item) => item.setAttribute('aria-selected', String(item.dataset.value === select.value))); };
    [...select.options].forEach((option, optionIndex) => {
      const choice = document.createElement('button'); choice.type = 'button'; choice.className = 'select-option'; choice.textContent = option.textContent.trim(); choice.dataset.value = option.value; choice.setAttribute('role', 'option'); choice.disabled = option.disabled;
      choice.addEventListener('click', () => { select.value = option.value; button.removeAttribute('aria-invalid'); select.dispatchEvent(new Event('change', { bubbles: true })); sync(); wrap.classList.remove('is-open'); button.setAttribute('aria-expanded', 'false'); button.focus(); });
      choice.addEventListener('keydown', (event) => { if (event.key === 'ArrowDown' || event.key === 'ArrowUp') { event.preventDefault(); popup.querySelectorAll('.select-option')[Math.max(0, Math.min(select.options.length - 1, optionIndex + (event.key === 'ArrowDown' ? 1 : -1)))]?.focus(); } if (event.key === 'Escape') { wrap.classList.remove('is-open'); button.focus(); } if (event.key === 'Tab') { wrap.classList.remove('is-open'); button.setAttribute('aria-expanded','false'); } });
      popup.append(choice);
    });
    wrap.append(button, popup); sync(); select.addEventListener('change', sync);
    button.addEventListener('click', () => { closeCustomMenus(wrap); const open = wrap.classList.toggle('is-open'); button.setAttribute('aria-expanded', String(open)); const rect=button.getBoundingClientRect(); popup.classList.toggle('open-up', window.innerHeight-rect.bottom < Math.min(select.options.length*42,290) && rect.top > 220); if (open) popup.querySelector('[aria-selected="true"]')?.focus(); });
    button.addEventListener('keydown', (event) => { if (['ArrowDown','ArrowUp','Enter',' '].includes(event.key)) { event.preventDefault(); if (!wrap.classList.contains('is-open')) button.click(); else popup.querySelector('[aria-selected="true"]')?.focus(); } if (event.key === 'Escape') { wrap.classList.remove('is-open'); button.setAttribute('aria-expanded','false'); } });
  });

  const pad2 = (value) => String(value).padStart(2, '0');
  const dateFromIso = (value) => { const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || ''); return match ? new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]), 12) : new Date(); };
  const dateFromDisplay = (value) => { const match=/^(\d{2})\/(\d{2})\/(\d{4})$/.exec(value||''); if(!match)return null; const date=new Date(Number(match[3]),Number(match[2])-1,Number(match[1]),12); return date.getFullYear()===Number(match[3])&&date.getMonth()===Number(match[2])-1&&date.getDate()===Number(match[1])?date:null; };
  const isoDate = (date) => `${date.getFullYear()}-${pad2(date.getMonth()+1)}-${pad2(date.getDate())}`;
  const showDate = (date) => `${pad2(date.getDate())}/${pad2(date.getMonth()+1)}/${date.getFullYear()}`;
  document.querySelectorAll('[data-date-picker]').forEach((input) => {
    const wrap = input.closest('.date-picker'); const hidden = wrap.querySelector('[data-date-value]'); let shown = dateFromIso(hidden.value); const popup = document.createElement('div'); popup.className = 'calendar-popover'; popup.setAttribute('role','dialog'); popup.setAttribute('aria-label','Chọn ngày'); wrap.append(popup);
    const draw = () => {
      popup.replaceChildren(); const head = document.createElement('div'); head.className = 'calendar-head';
      const prev = document.createElement('button'); prev.type='button'; prev.className='calendar-step'; prev.textContent='‹'; prev.setAttribute('aria-label','Tháng trước');
      const title = document.createElement('strong'); title.textContent = new Intl.DateTimeFormat('vi-VN',{month:'long',year:'numeric'}).format(shown);
      const next = document.createElement('button'); next.type='button'; next.className='calendar-step'; next.textContent='›'; next.setAttribute('aria-label','Tháng sau'); head.append(prev,title,next); popup.append(head);
      prev.addEventListener('click',()=>{shown=new Date(shown.getFullYear(),shown.getMonth()-1,1,12);draw();}); next.addEventListener('click',()=>{shown=new Date(shown.getFullYear(),shown.getMonth()+1,1,12);draw();});
      const grid=document.createElement('div');grid.className='calendar-grid';['T2','T3','T4','T5','T6','T7','CN'].forEach((day)=>{const label=document.createElement('span');label.className='calendar-weekday';label.textContent=day;grid.append(label);});
      const first=new Date(shown.getFullYear(),shown.getMonth(),1,12); const start=(first.getDay()+6)%7; const days=new Date(shown.getFullYear(),shown.getMonth()+1,0,12).getDate();
      for(let i=0;i<42;i++){const date=new Date(shown.getFullYear(),shown.getMonth(),i-start+1,12);const day=document.createElement('button');day.type='button';day.className='calendar-day';day.textContent=String(date.getDate());if(date.getMonth()!==shown.getMonth())day.classList.add('outside');if(isoDate(date)===hidden.value)day.classList.add('selected');day.addEventListener('click',()=>{shown=date;hidden.value=isoDate(date);input.value=showDate(date);input.dispatchEvent(new Event('change',{bubbles:true}));wrap.classList.remove('is-open');input.setAttribute('aria-expanded','false');input.focus();});grid.append(day);}
      popup.append(grid);const foot=document.createElement('div');foot.className='calendar-foot';const clear=document.createElement('button');clear.type='button';clear.textContent='Xóa';const today=document.createElement('button');today.type='button';today.textContent='Hôm nay';clear.addEventListener('click',()=>{hidden.value='';input.value='';wrap.classList.remove('is-open');input.setAttribute('aria-expanded','false');});today.addEventListener('click',()=>{const now=new Date();shown=now;hidden.value=isoDate(now);input.value=showDate(now);wrap.classList.remove('is-open');input.setAttribute('aria-expanded','false');});foot.append(clear,today);popup.append(foot);
    };
    const openCalendar = () => { closeCustomMenus(wrap); shown=dateFromIso(hidden.value); draw(); wrap.classList.add('is-open'); const rect=input.getBoundingClientRect(); popup.classList.toggle('open-up',window.innerHeight-rect.bottom<340&&rect.top>340); input.setAttribute('aria-expanded','true'); };
    input.dataset.datePickerReady='1'; input.setAttribute('aria-expanded','false'); input.addEventListener('click',()=>{if(wrap.classList.contains('is-open')){wrap.classList.remove('is-open');input.setAttribute('aria-expanded','false');}else openCalendar();});
    input.addEventListener('keydown',(event)=>{if(event.key==='Escape'){wrap.classList.remove('is-open');input.setAttribute('aria-expanded','false');} if(event.key==='ArrowDown'&&!wrap.classList.contains('is-open')){event.preventDefault();openCalendar();} if(event.key==='Enter'){const date=dateFromDisplay(input.value);if(date){hidden.value=isoDate(date);shown=date;}}});
    input.addEventListener('blur',()=>{window.setTimeout(()=>{if(!wrap.contains(document.activeElement)){const date=dateFromDisplay(input.value);if(date){hidden.value=isoDate(date);shown=date;}input.value=hidden.value?showDate(dateFromIso(hidden.value)):'';}},100);});
  });
  document.addEventListener('click',(event)=>{if(!(event.target instanceof Element))return;document.querySelectorAll('.select-control.is-open,.date-picker.is-open').forEach((menu)=>{if(!menu.contains(event.target)){menu.classList.remove('is-open');menu.querySelector('[aria-haspopup="listbox"]')?.setAttribute('aria-expanded','false');menu.querySelector('[data-date-picker]')?.setAttribute('aria-expanded','false');}});});
  document.addEventListener('submit',(event)=>{const button=event.target.querySelector('.select-trigger[data-required-select="1"]');if(button){const select=button.parentElement.querySelector('select');if(!select.value){event.preventDefault();button.focus();button.setAttribute('aria-invalid','true');}}});
  const setupMoneyInput = (input) => {
    decorateTextInput(input);
    if (input.dataset.moneyBound) return;
    input.dataset.moneyBound = '1';
    const hidden = input.parentElement.parentElement.querySelector('[data-money-value]') || input.parentElement.querySelector('[data-money-value]');
    if (!hidden) return;
    const format = () => { const amount = Math.max(0, Number(hidden.value) || 0); input.value = new Intl.NumberFormat('vi-VN').format(amount) + ' ₫'; };
    input.addEventListener('focus', () => { input.value = hidden.value || '0'; input.select(); });
    input.addEventListener('input', () => { hidden.value = input.value.replace(/\D/g, '') || '0'; });
    input.addEventListener('blur', format); format();
  };
  document.querySelectorAll('[data-money-input]').forEach(setupMoneyInput);
  document.querySelectorAll('[data-customer-name]').forEach((input) => input.addEventListener('input', () => {
    const option = optionFor(input); document.querySelector('[data-customer-id]').value = option?.dataset.id || '0';
  }));

  // 1. Toggle menu mobile
  const navToggle = document.querySelector('[data-nav-toggle]');
  const navMenu = document.querySelector('[data-nav-menu]');
  if (navToggle && navMenu) {
    navToggle.addEventListener('click', () => {
      const open = navMenu.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // 1. Cart drawer with server-backed totals and progressive fallback.
  const cartDrawer = document.querySelector('[data-cart-drawer]');
  const cartBackdrop = document.querySelector('[data-cart-backdrop]');
  const cartStatus = document.querySelector('[data-cart-status]');
  const cartContent = document.querySelector('[data-cart-content]');
  const cartFooter = document.querySelector('[data-cart-footer]');
  const cartOpenButtons = document.querySelectorAll('[data-cart-open]');
  if (cartDrawer && cartBackdrop && cartContent && cartFooter) {
    let returnFocus = null;
    const money = new Intl.NumberFormat('vi-VN');
    const formatMoney = (amount) => money.format(amount) + ' ₫';

    const addLink = (text, href, style = 'btn-primary') => {
      const link = document.createElement('a');
      link.className = `btn ${style}`;
      link.href = href;
      link.textContent = text;
      return link;
    };

    const renderCart = (cart) => {
      cartContent.replaceChildren();
      cartFooter.replaceChildren();
      if (cartStatus) cartStatus.textContent = cart.message || cart.error || '';
      document.querySelectorAll('.cart-count').forEach((badge) => {
        badge.textContent = String(cart.count || 0);
        badge.hidden = !cart.count;
      });

      if (!cart.authenticated) {
        const prompt = document.createElement('p');
        prompt.className = 'text-muted cart-empty';
        prompt.textContent = cart.error || 'Đăng nhập để thêm sách vào giỏ hàng.';
        cartContent.append(prompt);
        cartFooter.append(
          addLink('Đăng nhập', cart.loginUrl, 'btn-primary'),
          addLink('Tạo tài khoản', cart.registerUrl, 'btn-secondary')
        );
        return;
      }

      if (!cart.items?.length) {
        const empty = document.createElement('p');
        empty.className = 'text-muted cart-empty';
        empty.textContent = 'Giỏ hàng đang trống.';
        cartContent.append(empty);
        cartFooter.append(addLink('Khám phá sách', cart.cartUrl, 'btn-primary'));
        return;
      }

      const list = document.createElement('div');
      list.className = 'cart-drawer-list';
      cart.items.forEach((item) => {
        const row = document.createElement('article');
        row.className = 'cart-drawer-item';
        const image = document.createElement('img');
        image.src = item.cover;
        image.alt = '';
        image.loading = 'lazy';
        const details = document.createElement('div');
        details.className = 'cart-drawer-item-details';
        const name = document.createElement('strong');
        name.textContent = item.name;
        const quantity = document.createElement('span');
        quantity.className = 'text-muted';
        quantity.textContent = `Số lượng: ${item.quantity}`;
        details.append(name, quantity);
        const total = document.createElement('strong');
        total.className = 'cart-drawer-line-total';
        total.textContent = formatMoney(item.price * item.quantity);
        const controls = document.createElement('div');
        controls.className = 'cart-drawer-controls';
        const decrease = document.createElement('button');
        decrease.type = 'button'; decrease.className = 'cart-quantity-button'; decrease.textContent = '−';
        decrease.setAttribute('aria-label', `Giảm số lượng ${item.name}`);
        decrease.dataset.cartAction = 'update'; decrease.dataset.bookId = String(item.id); decrease.dataset.quantity = String(item.quantity - 1);
        decrease.disabled = item.quantity <= 1;
        const amount = document.createElement('span'); amount.className = 'cart-quantity-value'; amount.textContent = String(item.quantity); amount.setAttribute('aria-label', `Số lượng ${item.name}`);
        const increase = document.createElement('button');
        increase.type = 'button'; increase.className = 'cart-quantity-button'; increase.textContent = '+';
        increase.setAttribute('aria-label', `Tăng số lượng ${item.name}`);
        increase.dataset.cartAction = 'update'; increase.dataset.bookId = String(item.id); increase.dataset.quantity = String(item.quantity + 1);
        increase.disabled = item.quantity >= item.stock;
        const remove = document.createElement('button');
        remove.type = 'button'; remove.className = 'cart-remove-button'; remove.textContent = 'Xóa';
        remove.dataset.cartAction = 'remove'; remove.dataset.bookId = String(item.id);
        controls.append(decrease, amount, increase, remove);
        row.append(image, details, total, controls);
        list.append(row);
      });
      cartContent.append(list);

      const subtotal = document.createElement('div');
      subtotal.className = 'cart-drawer-subtotal';
      subtotal.innerHTML = '<span>Tạm tính</span><strong></strong>';
      subtotal.querySelector('strong').textContent = formatMoney(cart.subtotal || 0);
      cartFooter.append(subtotal,
        addLink('Xem giỏ hàng', cart.cartUrl, 'btn-secondary'),
        addLink('Tiến hành đặt hàng', cart.checkoutUrl, 'btn-primary')
      );
    };

    const setCartOpen = (open) => {
      cartDrawer.classList.toggle('is-open', open);
      cartBackdrop.classList.toggle('is-open', open);
      cartDrawer.setAttribute('aria-hidden', open ? 'false' : 'true');
      cartDrawer.toggleAttribute('inert', !open);
      document.body.classList.toggle('cart-open', open);
      cartOpenButtons.forEach((button) => button.setAttribute('aria-expanded', open ? 'true' : 'false'));
      if (open) {
        returnFocus = document.activeElement;
        cartDrawer.querySelector('[data-cart-close]')?.focus();
      } else if (returnFocus instanceof HTMLElement) {
        returnFocus.focus();
      }
    };

    const loadCart = async () => {
      const cartUrl = cartOpenButtons[0]?.dataset.cartUrl;
      if (!cartUrl) return;
      const response = await fetch(`${cartUrl}?fragment=1`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        cache: 'no-store'
      });
      const cart = await response.json();
      if (!response.ok && response.status !== 401) throw new Error(cart.error || 'Không thể tải giỏ hàng.');
      renderCart(cart);
    };

    let cartUpdating = false;
    const changeCartItem = async (button) => {
      if (cartUpdating) return;
      const action = button.dataset.cartAction;
      const bookId = button.dataset.bookId;
      if (!action || !bookId) return;
      cartUpdating = true;
      cartDrawer.querySelectorAll('button').forEach((control) => { control.disabled = true; });
      if (cartStatus) cartStatus.textContent = action === 'remove' ? 'Đang xóa sách…' : 'Đang cập nhật số lượng…';
      try {
        const formData = new FormData();
        formData.set('_csrf_token', cartDrawer.dataset.csrf || '');
        formData.set('ajax', '1'); formData.set('action', action); formData.set('MaSach', bookId);
        if (action === 'update') formData.set('SoLuong', button.dataset.quantity || '1');
        const response = await fetch(cartOpenButtons[0]?.dataset.cartUrl || 'cart.php', {
          method: 'POST', body: formData,
          headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
        });
        const cart = await response.json();
        if (!response.ok) throw new Error(cart.error || 'Không thể cập nhật giỏ hàng.');
        renderCart(cart);
      } catch (error) {
        if (cartStatus) cartStatus.textContent = error.message || 'Không thể kết nối để cập nhật giỏ hàng.';
        cartDrawer.querySelectorAll('button').forEach((control) => { control.disabled = false; });
      } finally {
        cartUpdating = false;
      }
    };
    cartDrawer.addEventListener('click', (event) => {
      const button = event.target instanceof Element ? event.target.closest('[data-cart-action]') : null;
      if (button) changeCartItem(button);
    });

    cartOpenButtons.forEach((button) => button.addEventListener('click', () => {
      setCartOpen(true);
      loadCart().catch((error) => { if (cartStatus) cartStatus.textContent = error.message; });
    }));
    document.querySelectorAll('[data-cart-guest-open]').forEach((button) => button.addEventListener('click', () => {
      setCartOpen(true);
      renderCart({
        authenticated: false,
        error: 'Đăng nhập để thêm sách vào giỏ hàng.',
        loginUrl: button.dataset.loginUrl,
        registerUrl: button.dataset.registerUrl
      });
    }));
    cartDrawer.querySelectorAll('[data-cart-close]').forEach((button) => button.addEventListener('click', () => setCartOpen(false)));
    cartBackdrop.addEventListener('click', () => setCartOpen(false));
    cartDrawer.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') setCartOpen(false);
      if (event.key !== 'Tab') return;
      const focusable = [...cartDrawer.querySelectorAll('a[href], button:not(:disabled), input:not(:disabled)')];
      if (!focusable.length) return;
      if (event.shiftKey && document.activeElement === focusable[0]) {
        event.preventDefault();
        focusable.at(-1).focus();
      } else if (!event.shiftKey && document.activeElement === focusable.at(-1)) {
        event.preventDefault();
        focusable[0].focus();
      }
    });

    document.querySelectorAll('form[data-cart-add]').forEach((form) => form.addEventListener('submit', async (event) => {
      event.preventDefault();
      setCartOpen(true);
      if (cartStatus) cartStatus.textContent = 'Đang thêm sách vào giỏ hàng…';
      const submit = form.querySelector('button[type="submit"]');
      if (submit) submit.disabled = true;
      try {
        const formData = new FormData(form);
        formData.set('ajax', '1');
        const response = await fetch(form.getAttribute('action') || location.href, {
          method: 'POST',
          body: formData,
          headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' }
        });
        const cart = await response.json();
        if (!response.ok && response.status !== 401) throw new Error(cart.error || 'Không thể thêm sách vào giỏ.');
        renderCart(cart);
      } catch (error) {
        if (cartStatus) cartStatus.textContent = error.message || 'Không thể kết nối để cập nhật giỏ hàng.';
      } finally {
        if (submit) submit.disabled = false;
      }
    }));
  }

  // 2. Scroll-Reveal IntersectionObserver (respects prefers-reduced-motion)
  const revealNodes = document.querySelectorAll('.site-main [data-reveal]');
  const counters = document.querySelectorAll('.site-main [data-count-up]');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduceMotion || !('IntersectionObserver' in window)) {
    revealNodes.forEach((el) => el.classList.add('is-visible'));
  } else if (revealNodes.length > 0) {
    counters.forEach((el) => { el.textContent = '0' + (el.dataset.countSuffix || ''); });
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (!entry.isIntersecting) return;
          const el = entry.target;
          const delay = parseInt(el.getAttribute('data-delay') || '0', 10);
          if (delay > 0) {
            el.style.transitionDelay = `${delay}ms`;
          }
          el.classList.add('is-visible');
          if (el.hasAttribute('data-count-up')) {
            const target = Number(el.dataset.countUp) || 0;
            const suffix = el.dataset.countSuffix || '';
            const start = performance.now();
            const count = (now) => {
              const progress = Math.min((now - start) / 2000, 1);
              el.textContent = Math.round(target * (1 - (1 - progress) ** 3)).toLocaleString('vi-VN') + suffix;
              if (progress < 1) requestAnimationFrame(count);
            };
            requestAnimationFrame(count);
          }
          observer.unobserve(el);
        });
      },
      { threshold: 0, rootMargin: '0px 0px -10% 0px' }
    );
    revealNodes.forEach((el) => observer.observe(el));
  }

  // 3. FAQ Accordion (Litera-style active dark flip)
  document.querySelectorAll('[data-faq]').forEach((faqRoot) => {
    const items = faqRoot.querySelectorAll('.faq-item');
    items.forEach((item) => {
      const btn = item.querySelector('.faq-trigger');
      if (!btn) return;
      btn.addEventListener('click', () => {
        const willOpen = !item.classList.contains('is-open');
        items.forEach((other) => {
          other.classList.remove('is-open');
          const ob = other.querySelector('.faq-trigger');
          if (ob) ob.setAttribute('aria-expanded', 'false');
        });
        if (willOpen) {
          item.classList.add('is-open');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    });
  });

  // 4. Confirm dialogs
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (evt) => {
      const msg = el.getAttribute('data-confirm') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
      if (!window.confirm(msg)) {
        evt.preventDefault();
      }
    });
  });

  // 5. Give same-origin page and form navigation the reference's soft exit motion.
  let replayingFormSubmit = false;
  const leavePage = (navigate) => {
    if (document.body.classList.contains('page-leaving')) return;
    document.body.classList.add('page-leaving');
    window.setTimeout(navigate, 260);
  };

  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    if (!(event.target instanceof Element)) return;
    const link = event.target.closest('a[href]');
    if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const destination = new URL(link.href, location.href);
    if (destination.origin !== location.origin || destination.href === location.href) return;
    if (destination.pathname === location.pathname && destination.search === location.search && destination.hash) return;
    event.preventDefault();
    leavePage(() => location.assign(destination.href));
  });

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (replayingFormSubmit || !(form instanceof HTMLFormElement) || form.matches('[data-cart-add]') || (form.target && form.target !== '_self')) return;
    event.preventDefault();
    const submitter = event.submitter;
    leavePage(() => {
      replayingFormSubmit = true;
      if (form.requestSubmit && submitter) form.requestSubmit(submitter);
      else if (form.requestSubmit) form.requestSubmit();
      else form.submit();
      requestAnimationFrame(() => { replayingFormSubmit = false; });
    });
  });

  // 6. Dynamic line items for Import & POS forms
  document.querySelectorAll('[data-line-items]').forEach((container) => {
    const addBtn = container.querySelector('[data-add-line]');
    const tbody = container.querySelector('[data-lines-body]');
    const template = container.querySelector('template[data-line-template]');
    if (!addBtn || !tbody || !template) return;

    const recalc = () => {
      let total = 0;
      tbody.querySelectorAll('tr').forEach((row) => {
        const qtyInput = row.querySelector('[data-qty]');
        const priceInput = row.querySelector('[data-price]:not([data-book-select])');
        const select = row.querySelector('[data-book-select]');
        let price = 0;

        if (priceInput) {
          price = Number.parseFloat(priceInput.value || '0');
        } else if (select) {
          const option = optionFor(select);
          price = Number.parseFloat(option?.dataset.price ?? select.dataset.price ?? '0');
          if (!Number.isFinite(price)) price = 0;
          const priceCell = row.querySelector('[data-unit-price]');
          if (priceCell) {
            priceCell.textContent = new Intl.NumberFormat('vi-VN').format(price) + ' ₫';
          }
        }

        if (!Number.isFinite(price)) price = 0;
        const parsedQty = Number.parseInt(qtyInput ? qtyInput.value || '0' : '0', 10);
        const qty = Number.isFinite(parsedQty) ? parsedQty : 0;
        const lineSum = Math.max(0, qty) * Math.max(0, price);
        const sumCell = row.querySelector('[data-line-total]');
        if (sumCell) {
          sumCell.textContent = new Intl.NumberFormat('vi-VN').format(lineSum) + ' ₫';
        }
        total += lineSum;
      });
      const grandTotal = container.querySelector('[data-grand-total]');
      if (grandTotal) {
        grandTotal.textContent = new Intl.NumberFormat('vi-VN').format(total) + ' ₫';
      }
    };

    const bindRow = (row) => {
      row.querySelectorAll('input').forEach(decorateTextInput);
      row.querySelectorAll('[data-suggest]').forEach(bindSuggestions);
      row.querySelectorAll('input, select').forEach((inp) => {
        inp.addEventListener('input', recalc);
        inp.addEventListener('change', recalc);
      });
      const rmBtn = row.querySelector('[data-remove-line]');
      const bookInput = row.querySelector('[data-book-name]');
      row.querySelectorAll('[data-money-input]').forEach(setupMoneyInput);
      if (bookInput) bookInput.addEventListener('input', () => {
        const option = optionFor(bookInput);
        const idField = row.querySelector('[data-book-id]');
        if (idField) idField.value = option?.dataset.id || '';
        if (bookInput.hasAttribute('data-book-select')) {
          const price = Number.parseFloat(option?.dataset.price || '0');
          bookInput.dataset.price = Number.isFinite(price) ? String(price) : '0';
        }
        recalc();
      });
      row.querySelector('[data-money-input]')?.addEventListener('input', recalc);
      if (rmBtn) {
        rmBtn.addEventListener('click', () => {
          if (tbody.querySelectorAll('tr').length > 1) {
            row.remove();
            recalc();
          }
        });
      }
    };

    tbody.querySelectorAll('tr').forEach(bindRow);
    addBtn.addEventListener('click', () => {
      const clone = template.content.cloneNode(true);
      const row = clone.querySelector('tr');
      tbody.appendChild(clone);
      if (row) bindRow(row);
      recalc();
    });
    recalc();
  });
});
