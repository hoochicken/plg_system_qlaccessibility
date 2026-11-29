/**
 * @package        plg_system_qlaccessibility
 * @copyright      Copyright (C) 2026 ql.de All rights reserved.
 * @license        GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Accessibility toolbar – vanilla JS, no Bootstrap JS needed: the panel uses Bootstrap's offcanvas CSS
 * classes (show / showing / hiding) and is slid in and out here.
 * The visitor's choices are kept in localStorage ("qlaccessibility") and set as classes / CSS variables on <html>.
 * Loaded in <head> without defer: the stored settings are applied to <html> before the page is drawn (no flicker).
 */
;(() => {
  'use strict'

  const STORAGE_KEY = 'qlaccessibility'
  const TOGGLES = ['grayscale', 'invert', 'highlight-links', 'underline-links', 'big-cursor', 'ruler']
  const SPACING_MAX = 3
  const root = document.documentElement

  const options = Object.assign(
    { fontSize: { min: 70, max: 200, step: 10 }, readingSpeed: 1, contentSelector: '', duration: 300, closeOnOutsideClick: true, text: {} },
    (window.Joomla && Joomla.getOptions) ? Joomla.getOptions('plg_system_qlaccessibility', {}) : {},
  )

  // ---- settings ----

  const defaults = () => ({ fontSize: 100, spacing: 0, speed: options.readingSpeed, toggles: {} })

  const load = () => {
    try {
      return Object.assign(defaults(), JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}'))
    } catch (e) {
      return defaults()
    }
  }

  let settings = load()

  const save = () => {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(settings))
    } catch (e) {
      // private mode / storage full: settings only last for this page
    }
  }

  const clamp = (value, min, max) => Math.min(max, Math.max(min, value))

  /** settings → classes and variables on <html> (runs before the toolbar exists, see the end of the file) */
  const apply = () => {
    const fs = options.fontSize
    settings.fontSize = clamp(Number(settings.fontSize) || 100, fs.min, fs.max)
    settings.spacing = clamp(Number(settings.spacing) || 0, 0, SPACING_MAX)

    root.classList.toggle('qla-font-size', settings.fontSize !== 100)
    root.style.setProperty('--qla-font-scale', String(settings.fontSize / 100))
    root.classList.toggle('qla-spacing', settings.spacing > 0)
    root.style.setProperty('--qla-letter-spacing', (settings.spacing * 0.06) + 'em')
    root.style.setProperty('--qla-word-spacing', (settings.spacing * 0.12) + 'em')
    TOGGLES.forEach((name) => root.classList.toggle('qla-' + name, !!settings.toggles[name]))
  }

  apply()

  // ---- toolbar ----

  const init = () => {
    const toolbar = document.getElementById('qlaccessibility')
    if (!toolbar) {
      return
    }
    const toggle = toolbar.querySelector('.qla-toggle')
    const panel = toolbar.querySelector('.qla-panel')
    const ruler = document.querySelector('.qla-ruler')
    const q = (selector) => toolbar.querySelector(selector)

    // -- slide in / out --
    let timer = null
    const isOpen = () => panel.classList.contains('show')

    const open = () => {
      clearTimeout(timer)
      panel.classList.remove('hiding')
      panel.classList.add('showing')
      panel.getBoundingClientRect() // start position must be rendered before the transition starts
      panel.classList.add('show')
      toggle.setAttribute('aria-expanded', 'true')
      timer = setTimeout(() => {
        panel.classList.remove('showing')
        panel.focus({ preventScroll: true })
      }, options.duration)
    }

    const close = (focusToggle = true) => {
      if (!isOpen()) {
        return
      }
      clearTimeout(timer)
      panel.classList.add('hiding')
      toggle.setAttribute('aria-expanded', 'false')
      timer = setTimeout(() => panel.classList.remove('show', 'hiding'), options.duration)
      if (focusToggle) {
        toggle.focus({ preventScroll: true })
      }
    }

    toggle.addEventListener('click', () => (isOpen() ? close() : open()))
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && isOpen()) {
        close()
      }
    })
    if (options.closeOnOutsideClick) {
      document.addEventListener('click', (event) => {
        if (isOpen() && !toolbar.contains(event.target)) {
          close(false)
        }
      })
    }

    // -- show the current state in the panel --
    const render = () => {
      const fontValue = q('[data-qla-value="font-size"]')
      if (fontValue) {
        fontValue.textContent = settings.fontSize + ' %'
      }
      const spacingValue = q('[data-qla-value="spacing"]')
      if (spacingValue) {
        spacingValue.textContent = String(settings.spacing)
      }
      toolbar.querySelectorAll('[data-qla-toggle]').forEach((button) => {
        const on = !!settings.toggles[button.dataset.qlaToggle]
        button.setAttribute('aria-pressed', on ? 'true' : 'false')
        button.classList.toggle('active', on)
      })
      const speed = q('[data-qla-setting="speed"]')
      if (speed) {
        speed.value = String(settings.speed)
      }
      if (ruler) {
        ruler.hidden = !settings.toggles.ruler
      }
    }

    const change = (update) => {
      update()
      apply()
      save()
      render()
    }

    // -- reading ruler --
    const moveRuler = (y) => {
      if (ruler && !ruler.hidden) {
        ruler.style.top = (y - ruler.offsetHeight / 2) + 'px'
      }
    }
    document.addEventListener('mousemove', (event) => moveRuler(event.clientY), { passive: true })
    document.addEventListener('touchmove', (event) => event.touches[0] && moveRuler(event.touches[0].clientY), { passive: true })

    // -- read aloud --
    const speech = window.speechSynthesis
    const queue = []
    let run = 0 // callbacks of an older (cancelled) reading must not continue the current one
    let selection = ''
    const stopButton = q('[data-qla-action="stop"]')
    const selectionButton = q('[data-qla-action="read-selection"]')

    const lang = () => root.lang || navigator.language || 'de-DE'
    const voice = () => {
      const voices = speech ? speech.getVoices() : []
      const wanted = lang().toLowerCase()
      return voices.find((v) => v.lang.toLowerCase() === wanted)
        || voices.find((v) => v.lang.toLowerCase().startsWith(wanted.slice(0, 2)))
        || null
    }

    const unmark = () => document.querySelectorAll('.qla-reading').forEach((el) => el.classList.remove('qla-reading'))

    const stop = () => {
      run += 1
      queue.length = 0
      if (speech) {
        speech.cancel()
      }
      unmark()
      if (stopButton) {
        stopButton.disabled = true
      }
    }

    const speak = (text, element, next) => {
      const current = run
      const done = () => current === run && next()
      const utterance = new SpeechSynthesisUtterance(text)
      utterance.lang = lang()
      utterance.rate = Number(settings.speed) || 1
      const v = voice()
      if (v) {
        utterance.voice = v
      }
      utterance.onstart = () => {
        unmark()
        if (element) {
          element.classList.add('qla-reading')
          element.scrollIntoView({ block: 'center', behavior: 'smooth' })
        }
      }
      utterance.onend = done
      utterance.onerror = done
      speech.speak(utterance)
    }

    const readQueue = () => {
      const element = queue.shift()
      if (!element) {
        stop()
        return
      }
      speak(element.textContent.trim(), element, readQueue)
    }

    const readableElements = () => {
      let area = null
      if (options.contentSelector) {
        try {
          area = document.querySelector(options.contentSelector)
        } catch (e) {
          area = null
        }
      }
      area = area || document.querySelector('main, [role="main"], #content, .item-page, .com-content-article, .blog') || document.body
      const skip = 'nav, header, footer, aside, [aria-hidden="true"], .qla-root, script, style, noscript'
      return Array.from(area.querySelectorAll('h1, h2, h3, h4, h5, h6, p, li, dt, dd, th, td, figcaption, blockquote'))
        .filter((el) => !el.closest(skip))
        // nested matches (p inside li / blockquote) would be read twice
        .filter((el, i, all) => !all.some((other) => other !== el && other.contains(el)))
        .filter((el) => el.textContent.trim() !== '' && el.getClientRects().length > 0)
    }

    const canSpeak = () => {
      if (!speech) {
        window.alert(options.text.noSpeech || 'Speech output is not supported by this browser.')
      }
      return !!speech
    }

    const start = (elements, text = '') => {
      if (!canSpeak()) {
        return
      }
      stop()
      if (stopButton) {
        stopButton.disabled = false
      }
      if (text !== '') {
        speak(text, null, stop)
        return
      }
      queue.push(...elements)
      readQueue()
    }

    document.addEventListener('selectionchange', () => {
      const current = window.getSelection()
      const text = current ? current.toString().trim() : ''
      // clicking into the panel must not lose the selection that is to be read
      if (text !== '' && current.anchorNode && !toolbar.contains(current.anchorNode)) {
        selection = text
      } else if (text === '' && !(document.activeElement && toolbar.contains(document.activeElement))) {
        selection = ''
      }
      if (selectionButton) {
        selectionButton.disabled = selection === ''
      }
    })

    // -- buttons --
    const fs = options.fontSize
    const actions = {
      close: () => close(),
      'font-increase': () => change(() => { settings.fontSize += fs.step }),
      'font-decrease': () => change(() => { settings.fontSize -= fs.step }),
      'font-reset': () => change(() => { settings.fontSize = 100 }),
      'spacing-increase': () => change(() => { settings.spacing += 1 }),
      'spacing-decrease': () => change(() => { settings.spacing -= 1 }),
      'spacing-reset': () => change(() => { settings.spacing = 0 }),
      'read-page': () => start(readableElements()),
      'read-selection': () => selection !== '' && start([], selection),
      stop,
      'reset-all': () => {
        stop()
        change(() => { settings = defaults() })
      },
    }

    toolbar.addEventListener('click', (event) => {
      const button = event.target.closest('[data-qla-action], [data-qla-toggle]')
      if (!button || !toolbar.contains(button)) {
        return
      }
      if (button.dataset.qlaToggle) {
        const name = button.dataset.qlaToggle
        change(() => { settings.toggles[name] = !settings.toggles[name] })
      } else if (actions[button.dataset.qlaAction]) {
        actions[button.dataset.qlaAction]()
      }
    })

    const speedSelect = q('[data-qla-setting="speed"]')
    if (speedSelect) {
      speedSelect.addEventListener('change', () => change(() => { settings.speed = Number(speedSelect.value) || 1 }))
    }

    window.addEventListener('pagehide', stop)
    render()
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init)
  } else {
    init()
  }
})()
