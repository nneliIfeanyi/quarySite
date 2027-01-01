(function () {
  const toastContainer = () => {
    let container = document.querySelector('.portal-toast-container')

    if (!container) {
      container = document.createElement('div')
      container.className = 'portal-toast-container'
      container.setAttribute('aria-live', 'polite')
      container.setAttribute('aria-atomic', 'false')
      document.body.appendChild(container)
    }

    return container
  }

  const showToast = (alert) => {
    const tone = ['success', 'danger', 'warning', 'info'].find((name) =>
      alert.classList.contains(`alert-${name}`)
    ) || 'info'
    const message = alert.textContent.trim()
    if (!message) return

    const toast = document.createElement('div')
    toast.className = `toast portal-toast text-bg-${tone} border-0`
    toast.setAttribute('role', tone === 'danger' ? 'alert' : 'status')
    toast.setAttribute('aria-live', tone === 'danger' ? 'assertive' : 'polite')
    toast.setAttribute('aria-atomic', 'true')

    const row = document.createElement('div')
    row.className = 'd-flex align-items-center'

    const body = document.createElement('div')
    body.className = 'toast-body'
    body.textContent = message

    const close = document.createElement('button')
    close.type = 'button'
    close.className = `btn-close${tone === 'warning' || tone === 'info' ? '' : ' btn-close-white'} me-2 m-auto`
    close.setAttribute('data-bs-dismiss', 'toast')
    close.setAttribute('aria-label', 'Close notification')

    row.append(body, close)
    toast.appendChild(row)
    toastContainer().appendChild(toast)
    alert.remove()

    if (window.bootstrap && window.bootstrap.Toast) {
      const instance = new window.bootstrap.Toast(toast, { autohide: true, delay: tone === 'danger' ? 8000 : 5500 })
      toast.addEventListener('hidden.bs.toast', () => toast.remove(), { once: true })
      instance.show()
      return
    }

    close.addEventListener('click', () => toast.remove())
    toast.classList.add('show')
    window.setTimeout(() => toast.remove(), tone === 'danger' ? 8000 : 5500)
  }

  const setButtonLoading = (button) => {
    if (button.dataset.uiLoading === 'true') return

    const label = button.dataset.loadingLabel || 'Please wait…'
    button.dataset.uiLoading = 'true'
    button.setAttribute('aria-disabled', 'true')
    button.classList.add('is-loading')

    if (button instanceof HTMLInputElement) {
      button.dataset.uiOriginalValue = button.value
      button.value = label
      return
    }

    button.dataset.uiOriginalHtml = button.innerHTML
    const spinner = document.createElement('span')
    spinner.className = 'ui-button-spinner'
    spinner.setAttribute('aria-hidden', 'true')
    const text = document.createElement('span')
    text.textContent = label
    button.replaceChildren(spinner, text)
  }

  const resetButtonLoading = (button) => {
    if (button instanceof HTMLInputElement) {
      button.value = button.dataset.uiOriginalValue || button.value
      delete button.dataset.uiOriginalValue
    } else if (button.dataset.uiOriginalHtml !== undefined) {
      button.innerHTML = button.dataset.uiOriginalHtml
      delete button.dataset.uiOriginalHtml
    }

    delete button.dataset.uiLoading
    button.removeAttribute('aria-disabled')
    button.classList.remove('is-loading')
  }

  const resetFormLoading = (form, button) => {
    resetButtonLoading(button)
    delete form.dataset.uiSubmitting
    form.removeAttribute('aria-busy')
  }

  const resetLoadingButtons = () => {
    document.querySelectorAll('[data-ui-loading="true"]').forEach((button) => {
      resetButtonLoading(button)
    })

    document.querySelectorAll('form[aria-busy="true"]').forEach((form) => {
      delete form.dataset.uiSubmitting
      form.removeAttribute('aria-busy')
    })
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toast="true"]').forEach(showToast)
  })

  document.addEventListener('submit', (event) => {
    const form = event.target
    if (!(form instanceof HTMLFormElement)) return

    if (event.defaultPrevented || !form.checkValidity()) return
    if (form.dataset.uiSubmitting === 'true') {
      event.preventDefault()
      return
    }

    const button = event.submitter instanceof HTMLElement
      ? event.submitter
      : form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]')
    if (!button) return

    form.dataset.uiSubmitting = 'true'
    form.setAttribute('aria-busy', 'true')
    setButtonLoading(button)

    const resetAfter = Number(button.dataset.loadingResetAfter)
    if (resetAfter > 0) {
      window.setTimeout(() => resetFormLoading(form, button), resetAfter)
    }
  })

  document.addEventListener('click', (event) => {
    const link = event.target instanceof Element ? event.target.closest('a[data-loading-label]') : null
    if (
      !link
      || event.defaultPrevented
      || event.button !== 0
      || event.metaKey
      || event.ctrlKey
      || event.shiftKey
      || event.altKey
      || link.target
      || link.hasAttribute('download')
      || link.dataset.uiLoading === 'true'
    ) return

    setButtonLoading(link)
    const resetAfter = Number(link.dataset.loadingResetAfter) || 8000
    window.setTimeout(() => resetButtonLoading(link), resetAfter)
  })

  window.addEventListener('pageshow', resetLoadingButtons)
})()
