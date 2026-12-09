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

// Notice bar and popup (site/snippets/notice-bar.php, site-popup.php; set in
// Site → Notice & popup). Closing one saves { v: its version, until: expiry }
// under its name in one "site-dismissed" entry: in Local Storage for
// "Show again after" days, in Session Storage (gone when the browser closes)
// for 0. Not a cookie, so nothing reaches the server. Expired entries, and
// ones for an older version of what's on the page, are deleted on the next
// visit. Describe this entry in the Cookie Policy and keep it in sync.
// notice-bar.php's inline <head> script reads the same key and format to hide
// a closed bar before the first paint: rename both together.
const DISMISS_KEY = 'site-dismissed'
const dismissStores = () => {
  try {
    return [localStorage, sessionStorage]
  } catch {
    return [] // storage blocked: everything shows, closing works per page
  }
}
const readDismissed = (storage) => {
  try {
    return JSON.parse(storage.getItem(DISMISS_KEY) || '{}')
  } catch {
    return {}
  }
}
const writeDismissed = (storage, entries) => {
  try {
    if (Object.keys(entries).length) storage.setItem(DISMISS_KEY, JSON.stringify(entries))
    else storage.removeItem(DISMISS_KEY)
  } catch {}
}
const dismissibles = document.querySelectorAll('[data-dismiss]')
// Housekeeping: drop expired entries and those for a version no longer shown.
dismissStores().forEach((storage) => {
  const entries = readDismissed(storage)
  const current = Object.fromEntries([...dismissibles].map((el) => [el.dataset.dismiss, el.dataset.version]))
  Object.entries(entries).forEach(([name, entry]) => {
    const expired = entry.until && entry.until <= Date.now()
    if (expired || (current[name] && current[name] !== entry.v)) delete entries[name]
  })
  writeDismissed(storage, entries)
})
const isDismissed = (el) => dismissStores().some((storage) => readDismissed(storage)[el.dataset.dismiss]?.v === el.dataset.version)
const saveDismissed = (el) => {
  const days = Number(el.dataset.days) || 0
  const storage = dismissStores()[days > 0 ? 0 : 1]
  if (!storage) return
  const entries = readDismissed(storage)
  entries[el.dataset.dismiss] = { v: el.dataset.version, until: days > 0 ? Date.now() + days * 864e5 : 0 }
  writeDismissed(storage, entries)
}

const motionOK = () => !window.matchMedia('(prefers-reduced-motion: reduce)').matches

// Closing the bar slides it up (its height to 0, .is-closing in main.css) and
// then removes it. Focus moves to the logo, since the button it was on is gone.
const notice = document.getElementById('site-notice')
notice?.querySelector('[data-dismiss-close]')?.addEventListener('click', () => {
  saveDismissed(notice)
  document.querySelector('#site-header a')?.focus()
  if (!motionOK()) return notice.remove()
  notice.style.height = `${notice.offsetHeight}px`
  notice.offsetHeight // apply that height before animating from it
  notice.classList.add('is-closing')
  notice.style.height = '0px'
  notice.addEventListener('transitionend', (event) => {
    if (event.propertyName === 'height') notice.remove()
  })
  setTimeout(() => notice.remove(), 600) // in case transitionend never fires
})

