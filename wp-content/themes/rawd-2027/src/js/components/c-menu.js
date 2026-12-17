const cMenuInit = () => {
  const root = document.documentElement
  const menu = document.getElementById('c-menu')
  const toggles = document.querySelectorAll('.js-c-menu-button')
  const opener = document.querySelector('.l-header__toggle')
  if (!menu) return

  const setOpen = (open) => {
    root.classList.toggle('c-menu-is-open', open)
    menu.setAttribute('aria-hidden', open ? 'false' : 'true')
    toggles.forEach((btn) => btn.setAttribute('aria-expanded', open ? 'true' : 'false'))
    if (open) {
      const close = menu.querySelector('.c-menu__close')
      if (close) close.focus()
    } else if (opener) {
      opener.focus({ preventScroll: true })
    }
  }

  toggles.forEach((btn) => {
    btn.addEventListener('click', () => setOpen(!root.classList.contains('c-menu-is-open')))
  })

  // Close after choosing a link (also for #anchors on the same page)
  menu.querySelectorAll('.js-c-menu-link').forEach((link) => {
    link.addEventListener('click', () => setOpen(false))
  })

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && root.classList.contains('c-menu-is-open')) setOpen(false)
  })

  // Menu is mobile-only: reset when resizing to desktop
  window.matchMedia('(min-width: 768px)').addEventListener('change', (e) => {
    if (e.matches) setOpen(false)
  })
}

export default cMenuInit
