document.documentElement.classList.add('js-ready');

window.addEventListener('pageshow', () => document.body?.classList.remove('page-leaving'));

document.addEventListener('DOMContentLoaded', () => {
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
        row.append(image, details, total);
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
        const response = await fetch(form.action, {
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
  const revealNodes = document.querySelectorAll('[data-reveal]');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (reduceMotion || !('IntersectionObserver' in window)) {
    revealNodes.forEach((el) => el.classList.add('is-visible'));
  } else if (revealNodes.length > 0) {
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
          observer.unobserve(el);
        });
      },
      { threshold: 0.1, rootMargin: '0px 0px -36px 0px' }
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
        const priceInput = row.querySelector('[data-price]');
        const select = row.querySelector('select[data-book-select]');
        let price = 0;

        if (priceInput) {
          price = parseFloat(priceInput.value || '0');
        } else if (select && select.selectedOptions[0]) {
          price = parseFloat(select.selectedOptions[0].dataset.price || '0');
          const priceCell = row.querySelector('[data-unit-price]');
          if (priceCell) {
            priceCell.textContent = new Intl.NumberFormat('vi-VN').format(price) + ' ₫';
          }
        }

        const qty = parseInt(qtyInput ? qtyInput.value || '0' : '0', 10);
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
      row.querySelectorAll('input, select').forEach((inp) => {
        inp.addEventListener('input', recalc);
        inp.addEventListener('change', recalc);
      });
      const rmBtn = row.querySelector('[data-remove-line]');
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