// With "Open automatically" on, the popup opens 1.5s after load, or once its
// image has loaded if that takes longer (up to 6s), so it never appears
// half-drawn. Not on top of another open dialog (the mobile menu).
const popup = document.getElementById('site-popup')
if (popup) {
  const image = popup.querySelector('img')
  if (image) image.loading = 'eager' // lazy images in a closed dialog never load
  if (popup.dataset.autoOpen !== 'false' && !isDismissed(popup)) {
    let imageReady = Promise.resolve()
    if (image && !image.complete) {
      imageReady = new Promise((resolve) => {
        image.addEventListener('load', resolve, { once: true })
        image.addEventListener('error', resolve, { once: true })
        setTimeout(resolve, 6000)
      })
    }
    const wait = new Promise((resolve) => setTimeout(resolve, 1500))
    Promise.all([imageReady, wait]).then(() => {
      if (!document.querySelector('dialog[open]')) popup.showModal()
    })
  }
  // A link to #site-popup (e.g. an Anchor link in the notice bar or in page
  // text) or an element with data-open-popup opens it, even if dismissed,
  // closing the mobile menu first if the link is in it.
  document.addEventListener('click', (event) => {
    const opener = event.target.closest('a[href$="#site-popup"], [data-open-popup]')
    if (!opener || popup.open) return
    const href = opener.getAttribute('href')
    if (href && !href.startsWith('#') && new URL(href, location.href).pathname !== location.pathname) return
    event.preventDefault()
    document.querySelector('dialog[open]')?.close()
    popup.classList.remove('is-closing')
    popup.showModal()
  })
  // Close button, its link button, a click on the backdrop (the dialog element
  // itself, since its content fills it) and Esc all fade it out first
  // (.is-closing in main.css), then call close(): CSS alone only animates a
  // dialog's closing in Chromium. The dismissal is saved at once, as the link
  // button may leave the page before the fade ends.
  let closeTimer
  const finishClose = () => {
    clearTimeout(closeTimer)
    popup.removeEventListener('transitionend', onTransitionEnd)
    popup.classList.remove('is-closing')
    if (popup.open) popup.close()
  }
  const onTransitionEnd = (event) => {
    if (event.target === popup && event.propertyName === 'opacity') finishClose()
  }
  const closePopup = () => {
    saveDismissed(popup)
    if (!popup.open || popup.classList.contains('is-closing')) return
    if (!motionOK()) return popup.close()
    popup.classList.add('is-closing')
    popup.addEventListener('transitionend', onTransitionEnd)
    closeTimer = setTimeout(finishClose, 500)
  }
  popup.addEventListener('cancel', (event) => {
    event.preventDefault()
    closePopup()
  })
  popup.addEventListener('click', (event) => {
    if (event.target === popup || event.target.closest('[data-dismiss-close]')) closePopup()
  })
  popup.addEventListener('close', () => saveDismissed(popup))
}

// Light/dark switch (site/plugins/theme/snippets/toggle.php, on when
// Site → Header → "Light/dark switch" is). theme/head.php already set
// <html data-theme> before the first paint; this flips it and remembers the
// choice under "theme-mode" in Local Storage (described in the Cookie
// Policy). Without a saved choice the page follows the system setting, live.
const root = document.documentElement
const themeToggles = document.querySelectorAll('[data-theme-toggle]')
const syncToggles = () => themeToggles.forEach((button) => button.setAttribute('aria-pressed', String(root.dataset.theme === 'dark')))
if (themeToggles.length) {
  syncToggles()
  themeToggles.forEach((button) => button.addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark'
    try { localStorage.setItem('theme-mode', root.dataset.theme) } catch {}
    syncToggles()
  }))
  window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (event) => {
    let saved = null
    try { saved = localStorage.getItem('theme-mode') } catch {}
    if (!saved && root.hasAttribute('data-dark-mode')) {
      root.dataset.theme = event.matches ? 'dark' : 'light'
      syncToggles()
    }
  })
}

// Sticky header (Site → Header → "Sticky header", <html data-header-sticky>):
// compact once the page has scrolled past the header's full height, measured
// from where it starts (#site-header-start, below the notice bar). main.css
// only applies .is-scrolled while sticky is on; it's cheap to keep in sync
// anyway, so the customizer can switch sticky on without a reload.
const siteHeader = document.getElementById('site-header')
const headerStart = document.getElementById('site-header-start')
if (siteHeader && headerStart) {
  let ticking = false
  const update = () => {
    ticking = false
    siteHeader.classList.toggle('is-scrolled', window.scrollY > headerStart.offsetTop + 108)
  }
  window.addEventListener('scroll', () => {
    if (!ticking) {
      ticking = true
      requestAnimationFrame(update)
    }
  }, { passive: true })
  update()
}
