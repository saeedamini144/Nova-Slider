(function () {
  'use strict';

  const instances = new Map();
  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const selector = '.nova-slider';
  let elementorBound = false;

  function initialize(root) {
    if (instances.has(root)) return;
    let config;
    try { config = JSON.parse(root.dataset.novaConfig || '{}'); } catch (_) { return; }
    const find = (name) => root.querySelector('.nova-slider__' + name);
    const panels = Array.from(root.querySelectorAll('.nova-slider__panel'));
    const images = Array.from(root.querySelectorAll('.nova-slider__background-image'));
    const cards = Array.from(root.querySelectorAll('.nova-slider__card'));
    const track = find('track');
    const carousel = find('carousel');
    const content = find('content');
    const play = find('play');
    const progress = find('progress');
    const counter = find('current');
    const count = panels.length;
    if (!count) return;

    const editor = !!(window.elementorFrontend && window.elementorFrontend.isEditMode());
    const rtl = root.dir === 'rtl';
    const duration = Math.max(0, Math.min(3000, Number(config.duration) || 0));
    root.style.setProperty('--nova-speed', duration + 'ms');
    const delay = Math.max(2000, Number(config.delay) || 7000);
    const listeners = [];
    const animations = new Set();
    const timeouts = new Set();
    let current = Math.max(0, Math.min(count - 1, Number(config.initial) || 0));
    let shown = images.find((image) => Number(image.dataset.index) === current) || null;
    let backgroundRequest = 0;
    let layer = 0;
    let autoplay = !!config.autoplay && !motion.matches && !editor && count > 1;
    let timer = null;
    let locked = false;
    let hovering = false;
    // Focus left behind by a mouse or touch click must not hold autoplay.
    let pointerUsed = false;
    const keyboardFocus = () => !pointerUsed && root.contains(document.activeElement);
    let focused = keyboardFocus();
    let intersecting = true;
    let pointerStart = null;
    let suppressClickUntil = 0;
    let destroyed = false;

    const listen = (target, event, handler, options) => {
      target.addEventListener(event, handler, options);
      listeners.push(() => target.removeEventListener(event, handler, options));
    };
    const later = (callback, milliseconds) => {
      const id = window.setTimeout(() => { timeouts.delete(id); if (!destroyed) callback(); }, milliseconds);
      timeouts.add(id);
      return id;
    };
    const animate = (element, frames, options, finish) => {
      if (motion.matches || !duration || !element.animate) { if (finish) finish(); return; }
      const animation = element.animate(frames, Object.assign({ duration, easing: 'cubic-bezier(.22,1,.36,1)' }, options));
      animations.add(animation);
      const done = () => { animations.delete(animation); if (finish) finish(); };
      animation.onfinish = done;
      animation.oncancel = () => animations.delete(animation);
    };

    function stop() {
      if (timer !== null) window.clearTimeout(timer);
      timer = null;
    }

    function schedule() {
      stop();
      const playing = autoplay && !motion.matches && !hovering && !focused && !document.hidden && intersecting && !locked;
      if (content) content.setAttribute('aria-live', playing ? 'off' : 'polite');
      if (playing) timer = window.setTimeout(() => goTo(current + 1, true), delay);
    }

    function playState() {
      if (!play) return;
      play.setAttribute('aria-pressed', autoplay ? 'true' : 'false');
      play.setAttribute('aria-label', autoplay ? config.pauseLabel || '' : config.playLabel || '');
    }

    function visibleCards() {
      if (!carousel) return;
      const bounds = carousel.getBoundingClientRect();
      cards.forEach((card) => {
        const rect = card.getBoundingClientRect();
        const visible = !card.hidden && rect.left >= bounds.left - 1 && rect.right <= bounds.right + 1;
        const trigger = card.querySelector('.nova-slider__card-trigger');
        if (trigger) trigger.tabIndex = visible ? 0 : -1;
        card.setAttribute('aria-hidden', visible ? 'false' : 'true');
      });
    }

    function arrange(shouldAnimate, direction) {
      if (!track) return;
      const previous = new Map(cards.map((card) => [card, card.getBoundingClientRect()]));
      const hadCardFocus = track.contains(document.activeElement);
      for (let offset = 1; offset <= count; offset++) {
        const index = (current + offset) % count;
        const card = cards.find((item) => Number(item.dataset.index) === index);
        if (!card) continue;
        card.hidden = index === current;
        track.appendChild(card);
      }
      if (hadCardFocus) root.focus({ preventScroll: true });
      visibleCards();
      if (!shouldAnimate) return;
      const bounds = carousel.getBoundingClientRect();
      cards.forEach((card) => {
        if (card.hidden) return;
        const rect = card.getBoundingClientRect();
        if (rect.left >= bounds.right || rect.right <= bounds.left) return;
        const old = previous.get(card);
        const wasVisible = old && old.width > 0 && old.left < bounds.right && old.right > bounds.left;
        const distance = wasVisible ? old.left - rect.left : (rect.width + 14) * direction * (rtl ? -1 : 1);
        animate(card, [{ transform: 'translateX(' + distance + 'px)', opacity: wasVisible ? 1 : 0 }, { transform: 'translateX(0)', opacity: 1 }]);
      });
    }

    const isLoaded = (image) => !!image && image.complete && image.naturalWidth > 0;

    // Keeps the previous image in place until the next one is loaded and faded in.
    function changeBackground(incoming, settled) {
      const request = ++backgroundRequest;
      const reveal = () => {
        if (destroyed || request !== backgroundRequest) return;
        const outgoing = shown;
        shown = incoming || null;
        const hideExcept = (kept) => images.forEach((image) => { if (image !== kept) image.hidden = true; });
        // Lower layers stay until the newest one is opaque, even if fades overlap.
        if (incoming) { incoming.hidden = false; incoming.style.zIndex = String(++layer); } else hideExcept(outgoing);
        const finish = () => {
          if (shown === (incoming || null)) hideExcept(shown);
          settled();
        };
        if (incoming === outgoing || (!incoming && !outgoing)) finish();
        else if (incoming) animate(incoming, [{ opacity: 0 }, { opacity: 1 }], {}, finish);
        else animate(outgoing, [{ opacity: 1 }, { opacity: 0 }], {}, finish);
      };
      if (!incoming) { reveal(); return; }
      incoming.fetchPriority = 'auto';
      incoming.loading = 'eager';
      // A failed image also settles, so the previous destination is not left behind.
      if (isLoaded(incoming) || !incoming.decode) reveal(); else incoming.decode().then(reveal, reveal);
    }

    function preloadNext() {
      if (destroyed || !intersecting || count < 2 || document.readyState !== 'complete') return;
      const image = images.find((item) => Number(item.dataset.index) === (current + 1) % count);
      if (!image || image.loading === 'eager') return;
      image.fetchPriority = 'low';
      image.loading = 'eager';
    }

    // Returns a callback that releases the ghost once the background is in place.
    function expand(card, incoming) {
      const release = () => {};
      if (!config.expand || !card || !incoming || motion.matches || !duration || !card.animate) return release;
      const ready = isLoaded(incoming);
      const source = ready ? incoming : card.querySelector('.nova-slider__card-image');
      if (!isLoaded(source)) return release;
      const rect = card.getBoundingClientRect();
      const bounds = root.getBoundingClientRect();
      // An image node avoids constructing CSS from an editable URL.
      const ghost = document.createElement('img');
      ghost.className = 'nova-slider__transition-image';
      ghost.src = source.currentSrc || source.src;
      ghost.alt = '';
      ghost.setAttribute('aria-hidden', 'true');
      root.appendChild(ghost);
      const scaleX = bounds.width / (root.offsetWidth || bounds.width || 1);
      const scaleY = bounds.height / (root.offsetHeight || bounds.height || 1);
      let expanded = false;
      let settled = false;
      const fadeOut = () => {
        if (expanded && settled) animate(ghost, [{ opacity: 1 }, { opacity: 0 }], { duration: duration * 0.22, fill: 'forwards' }, () => ghost.remove());
      };
      animate(ghost, [
        { top: (rect.top - bounds.top) / scaleY + 'px', left: (rect.left - bounds.left) / scaleX + 'px', width: rect.width / scaleX + 'px', height: rect.height / scaleY + 'px', borderRadius: getComputedStyle(card).borderRadius, opacity: 1 },
        { top: '0px', left: '0px', width: root.offsetWidth + 'px', height: root.offsetHeight + 'px', borderRadius: '0px', opacity: 1, offset: 0.78 },
        { top: '0px', left: '0px', width: root.offsetWidth + 'px', height: root.offsetHeight + 'px', borderRadius: '0px', opacity: ready ? 0 : 1 }
      ], { easing: 'cubic-bezier(.65,0,.2,1)', fill: 'forwards' }, () => {
        if (ready) ghost.remove(); else { expanded = true; fadeOut(); }
      });
      return () => { settled = true; if (!ready) fadeOut(); };
    }

    function goTo(index, shouldExpand, direction = 1) {
      index = (index + count) % count;
      if (locked || index === current || count < 2) return;
      stop();
      locked = true;
      const incoming = images.find((image) => Number(image.dataset.index) === index);
      const card = cards.find((item) => Number(item.dataset.index) === index);
      root.querySelectorAll('.nova-slider__transition-image').forEach((ghost) => ghost.remove());
      const release = shouldExpand ? expand(card, incoming) : () => {};
      changeBackground(incoming, release);
      current = index;
      panels.forEach((panel) => {
        const active = Number(panel.dataset.index) === current;
        panel.hidden = !active;
        panel.classList.remove('nova-slider--animate');
        if (active && !motion.matches && duration) {
          void panel.offsetWidth;
          panel.classList.add('nova-slider--animate');
        }
      });
      if (counter) counter.textContent = String(current + 1).padStart(2, '0');
      if (progress) progress.value = current + 1;
      arrange(true, direction);
      preloadNext();
      later(() => { locked = false; schedule(); }, motion.matches ? 0 : duration + 80);
    }

    listen(root, 'click', (event) => {
      if (Date.now() < suppressClickUntil) { event.preventDefault(); return; }
      const button = event.target.closest('button');
      if (!button || !root.contains(button)) return;
      if (button.matches('.nova-slider__prev')) goTo(current - 1, false, -1);
      else if (button.matches('.nova-slider__next')) goTo(current + 1, true);
      else if (button === play) { autoplay = !autoplay && count > 1 && !editor && !motion.matches; focused = false; playState(); schedule(); }
      else if (button.matches('.nova-slider__card-trigger') && Date.now() >= suppressClickUntil) goTo(Number(button.closest('.nova-slider__card').dataset.index), true);
    });
    listen(root, 'keydown', (event) => {
      if (event.altKey || event.ctrlKey || event.metaKey || event.target.closest('input,textarea,select,[contenteditable="true"]')) return;
      if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
        event.preventDefault();
        const next = (event.key === 'ArrowRight') !== rtl;
        goTo(current + (next ? 1 : -1), next, next ? 1 : -1);
      }
    });
    // Touch has no hover; its emulated mouse events would pause autoplay for good.
    listen(root, 'pointerenter', (event) => { if (event.pointerType !== 'touch') { hovering = true; schedule(); } });
    listen(root, 'pointerleave', (event) => { if (event.pointerType !== 'touch') { hovering = false; schedule(); } });
    const updateFocus = () => {
      const next = keyboardFocus();
      if (next !== focused) { focused = next; schedule(); }
    };
    listen(document, 'pointerdown', () => { pointerUsed = true; updateFocus(); }, { capture: true, passive: true });
    listen(document, 'keydown', (event) => {
      if (!pointerUsed || event.altKey || event.ctrlKey || event.metaKey) return;
      pointerUsed = false;
      updateFocus();
    }, true);
    listen(root, 'focusin', updateFocus);
    listen(root, 'focusout', () => later(updateFocus, 0));
    listen(document, 'visibilitychange', schedule);
    listen(root, 'pointerdown', (event) => {
      if (event.pointerType !== 'mouse' && event.isPrimary !== false) pointerStart = { x: event.clientX, y: event.clientY, id: event.pointerId };
    }, { passive: true });
    listen(root, 'pointerup', (event) => {
      if (!pointerStart || pointerStart.id !== event.pointerId) return;
      const dx = event.clientX - pointerStart.x, dy = event.clientY - pointerStart.y;
      pointerStart = null;
      if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.3) {
        suppressClickUntil = Date.now() + 400;
        const next = (dx < 0) !== rtl;
        goTo(current + (next ? 1 : -1), next, next ? 1 : -1);
      }
    }, { passive: true });
    listen(root, 'pointercancel', () => { pointerStart = null; });
    listen(motion, 'change', () => {
      if (motion.matches) { autoplay = false; animations.forEach((animation) => animation.finish()); }
      playState(); schedule();
    });

    const resize = window.ResizeObserver ? new ResizeObserver(visibleCards) : null;
    if (resize) resize.observe(root); else listen(window, 'resize', visibleCards);
    const intersection = window.IntersectionObserver ? new IntersectionObserver((entries) => { intersecting = entries[entries.length - 1].isIntersecting; schedule(); preloadNext(); }) : null;
    if (intersection) intersection.observe(root); else preloadNext();
    listen(window, 'load', preloadNext);
    instances.set(root, () => {
      destroyed = true;
      stop();
      timeouts.forEach((id) => window.clearTimeout(id));
      animations.forEach((animation) => animation.cancel());
      listeners.forEach((remove) => remove());
      if (resize) resize.disconnect();
      if (intersection) intersection.disconnect();
      instances.delete(root);
    });
    arrange(false, 1);
    playState();
    schedule();
  }

  function scan(scope) {
    if (!scope || !scope.querySelectorAll) return;
    if (scope.matches && scope.matches(selector)) initialize(scope);
    scope.querySelectorAll(selector).forEach(initialize);
  }

  function bindElementor() {
    if (elementorBound || !window.elementorFrontend || !window.elementorFrontend.hooks) return;
    elementorBound = true;
    window.elementorFrontend.hooks.addAction('frontend/element_ready/nova-slider.default', (scope) => scan(scope && scope[0] ? scope[0] : scope));
  }

  function boot() {
    bindElementor();
    scan(document);
    // Also handles Backbone preview replacements without depending on jQuery.
    new MutationObserver((records) => {
      instances.forEach((destroy, root) => { if (!root.isConnected) destroy(); });
      records.forEach((record) => record.addedNodes.forEach((node) => { if (node.nodeType === 1) scan(node); }));
      bindElementor();
    }).observe(document.body, { childList: true, subtree: true });
  }

  window.addEventListener('elementor/frontend/init', bindElementor);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true }); else boot();
})();
