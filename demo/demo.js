(function () {
  'use strict';

  const assets = new URL('../nova-slider/assets/', document.currentScript.src);
  const form = document.getElementById('demo-settings');
  const template = document.getElementById('demo-widget');
  const screen = document.getElementById('demo-screen');
  const frame = document.getElementById('demo-frame');
  const status = document.getElementById('demo-status');
  const field = (name) => form.elements.namedItem(name);
  let revision = 0;
  const palettes = [
    ['#244a67', '#edbd91', '#526d80', '#203b54'],
    ['#172c46', '#eac99c', '#627c93', '#273e57'],
    ['#495f88', '#eab1b4', '#7c799c', '#313d5b'],
    ['#36576c', '#d0c4a5', '#536f74', '#223d4b'],
    ['#557578', '#f0d3a0', '#718e73', '#334f43'],
    ['#3b566c', '#afc4c9', '#62736d', '#283e39'],
    ['#2f5c79', '#ddd5b8', '#7c94a5', '#324b65'],
    ['#415c74', '#f1b99a', '#9c8b7c', '#4c525c'],
    ['#233e58', '#d4c1a7', '#566c76', '#273c4f'],
    ['#446565', '#d8c6a5', '#6c8763', '#29483b']
  ];

  function landscape(index) {
    const [sky, light, ridge, base] = palettes[index % palettes.length];
    const peak = 620 + index * 29 % 340;
    const summit = 120 + index * 17 % 110;
    const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 1000" width="1600" height="1000"><defs><linearGradient id="sky" x2=".25" y2="1"><stop stop-color="${sky}"/><stop offset="1" stop-color="${light}"/></linearGradient><linearGradient id="mountain" x2=".6" y2="1"><stop stop-color="${ridge}"/><stop offset="1" stop-color="${base}"/></linearGradient><linearGradient id="lake" x2="0" y2="1"><stop stop-color="${ridge}"/><stop offset="1" stop-color="${sky}"/></linearGradient></defs><path fill="url(#sky)" d="M0 0h1600v1000H0z"/><circle cx="1235" cy="235" r="85" fill="${light}" opacity=".68"/><path d="M0 640 210 320 350 510 540 270 760 590 1050 330 1320 610 1490 405 1600 570V1000H0Z" fill="${ridge}" opacity=".6"/><path d="M0 810 205 560 340 675 ${peak} ${summit} 1190 710 1410 480 1600 790V1000H0Z" fill="url(#mountain)"/><path d="m${peak} ${summit} -145 225 100-49 45 51 59-49 103 95Z" fill="#e5eef0" opacity=".88"/><path d="M${peak} ${summit} 1190 710 840 570Z" fill="${sky}" opacity=".36"/><path d="M0 846Q390 766 800 852t800-8V1000H0Z" fill="url(#lake)"/><path d="M0 927Q180 849 430 925L150 1000H0ZM1600 883q-195-38-390 58l280 59h110Z" fill="${base}"/><path d="M780 890h200m-300 35h390m-505 33h580" stroke="${light}" opacity=".22" stroke-width="3"/></svg>`;
    return 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg);
  }

  function render() {
    const thisRevision = ++revision;
    const fragment = template.content.cloneNode(true);
    const root = fragment.querySelector('.nova-slider');
    if (!root) return;
    const config = JSON.parse(root.dataset.novaConfig);
    const initial = Number(field('initial').value);
    config.initial = initial;
    config.autoplay = field('autoplay').checked;
    config.delay = 4500;
    config.duration = Number(field('duration').value);
    config.playLabel = 'پخش اسلایدها';
    config.pauseLabel = 'توقف پخش خودکار';
    root.dataset.novaConfig = JSON.stringify(config);
    root.dir = field('direction').value;
    root.setAttribute('aria-label', 'دموی اسلایدر مقصدهای نوا');
    root.style.setProperty('--nova-accent', field('accent').value);
    root.querySelectorAll('.nova-slider__panel').forEach((panel) => { panel.hidden = Number(panel.dataset.index) !== initial; });
    root.querySelectorAll('.nova-slider__background-image').forEach((image) => {
      const active = Number(image.dataset.index) === initial;
      image.hidden = !active;
      image.loading = active ? 'eager' : 'lazy';
      image.setAttribute('fetchpriority', active ? 'high' : 'auto');
    });
    root.querySelector('.nova-slider__current').textContent = String(initial + 1).padStart(2, '0');
    root.querySelector('progress').value = initial + 1;
    const photos = field('images').value === 'photos';
    root.querySelectorAll('img').forEach((image) => {
      const index = Number(image.dataset.index || image.closest('[data-index]').dataset.index);
      const fallback = landscape(index);
      image.dataset.demoFallback = fallback;
      image.src = photos ? image.dataset.photo : fallback;
      image.width = 1600;
      image.height = 1000;
    });
    screen.dataset.viewport = field('viewport').value;
    const holder = document.createElement('div');
    holder.appendChild(root);
    const cardCount = field('cards').value;
    const cardRule = cardCount === 'auto' ? '' : `.nova-slider { --nova-card-count: ${Number(cardCount)} !important; }`;
    const css = new URL('css/nova-slider.css', assets).href;
    const js = new URL('js/nova-slider.js', assets).href;
    frame.onload = () => {
      if (thisRevision !== revision) return;
      const label = field('viewport').selectedOptions[0].textContent;
      status.textContent = photos ? `${label} · تصاویر اصلی؛ در صورت خطای بارگذاری، تصویرسازی داخلی نمایش داده می‌شود.` : `${label} · تصویرسازی آفلاین · بدون نیاز به اینترنت`;
      const doc = frame.contentDocument;
      if (doc) {
        doc.querySelectorAll('img').forEach((image) => {
          if (image.complete && image.naturalWidth === 0) image.src = image.dataset.demoFallback;
        });
      }
    };
    const fallbackScript = "document.addEventListener('error',function(event){var image=event.target;if(image.tagName==='IMG'&&image.dataset.demoFallback&&image.src!==image.dataset.demoFallback){image.src=image.dataset.demoFallback;}},true);";
    frame.srcdoc = `<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="${css}"><style>html,body{margin:0;background:#14171c}body{overflow-x:hidden}${cardRule}</style></head><body>${holder.innerHTML}<script>${fallbackScript}</script><script src="${js}"></script></body></html>`;
  }

  form.addEventListener('submit', (event) => event.preventDefault());
  form.addEventListener('change', render);
  form.addEventListener('reset', () => window.setTimeout(render, 0));
  render();
})();
