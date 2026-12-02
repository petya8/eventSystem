// Shows the already booked intervals for the selected room/desk and date
// so the user can pick a free slot before submitting.
(function () {
  const box = document.querySelector('[data-busy-list]')
  if (!box) return

  const type = box.dataset.type
  const resourceEl = document.querySelector(box.dataset.resource)
  const dateEl = document.querySelector(box.dataset.date)
  const startEl = document.querySelector(box.dataset.start)
  const endEl = document.querySelector(box.dataset.end)

  let busy = []

  function overlaps() {
    if (!startEl.value || !endEl.value) return null
    return busy.find(b => b.start < endEl.value && b.end > startEl.value) || null
  }

  function render() {
    box.innerHTML = ''
    if (!resourceEl.value || !dateEl.value) return

    const title = document.createElement('strong')
    title.textContent = busy.length ? 'Already booked on this day:' : 'Free for the whole day.'
    box.appendChild(title)

    if (busy.length) {
      const ul = document.createElement('ul')
      for (const b of busy) {
        const li = document.createElement('li')
        li.textContent = `${b.start}–${b.end} · ${b.label}`
        ul.appendChild(li)
      }
      box.appendChild(ul)
    }

    const conflict = overlaps()
    if (conflict) {
      const p = document.createElement('p')
      p.className = 'error'
      p.textContent = `Your selected time overlaps with ${conflict.start}–${conflict.end}.`
      box.appendChild(p)
    }
  }

  function load() {
    if (!resourceEl.value || !dateEl.value) {
      busy = []
      render()
      return
    }
    const url = `api/workspace_schedule.php?type=${type}&id=${encodeURIComponent(resourceEl.value)}&date=${encodeURIComponent(dateEl.value)}`
    fetch(url).then(r => r.json()).then(data => {
      busy = data
      render()
    }).catch(() => { busy = []; render() })
  }

  resourceEl.addEventListener('change', load)
  dateEl.addEventListener('change', load)
  startEl.addEventListener('change', render)
  endEl.addEventListener('change', render)
  load()
})()

