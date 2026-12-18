<script>
(() => {
  const drawer = document.querySelector('[data-mobile-drawer]');
  const openBtn = document.querySelector('[data-mobile-toggle]');
  const closeBtn = document.querySelector('[data-mobile-close]');
  const open = () => { if (drawer) drawer.hidden = false; };
  const close = () => { if (drawer) drawer.hidden = true; };
  openBtn?.addEventListener('click', open);
  closeBtn?.addEventListener('click', close);
  drawer?.querySelectorAll('a').forEach((a) => a.addEventListener('click', close));
})();
</script>
