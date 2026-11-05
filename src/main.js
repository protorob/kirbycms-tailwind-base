import './main.css'

// Mobile / tablet side panel (header.php's <dialog id="mobile-menu">). A
// modal dialog gives Esc-to-close, focus handling and an inert page for free;
// tapping the dimmed backdrop (a click on the dialog element itself) closes it.
const toggle = document.getElementById('menu-toggle')
const mobileMenu = document.getElementById('mobile-menu')

if (toggle && mobileMenu) {
  toggle.addEventListener('click', () => {
    mobileMenu.showModal()
    toggle.setAttribute('aria-expanded', 'true')
  })
  mobileMenu.addEventListener('close', () => toggle.setAttribute('aria-expanded', 'false'))
  mobileMenu.addEventListener('click', (event) => {
    if (event.target === mobileMenu || event.target.closest('[data-close-menu]')) mobileMenu.close()
  })
  // The panel is lg:hidden: close it if the window grows to desktop width.
  window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => {
    if (event.matches && mobileMenu.open) mobileMenu.close()
  })
}
