const uuid = () => crypto.randomUUID()

export const cleanNote = (html) => {
    const doc = new DOMParser().parseFromString(html, 'text/html')
    doc.querySelectorAll('script,style,iframe,object,embed').forEach(n => n.remove())
    const walk = (node) => {
        if (node.nodeType === 3) return document.createTextNode(node.textContent)
        const tag = node.nodeName.toLowerCase()
        let out = document.createDocumentFragment()
        if (tag === 'i' || tag === 'em') out = document.createElement('em')
        if (tag === 'a') {
            const url = node.getAttribute('href') || ''
            if (/^https?:\/\//i.test(url)) {
                out = document.createElement('a')
                out.href = url
            }
        }
        node.childNodes.forEach(n => out.append(walk(n)))
        if (['p', 'div', 'br', 'li'].includes(tag)) out.append(document.createTextNode(' '))
        return out
    }
    const result = document.createElement('div')
    doc.body.childNodes.forEach(n => result.append(walk(n)))
    return result.innerHTML.trim()
}

// Word clipboard HTML: convert references before the generic paste cleaner removes IDs.
export const convertWordFootnotes = (html) => {
    const doc = new DOMParser().parseFromString(html, 'text/html')
    const refs = [...doc.querySelectorAll('a[href]')].filter(n => /#_ftn\d+$/i.test(n.getAttribute('href')))
    if (!refs.length) {
        if (doc.querySelector('[style*="mso-element:footnote"], [id^="_ftn"]')) throw new Error('Catatan Word tidak memiliki pasangan penanda. Tempel naskah beserta catatan kakinya.')
        return html
    }
    const used = new Set()
    for (const ref of refs) {
        const id = ref.getAttribute('href').split('#').pop()
        if (used.has(id)) throw new Error('Penanda Word ganda. Periksa catatan sebelum menempel.')
        const target = [...doc.querySelectorAll('[id],[name]')].find(n => n.id === id || n.getAttribute('name') === id)
        const body = target?.closest('div[style*="footnote"], div[id]') || target?.closest('p')
        if (!body || body.contains(ref)) throw new Error('Isi catatan Word tidak lengkap. Tempel naskah beserta catatan kakinya.')
        const copy = body.cloneNode(true)
        copy.querySelectorAll('a[href*="#_ftnref"], [name^="_ftn"], [id^="_ftn"]').forEach(n => n.remove())
        copy.querySelectorAll('span[style]').forEach(span => {
            if (span.style.fontStyle === 'italic') {
                const em = doc.createElement('em')
                em.append(...span.childNodes)
                span.replaceWith(em)
            }
        })
        const content = cleanNote(copy.innerHTML)
        if (!new DOMParser().parseFromString(content, 'text/html').body.textContent.replace(/[\s\u200b\ufeff]/gu, '')) throw new Error('Catatan Word kosong. Lengkapi sumber asli terlebih dahulu.')
        const marker = doc.createElement('sup')
        marker.setAttribute('data-footnote-id', uuid())
        marker.setAttribute('data-footnote-content', content)
        marker.textContent = String(used.size + 1)
        ref.replaceWith(marker)
        body.remove()
        used.add(id)
    }
    const leftovers = [...doc.querySelectorAll('a[name],a[id]')].some(n => /^_ftn\d+$/i.test(n.id || n.name))
    if (leftovers) throw new Error('Ada isi catatan Word tanpa penanda. Periksa naskah sebelum menempel.')
    return doc.body.innerHTML
}

export const registerFootnotes = (editor, root, sync) => {
    const list = document.createElement('section')
    list.setAttribute('aria-label', 'Daftar catatan kaki')
    list.style.cssText = 'padding:16px;max-height:280px;overflow:auto'
    root.append(list)
    let popover
    const close = () => { popover?.remove(); popover = null }
    const markers = () => editor.dom.select('sup[data-footnote-id]')
    const orphans = () => editor.dom.select('[data-footnote-orphan-id]')
    const jump = marker => {
        editor.focus()
        editor.selection.select(marker)
        editor.selection.scrollIntoView(marker)
    }
    const commit = () => {
        renumber()
        editor.dispatch('change')
        sync()
    }
    const remove = (marker) => {
        if (!window.confirm('Hapus penanda dan isi catatan kaki ini?')) return
        const id = marker.getAttribute('data-footnote-id') || marker.getAttribute('data-footnote-orphan-id')
        editor.undoManager.transact(() => {
            marker.remove()
            // The server checks this explicit deletion intent against this article's notes.
            // For newly inserted notes it is not needed.
            if (marker.hasAttribute('data-footnote-persisted')) {
                const tombstone = editor.getDoc().createElement('span')
                tombstone.setAttribute('data-footnote-deleted-id', id)
                tombstone.setAttribute('hidden', 'hidden')
                tombstone.textContent = '\u200b'
                editor.getBody().append(tombstone)
            }
        })
        close()
        commit()
    }
    const edit = (marker = null) => {
        close()
        const bookmark = editor.selection.getBookmark(2, true)
        popover = document.createElement('div')
        popover.setAttribute('role', 'dialog')
        popover.setAttribute('aria-label', marker ? 'Sunting catatan kaki' : 'Tambah catatan kaki')
        popover.style.cssText = 'position:fixed;z-index:100000;background:#fff;color:#182430;border:1px solid #94a3b8;box-shadow:0 6px 24px #0003;border-radius:12px;padding:16px;width:min(440px,calc(100vw - 24px));max-height:80vh;overflow:auto;left:50%;top:15%;transform:translateX(-50%)'
        const label = document.createElement('label')
        label.textContent = 'Isi catatan kaki (hanya cetak miring dan tautan)'
        const input = document.createElement('textarea')
        input.rows = 5
        input.style.cssText = 'display:block;width:100%;border:1px solid #64748b;color:#182430;background:#fff;padding:8px'
        input.value = marker?.getAttribute('data-footnote-content') ?? ''
        label.append(input)
        popover.append(label)
        const preview = document.createElement('div')
        preview.setAttribute('aria-label', 'Pratinjau catatan kaki')
        preview.style.cssText = 'margin-top:8px;padding:8px;border:1px solid #cbd5e1'
        const updatePreview = () => { preview.innerHTML = cleanNote(input.value) }
        input.addEventListener('input', updatePreview)
        updatePreview()
        popover.append(preview)
        const button = (title, action) => {
            const b = document.createElement('button')
            b.type = 'button'; b.textContent = title
            b.style.cssText = 'margin:8px 8px 0 0;padding:6px;border:1px solid #94a3b8;border-radius:4px'
            b.addEventListener('click', action)
            popover.append(b)
        }
        const wrap = (before, after) => {
            const start = input.selectionStart, end = input.selectionEnd
            input.setRangeText(before + input.value.slice(start, end) + after, start, end, 'select')
            updatePreview()
            input.focus()
        }
        button('Cetak miring', () => wrap('<em>', '</em>'))
        button('Tautan', () => {
            const url = window.prompt('URL lengkap https://')
            if (!url) return
            if (!/^https?:\/\//i.test(url)) return window.alert('Gunakan URL http atau https.')
            wrap('<a href="' + editor.dom.encode(url) + '">', '</a>')
        })
        button('Simpan', () => {
            const content = cleanNote(input.value)
            if (!new DOMParser().parseFromString(content, 'text/html').body.textContent.replace(/[\s\u200b\ufeff]/gu, '')) return window.alert('Isi catatan kaki tidak boleh kosong.')
            editor.undoManager.transact(() => {
                if (marker) {
                    marker.setAttribute('data-footnote-content', content)
                } else {
                    editor.selection.moveToBookmark(bookmark)
                    const selected = editor.dom.getParent(editor.selection.getNode(), 'sup[data-footnote-id]')
                    if (selected) { editor.selection.select(selected); editor.selection.collapse(false) }
                    editor.insertContent('<sup data-footnote-id="' + uuid() + '" data-footnote-content="' + editor.dom.encode(content) + '">1</sup>')
                }
            })
            close()
            commit()
            editor.focus()
        })
        if (marker) button('Hapus', () => remove(marker))
        button('Batal', () => { close(); editor.focus() })
        popover.addEventListener('keydown', e => {
            if (e.key === 'Escape') { e.preventDefault(); close(); editor.focus() }
            if (e.key === 'Tab') {
                const items = [...popover.querySelectorAll('textarea,button')]
                if (e.shiftKey && document.activeElement === items[0]) { e.preventDefault(); items.at(-1).focus() }
                else if (!e.shiftKey && document.activeElement === items.at(-1)) { e.preventDefault(); items[0].focus() }
            }
        })
        root.append(popover)
        input.focus()
    }
    const renumber = () => {
        list.replaceChildren()
        const heading = document.createElement('h3')
        heading.textContent = 'Catatan kaki — Ctrl+Alt+F untuk menambah'
        list.append(heading)
        const items = document.createElement('ol')
        items.style.cssText = 'list-style:none;margin:0;padding:0'
        markers().forEach((marker, index) => {
            marker.textContent = String(index + 1)
            marker.setAttribute('data-footnote-number', String(index + 1))
            marker.className = 'edulaw-footnote-ref'
            const row = document.createElement('li'), go = document.createElement('button')
            go.type = 'button'
            go.textContent = (index + 1) + '. ' + (new DOMParser().parseFromString(marker.getAttribute('data-footnote-content') || '', 'text/html').body.textContent || '(belum ada isi)')
            go.style.cssText = 'text-align:left;text-decoration:underline;padding:6px'
            go.addEventListener('click', () => { jump(marker); edit(marker) })
            row.append(go); items.append(row)
        })
        list.append(items)
        orphans().forEach(orphan => {
            const row = document.createElement('div')
            row.textContent = 'Isi tanpa penanda: ' + new DOMParser().parseFromString(orphan.getAttribute('data-footnote-content') || '', 'text/html').body.textContent
            const restore = document.createElement('button')
            restore.type = 'button'; restore.textContent = 'Pulihkan penanda di posisi kursor'
            restore.addEventListener('click', () => {
                editor.focus()
                editor.undoManager.transact(() => {
                    const id = orphan.getAttribute('data-footnote-orphan-id'), content = orphan.getAttribute('data-footnote-content')
                    editor.insertContent('<sup data-footnote-persisted="true" data-footnote-id="' + id + '" data-footnote-content="' + editor.dom.encode(content) + '">1</sup>')
                    orphan.remove()
                })
                commit()
            })
            const del = document.createElement('button')
            del.type = 'button'; del.textContent = 'Hapus catatan ini'
            del.addEventListener('click', () => remove(orphan))
            row.append(restore, del); list.append(row)
        })
    }
    editor.on('init', () => {
        renumber()
    })
    editor.ui.registry.addButton('footnote', { text: 'Catatan kaki', tooltip: 'Tambah catatan kaki (Ctrl+Alt+F)', onAction: () => edit() })
    editor.addShortcut('ctrl+alt+f', 'Tambah catatan kaki', () => edit())
    editor.on('click', e => {
        const marker = e.target.closest?.('sup[data-footnote-id]')
        if (marker) { e.preventDefault(); jump(marker); edit(marker) }
    })
    editor.on('SetContent input change Undo Redo PastePostProcess', renumber)
    editor.on('remove', () => { close(); list.remove() })
}
