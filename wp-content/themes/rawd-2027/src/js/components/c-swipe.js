// Horizontal swipe rows (services on mobile): keeps the little indicator in sync.
const cSwipeInit = () => {
  document.querySelectorAll('.js-swipe').forEach((wrap) => {
    const track = wrap.querySelector('.js-swipe-track')
    const dots = wrap.querySelectorAll('.js-swipe-dot')
    if (!track || !dots.length) return

    const items = Array.from(track.children).filter((el) => !el.hasAttribute('aria-hidden'))
    const update = () => {
      const left = track.scrollLeft
      let active = 0
      items.forEach((item, i) => {
        if (item.offsetLeft - track.offsetLeft - left < item.offsetWidth / 2) active = i
      })
      if (track.scrollLeft + track.clientWidth >= track.scrollWidth - 4) active = items.length - 1
      dots.forEach((dot, i) => dot.classList.toggle('is-active', i === active))
    }
    track.addEventListener('scroll', () => window.requestAnimationFrame(update), { passive: true })
    update()
  })
}

export default cSwipeInit
