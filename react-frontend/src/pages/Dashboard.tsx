import { useEffect, useState, useCallback, useRef } from 'react'
import type { FormEvent } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import {
  Plus, Search, Upload, Trash2, Pencil, ChevronLeft, ChevronRight,
  ChevronUp, ChevronDown, X, RefreshCw, Key, Phone, Mail,
  MessageCircle, Copy, CheckCheck, GripVertical,
} from 'lucide-react'
import toast from 'react-hot-toast'
import type { Customer, PipelineCounts as PipelineCountsType } from '../api/client'
import {
  getCustomers, addCustomer, editCustomer, moveToTrash,
  bulkImportCsv, getPipelineCounts, changeCredentials,
  updateCustomerField, saveFollowup,
} from '../api/client'
import {
  InlineCell,
  type InlineCellProps,
  type EditCell,
  LEAD_STATUSES,
  INTAKE_SOURCES,
  INDEXING_TYPES,
  COUNTRIES,
} from '../components/InlineCell'

// ─── Constants ────────────────────────────────────────────────────────────────

// LEAD_STATUSES, INTAKE_SOURCES, INDEXING_TYPES, COUNTRIES imported from InlineCell

const STATUS_STYLE: Record<string, { bg: string; text: string }> = {
  'New Lead':      { bg: 'bg-blue-50',    text: 'text-blue-700' },
  'Qualified':     { bg: 'bg-emerald-50', text: 'text-emerald-700' },
  'Hot Lead':      { bg: 'bg-red-50',     text: 'text-red-700' },
  'Pressure Sell': { bg: 'bg-orange-50',  text: 'text-orange-700' },

  'Cold Lead':     { bg: 'bg-slate-100',  text: 'text-slate-600' },
  'Converted':     { bg: 'bg-green-50',   text: 'text-green-700' },
  'Lost':          { bg: 'bg-rose-50',    text: 'text-rose-700' },
}

const PRIORITY_STYLE: Record<string, string> = {
  High:   'bg-red-100 text-red-700 border-red-200',
  Medium: 'bg-amber-100 text-amber-700 border-amber-200',
  Low:    'bg-green-100 text-green-700 border-green-200',
}

const FU_STYLE: Record<string, string> = {
  pending:   'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200',
  sent:      'bg-amber-100 text-amber-700 border-amber-300 hover:bg-amber-200',
  responded: 'bg-green-100 text-green-700 border-green-300 hover:bg-green-200',
}

const FU_CYCLE: Record<string, 'pending' | 'sent' | 'responded'> = {
  pending: 'sent', sent: 'responded', responded: 'pending',
}



// ─── Types ────────────────────────────────────────────────────────────────────

// EditCell imported from InlineCell component

interface FormState {
  customer_id: string; first_name: string; last_name: string; email: string
  phone: string; country: string; subject: string; indexing: string
  customIndexing: string; intake: string; intake_month: string
  lead_status: string; priority: string; notes: string
}

const BLANK_FORM: FormState = {
  customer_id: '', first_name: '', last_name: '', email: '',
  phone: '', country: 'Philippines', subject: '', indexing: '',
  customIndexing: '', intake: 'Website Form', intake_month: '',
  lead_status: 'New Lead', priority: 'Medium', notes: '',
}

// ─── Helpers ──────────────────────────────────────────────────────────────────

function fmtDate(d: string | null | undefined) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: '2-digit' })
}

function fmtMonth(m: string | null | undefined) {
  if (!m) return '—'
  const parts = m.split('-')
  if (parts.length === 2) {
    const date = new Date(`${parts[0]}-${parts[1]}-01`)
    return date.toLocaleDateString('en-GB', { month: 'short', year: 'numeric' })
  }
  return m
}

// InlineCell is imported from ../components/InlineCell

// ─── Component ────────────────────────────────────────────────────────────────

export default function Dashboard() {
  const [customers, setCustomers]     = useState<Customer[]>([])
  const [totalCount, setTotalCount]   = useState(0)
  const [startEntry, setStartEntry]   = useState(0)
  const [endEntry, setEndEntry]       = useState(0)
  const [totalPages, setTotalPages]   = useState(0)
  const [page, setPage]               = useState(1)
  const [search, setSearch]           = useState('')
  const [sortKey, setSortKey]         = useState<'date' | 'customer_id' | 'name'>('date')
  const [sortDir, setSortDir]         = useState<'asc' | 'desc'>('desc')
  const [loading, setLoading]         = useState(true)
  const [pipeline, setPipeline]       = useState<PipelineCountsType>({} as PipelineCountsType)
  const [selectedStatuses, setSelectedStatuses] = useState<Set<string>>(new Set())
  const [goToPage, setGoToPage]       = useState('')

  const [editCell, setEditCell]       = useState<EditCell | null>(null)
  const [savingCell, setSavingCell]   = useState(false)
  const [fuSaving, setFuSaving]       = useState<string | null>(null)

  const [modalOpen, setModalOpen]     = useState(false)
  const [editingCustomer, setEditingCustomer] = useState<Customer | null>(null)
  const [formData, setFormData]       = useState<FormState>({ ...BLANK_FORM })
  const [saving, setSaving]           = useState(false)

  const [importOpen, setImportOpen]   = useState(false)
  const [csvFile, setCsvFile]         = useState<File | null>(null)
  const [importing, setImporting]     = useState(false)

  const [credsOpen, setCredsOpen]     = useState(false)
  const [currPw, setCurrPw]           = useState('')
  const [newUser, setNewUser]         = useState('')
  const [newPw, setNewPw]             = useState('')
  const [savingCreds, setSavingCreds] = useState(false)

  const [copied, setCopied]           = useState<string | null>(null)

  const [draggedCustomerId, setDraggedCustomerId] = useState<string | null>(null)
  const [dragOverStage, setDragOverStage]         = useState<string | null>(null)

  const tableBodyRef = useRef<HTMLTableSectionElement>(null)
  const dragGhostRef = useRef<HTMLDivElement>(null)

  // ── Load ────────────────────────────────────────────────────────────────────

  const load = useCallback(async () => {
    setLoading(true)
    try {
      const res = await getCustomers({
        page, search, sort_by: sortKey as never, order: sortDir,
        statuses: selectedStatuses.size > 0 ? [...selectedStatuses] : undefined,
      })
      const d = res.data
      setCustomers(d?.customers ?? [])
      setTotalCount(d?.total_count ?? 0)
      setStartEntry(d?.start_entry ?? 0)
      setEndEntry(d?.end_entry ?? 0)
      setTotalPages(d?.total_pages ?? 0)
    } catch { toast.error('Failed to load customers') }
    finally { setLoading(false) }
  }, [page, search, sortKey, sortDir, selectedStatuses])

  useEffect(() => { load() }, [load])

  const loadPipeline = useCallback(() => {
    getPipelineCounts().then(r => setPipeline(r.data?.counts ?? {} as never)).catch(() => {})
  }, [])

  useEffect(() => { loadPipeline() }, [loadPipeline])

  // ── Sort ────────────────────────────────────────────────────────────────────

  function toggleSort(key: typeof sortKey) {
    if (sortKey === key) setSortDir(d => d === 'asc' ? 'desc' : 'asc')
    else { setSortKey(key); setSortDir('asc') }
  }

  function SortIcon({ col }: { col: string }) {
    if (sortKey !== col) return <ChevronUp size={11} className="opacity-25" />
    return sortDir === 'asc' ? <ChevronUp size={11} /> : <ChevronDown size={11} />
  }

  // ── Copy ────────────────────────────────────────────────────────────────────

  function copyText(text: string, key: string) {
    navigator.clipboard.writeText(text).then(() => {
      setCopied(key); setTimeout(() => setCopied(null), 1800)
    })
  }

  // ── Inline Edit ─────────────────────────────────────────────────────────────

  function startEdit(customerId: string, field: string, raw: string) {
    if (savingCell) return
    setEditCell({ customerId, field, value: raw })
  }

  async function commitEdit() {
    if (!editCell) return
    setSavingCell(true)
    try {
      const res = await updateCustomerField(editCell.customerId, editCell.field, editCell.value)
      if (res.data?.success) {
        toast.success('Saved')
        setCustomers(prev => prev.map(c => {
          if (c.customer_id !== editCell.customerId) return c
          if (editCell.field === 'phone') return { ...c, phone: editCell.value }
          if (editCell.field === 'email') return { ...c, email: editCell.value }
          if (editCell.field === 'country') return { ...c, country: editCell.value }
          if (editCell.field === 'lead_status') return { ...c, lead_status: editCell.value }
          if (editCell.field === 'full_name') {
            const parts = editCell.value.trim().split(' ')
            return { ...c, first_name: parts[0] ?? '', last_name: parts.slice(1).join(' ') }
          }
          const proj = c.projects?.[0] ? { ...c.projects[0], [editCell.field]: editCell.value } : { [editCell.field]: editCell.value }
          return { ...c, projects: [proj as never, ...(c.projects ?? []).slice(1)] }
        }))
        setEditCell(null)
      } else toast.error(res.data?.message ?? 'Save failed')
    } catch { toast.error('Error saving') }
    finally { setSavingCell(false) }
  }

  async function commitEditValue(value: string) {
    if (!editCell) return
    setSavingCell(true)
    const ec = editCell
    try {
      const res = await updateCustomerField(ec.customerId, ec.field, value)
      if (res.data?.success) {
        toast.success('Saved')
        setCustomers(prev => prev.map(c => {
          if (c.customer_id !== ec.customerId) return c
          if (ec.field === 'phone') return { ...c, phone: value }
          if (ec.field === 'email') return { ...c, email: value }
          if (ec.field === 'country') return { ...c, country: value }
          if (ec.field === 'lead_status') return { ...c, lead_status: value }
          if (ec.field === 'full_name') {
            const parts = value.trim().split(' ')
            return { ...c, first_name: parts[0] ?? '', last_name: parts.slice(1).join(' ') }
          }
          const proj = c.projects?.[0] ? { ...c.projects[0], [ec.field]: value } : { [ec.field]: value }
          return { ...c, projects: [proj as never, ...(c.projects ?? []).slice(1)] }
        }))
        setEditCell(null)
      } else toast.error(res.data?.message ?? 'Save failed')
    } catch { toast.error('Error saving') }
    finally { setSavingCell(false) }
  }

  function cancelEdit() { setEditCell(null) }

  // ── Drag-to-pipeline ────────────────────────────────────────────────────────

  function handleDragEnd() {
    setDraggedCustomerId(null)
    setDragOverStage(null)
  }

  // Native dragstart listener — lets us use setDragImage for a custom ghost
  useEffect(() => {
    const tbody = tableBodyRef.current
    if (!tbody) return
    function onNativeDragStart(e: DragEvent) {
      const tr = (e.target as HTMLElement).closest('[data-customer-id]') as HTMLElement | null
      if (!tr || !e.dataTransfer) return
      const cid   = tr.getAttribute('data-customer-id') ?? ''
      const cname = tr.getAttribute('data-customer-name') ?? ''
      setDraggedCustomerId(cid)
      const ghost = dragGhostRef.current
      if (ghost) {
        const idEl   = ghost.querySelector<HTMLElement>('[data-ghost-id]')
        const nameEl = ghost.querySelector<HTMLElement>('[data-ghost-name]')
        if (idEl)   idEl.textContent   = cid
        if (nameEl) nameEl.textContent = cname
        e.dataTransfer.setDragImage(ghost, ghost.offsetWidth / 2, 24)
      }
      e.dataTransfer.effectAllowed = 'move'
    }
    tbody.addEventListener('dragstart', onNativeDragStart)
    return () => tbody.removeEventListener('dragstart', onNativeDragStart)
  }, [])

  function handleStageDrop(e: React.DragEvent<HTMLElement>, stage: string) {
    e.preventDefault()
    if (draggedCustomerId) {
      handleStatusChange(draggedCustomerId, stage)
      toast.success(`Moved to "${stage}"`)
    }
    setDraggedCustomerId(null)
    setDragOverStage(null)
  }

  function onEditKeyDown(e: React.KeyboardEvent) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); commitEdit() }
    if (e.key === 'Escape') cancelEdit()
  }

  // ── Status change ───────────────────────────────────────────────────────────

  async function handleStatusChange(customerId: string, newStatus: string) {
    const oldStatus = customers.find(c => c.customer_id === customerId)?.lead_status
    setCustomers(prev => prev.map(c => c.customer_id === customerId ? { ...c, lead_status: newStatus } : c))
    // Optimistically update pipeline counts immediately
    if (oldStatus && oldStatus !== newStatus) {
      setPipeline(prev => ({
        ...prev,
        [oldStatus]: Math.max(0, ((prev as Record<string,number>)[oldStatus] ?? 0) - 1),
        [newStatus]: ((prev as Record<string,number>)[newStatus] ?? 0) + 1,
      } as PipelineCountsType))
    }
    try {
      await updateCustomerField(customerId, 'lead_status', newStatus)
      loadPipeline()
    }
    catch { toast.error('Status update failed'); load(); loadPipeline() }
  }

  // ── Follow-up ────────────────────────────────────────────────────────────────

  async function toggleFollowup(customerId: string, day: number, current: string) {
    const key = `${customerId}:${day}`
    if (fuSaving === key) return
    const next = FU_CYCLE[current] ?? 'sent'
    setFuSaving(key)
    setCustomers(prev => prev.map(c =>
      c.customer_id !== customerId ? c : { ...c, followups: { ...c.followups, [day]: next } }
    ))
    try { await saveFollowup({ customer_id: customerId, day, status: next }) }
    catch { toast.error('Follow-up save failed'); load() }
    finally { setFuSaving(null) }
  }

  // ── Add / Edit modal ─────────────────────────────────────────────────────────

  function openAdd() {
    setEditingCustomer(null)
    setFormData({ ...BLANK_FORM })
    setModalOpen(true)
  }

  function openEdit(c: Customer) {
    const p = c.projects?.[0]
    setEditingCustomer(c)
    setFormData({
      customer_id:   c.customer_id,
      first_name:    c.first_name,
      last_name:     c.last_name,
      email:         c.email ?? '',
      phone:         c.phone ?? '',
      country:       c.country ?? 'Philippines',
      subject:       p?.project_name ?? '',
      indexing:      p?.indexing_type ?? '',
      customIndexing:'',
      intake:        p?.intake_source ?? 'Website Form',
      intake_month:  p?.intake_month ?? '',
      lead_status:   c.lead_status,
      priority:      p?.priority_level ?? 'Medium',
      notes:         p?.project_description ?? '',
    })
    setModalOpen(true)
  }

  async function handleSave(e: FormEvent) {
    e.preventDefault()
    setSaving(true)
    try {
      const indexingFinal = formData.indexing === 'Others' ? formData.customIndexing : formData.indexing
      const countryFinal  = formData.country  === 'Other'  ? '' : formData.country
      const payload = {
        firstName: formData.first_name, lastName: formData.last_name,
        email: formData.email, phone: formData.phone,
        country: countryFinal, subject: formData.subject,
        indexing: indexingFinal, intake: formData.intake,
        intakeMonth: formData.intake_month, leadStatus: formData.lead_status,
        priority: formData.priority, notes: formData.notes,
      }
      const res = editingCustomer
        ? await editCustomer({ ...payload, customer_id: editingCustomer.customer_id, project_id: editingCustomer.projects?.[0]?.project_id })
        : await addCustomer(payload)
      if (res.data?.success) {
        toast.success(editingCustomer ? 'Customer updated!' : 'Customer added!')
        setModalOpen(false); load()
      } else toast.error(res.data?.message ?? 'Save failed')
    } catch { toast.error('Error') }
    finally { setSaving(false) }
  }

  // ── Trash ────────────────────────────────────────────────────────────────────

  async function handleTrash(c: Customer) {
    const name = `${c.first_name} ${c.last_name}`.trim() || c.customer_id
    if (!confirm(`Move "${name}" to trash?`)) return
    try {
      const res = await moveToTrash(c.customer_id)
      if (res.data?.success) { toast.success('Moved to trash'); load() }
      else toast.error('Failed')
    } catch { toast.error('Error') }
  }

  // ── Bulk Import ────────────────────────────────────────────────────────────

  async function handleImport(e: FormEvent) {
    e.preventDefault()
    if (!csvFile) { toast.error('Select a CSV file'); return }
    setImporting(true)
    try {
      const fd = new FormData(); fd.append('csv_file', csvFile)
      const res = await bulkImportCsv(fd)
      if (res.data?.success) {
        toast.success(`Imported ${res.data.imported} · Skipped ${res.data.skipped}`)
        setImportOpen(false); setCsvFile(null); load()
      } else toast.error(res.data?.message ?? 'Import failed')
    } catch { toast.error('Import error') }
    finally { setImporting(false) }
  }

  // ── Credentials ────────────────────────────────────────────────────────────

  async function handleSaveCreds(e: FormEvent) {
    e.preventDefault()
    setSavingCreds(true)
    try {
      const res = await changeCredentials(currPw, newUser, newPw)
      if (res.data?.success) {
        toast.success('Credentials updated!')
        setCredsOpen(false); setCurrPw(''); setNewUser(''); setNewPw('')
      } else toast.error(res.data?.message ?? 'Failed')
    } catch { toast.error('Error') }
    finally { setSavingCreds(false) }
  }

  // ── Pagination ─────────────────────────────────────────────────────────────

  function goTo(p: number) { setPage(Math.max(1, Math.min(p, totalPages))) }

  function handleGoToPage(e: React.KeyboardEvent<HTMLInputElement>) {
    if (e.key === 'Enter') {
      const n = parseInt(goToPage)
      if (n >= 1 && n <= totalPages) { goTo(n); setGoToPage('') }
      else toast.error(`Page must be 1–${totalPages}`)
    }
  }

  function pageButtons() {
    const delta = 2, range: number[] = []
    const s = Math.max(1, page - delta), end = Math.min(totalPages, page + delta)
    for (let i = s; i <= end; i++) range.push(i)
    return range
  }

  // ── InlineCell shared props ─────────────────────────────────────────────────

  const inlineProps: Omit<InlineCellProps, 'customerId' | 'field' | 'display' | 'raw' | 'multiline'> = {
    editCell,
    savingCell,
    onStartEdit: startEdit,
    onValueChange: (value: string) => setEditCell(c => c ? { ...c, value } : c),
    onKeyDown: onEditKeyDown,
    onCommit: commitEdit,
    onCommitValue: commitEditValue,
    onCancel: cancelEdit,
  }

  // ─── RENDER ────────────────────────────────────────────────────────────────

  return (
    <div className="p-6 lg:p-8 min-h-screen bg-[#f7f7fb] dark:bg-[#09090b] transition-colors">

      {/* Header */}
      <motion.div initial={{ opacity: 0, y: -12 }} animate={{ opacity: 1, y: 0 }}
        className="flex flex-wrap justify-between items-center gap-4 mb-7">
        <div>
          <h1 className="text-2xl font-bold text-slate-800 dark:text-zinc-100 tracking-tight">Dashboard</h1>
          <p className="text-sm text-slate-500 dark:text-zinc-400 mt-1">Manage your customer leads</p>
        </div>
        <button onClick={() => setCredsOpen(true)}
          className="flex items-center gap-2 px-4 py-2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 hover:bg-slate-50 dark:hover:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-sm font-medium rounded-xl shadow-sm transition">
          <Key size={15} /> Change Credentials
        </button>
      </motion.div>

      {/* Stats bar */}
      {Object.keys(pipeline).length > 0 && (
        <motion.div initial={{ opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.05 }}
          className="mb-7">
          <div className="grid grid-cols-4 md:grid-cols-8 gap-3">
            {LEAD_STATUSES.map(label => {
              const s = STATUS_STYLE[label] ?? { bg: 'bg-slate-100', text: 'text-slate-600' }
              const isSelected = selectedStatuses.has(label)
              return (
                <button key={label} type="button"
                  onClick={() => {
                    setSelectedStatuses(prev => {
                      const next = new Set(prev)
                      if (next.has(label)) next.delete(label)
                      else next.add(label)
                      return next
                    })
                    setPage(1)
                  }}
                  className={`${s.bg} dark:bg-zinc-900/80 rounded-2xl p-4 text-center border transition-all cursor-pointer hover:shadow-md active:scale-95
                    ${isSelected
                      ? `ring-2 ring-offset-1 ring-current border-current shadow-md scale-[1.03] ${s.text}`
                      : 'border-white dark:border-zinc-800 shadow-sm opacity-80 hover:opacity-100'
                    }`}>
                  <div className={`text-2xl font-bold ${s.text}`}>{(pipeline as Record<string,number>)[label] ?? 0}</div>
                  <div className={`text-xs font-semibold ${s.text} leading-tight mt-1`}>{label}</div>
                  {isSelected && <div className={`mt-1.5 text-[10px] font-bold uppercase tracking-wide ${s.text}`}>✓ filtered</div>}
                </button>
              )
            })}
          </div>
          {selectedStatuses.size > 0 && (
            <div className="mt-2 flex items-center gap-2">
              <span className="text-xs text-slate-500 dark:text-zinc-400">
                Filtering by: {[...selectedStatuses].join(', ')}
              </span>
              <button onClick={() => { setSelectedStatuses(new Set()); setPage(1) }}
                className="flex items-center gap-1 text-xs text-slate-400 hover:text-rose-500 dark:hover:text-rose-400 transition">
                <X size={12} /> Clear filter
              </button>
            </div>
          )}
        </motion.div>
      )}

      {/* Table card */}
      <motion.div initial={{ opacity: 0, y: 16 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }}
        className="bg-white dark:bg-[#111114] rounded-2xl border border-slate-200 dark:border-zinc-800 shadow-md overflow-hidden">

        {/* Toolbar */}
        <div className="flex flex-wrap items-center gap-3 px-5 py-4 border-b border-slate-100 dark:border-zinc-800 bg-slate-50/60 dark:bg-[#18181b]">
          <div className="relative flex-1 min-w-[200px] max-w-sm">
            <Search size={15} className="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none" />
            <input type="text" value={search} placeholder="Search leads…"
              onChange={e => { setSearch(e.target.value); setPage(1) }}
              className="w-full pl-10 pr-4 py-2.5 border border-slate-200 dark:border-zinc-700 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 dark:placeholder-zinc-500 transition" />
          </div>
          <span className="text-sm text-slate-500 dark:text-zinc-400 whitespace-nowrap font-medium">
            {loading ? '…' : totalCount > 0 ? `${startEntry}–${endEntry} of ${totalCount}` : '0 leads'}
          </span>
          <button onClick={load} title="Refresh"
            className="p-2 text-slate-400 dark:text-zinc-500 hover:text-slate-700 dark:hover:text-zinc-200 hover:bg-slate-100 dark:hover:bg-zinc-800 rounded-xl transition">
            <RefreshCw size={15} />
          </button>
          <div className="flex-1" />
          <button onClick={() => setImportOpen(true)}
            className="flex items-center gap-2 px-4 py-2.5 bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-950/70 text-emerald-700 dark:text-emerald-400 text-sm font-semibold rounded-xl border border-emerald-200 dark:border-emerald-900 transition">
            <Upload size={15} /> Bulk Import
          </button>
          <button onClick={openAdd}
            className="flex items-center gap-2 px-4 py-2.5 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white text-sm font-semibold rounded-xl shadow-sm shadow-violet-900/30 transition">
            <Plus size={15} /> Add Customer
          </button>
        </div>

        {/* Table */}
        <div className="overflow-x-auto">
          <table className="w-full text-sm border-collapse">
            <thead>
              <tr className="bg-slate-50 dark:bg-[#18181b] border-b border-slate-200 dark:border-zinc-800">
                {([
                  { key: 'date',        label: 'Date / Status',   w: 'w-[150px]' },
                  { key: 'customer_id', label: 'ID / Priority',   w: 'w-[130px]' },
                  { key: 'name',        label: 'Lead Information',w: 'min-w-[210px]' },
                  { key: null,          label: 'Project Details', w: 'min-w-[190px]' },
                  { key: null,          label: 'Notes',           w: 'min-w-[160px] max-w-[220px]' },
                  { key: null,          label: 'Follow-up',       w: 'w-[200px]' },
                  { key: null,          label: 'Actions',         w: 'w-[110px]' },
                ] as { key: string | null; label: string; w: string }[]).map(col => (
                  <th key={col.label}
                    className={`px-5 py-4 text-left text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider select-none ${col.w} ${col.key ? 'cursor-pointer hover:text-slate-700 dark:hover:text-zinc-200' : ''}`}
                    onClick={() => col.key && toggleSort(col.key as typeof sortKey)}>
                    <span className="flex items-center gap-1.5">
                      {col.label}
                      {col.key && <SortIcon col={col.key} />}
                    </span>
                  </th>
                ))}
              </tr>
            </thead>
            <tbody ref={tableBodyRef}>
              {loading ? (
                Array.from({ length: 8 }).map((_, i) => (
                  <tr key={i} className={`border-b border-slate-100 dark:border-zinc-800/50 ${i % 2 === 1 ? 'bg-slate-50/40 dark:bg-zinc-900/30' : ''}`}>
                    {Array.from({ length: 7 }).map((_, j) => (
                      <td key={j} className="px-5 py-4">
                        <div className="h-4 bg-slate-200 rounded-lg animate-pulse" style={{ width: `${50 + (j * 13 % 45)}%` }} />
                        {j === 2 && <div className="h-3 bg-slate-100 rounded-lg animate-pulse mt-2 w-3/4" />}
                      </td>
                    ))}
                  </tr>
                ))
              ) : customers.length === 0 ? (
                <tr>
                  <td colSpan={7} className="py-20 text-center">
                    <div className="text-slate-300 text-5xl mb-4">🔍</div>
                    <p className="text-slate-500 font-medium">{search ? `No results for "${search}"` : 'No customers yet — add one!'}</p>
                  </td>
                </tr>
              ) : (
                <AnimatePresence initial={false}>
                  {customers.map((c, i) => {
                    const p = c.projects?.[0]
                    const st = STATUS_STYLE[c.lead_status] ?? { bg: 'bg-slate-100', text: 'text-slate-600' }
                    const pri = p?.priority_level ?? 'Medium'
                    const priStyle = PRIORITY_STYLE[pri] ?? PRIORITY_STYLE.Medium
                    const wa = c.phone ? `https://wa.me/${c.phone.replace(/\D/g, '')}` : null
                    const ikey = c.customer_id

                    return (
                      <motion.tr key={c.customer_id}
                        initial={{ opacity: 0, y: 6 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0 }}
                        transition={{ delay: Math.min(i * 0.012, 0.3) }}
                        className={`border-b border-slate-100 dark:border-zinc-800/50 hover:bg-violet-50/30 dark:hover:bg-violet-950/20 transition-colors align-top ${
                          draggedCustomerId === c.customer_id ? 'opacity-40' : ''
                        } ${i % 2 === 1 ? 'bg-slate-50/40 dark:bg-zinc-900/30' : 'bg-white dark:bg-[#111114]'}`}>

                        {/* Col 1: Date + Status — drag handle lives here */}
                        <td className="px-5 py-4">
                          <div
                            draggable
                            onDragEnd={handleDragEnd}
                            data-customer-id={c.customer_id}
                            data-customer-name={`${c.first_name} ${c.last_name}`.trim()}
                            className="flex items-center gap-1.5 mb-2 cursor-grab active:cursor-grabbing select-none"
                            title="Drag to change pipeline stage"
                          >
                            <GripVertical size={13} className="text-slate-300 dark:text-zinc-600 shrink-0" />
                            <span className="text-slate-400 dark:text-zinc-500 whitespace-nowrap text-xs font-medium">{fmtDate(c.created_date)}</span>
                          </div>
                          <select value={c.lead_status}
                            onChange={e => handleStatusChange(c.customer_id, e.target.value)}
                            className={`w-full text-xs font-semibold rounded-lg px-2.5 py-1.5 border border-transparent cursor-pointer focus:outline-none focus:ring-2 focus:ring-violet-400 transition ${st.bg} ${st.text}`}
                            style={{ appearance: 'none' }}>
                            {LEAD_STATUSES.map(s => <option key={s} value={s}>{s}</option>)}
                          </select>
                        </td>

                        {/* Col 2: ID + Priority */}
                        <td className="px-5 py-4">
                          <div className="font-mono text-slate-500 dark:text-zinc-400 text-xs font-semibold whitespace-nowrap mb-2 tracking-tight">{c.customer_id}</div>
                          <select value={pri}
                            onChange={e => {
                              const val = e.target.value
                              updateCustomerField(c.customer_id, 'priority_level', val).catch(() => {})
                              setCustomers(prev => prev.map(row => {
                                if (row.customer_id !== c.customer_id) return row
                                const p0 = row.projects?.[0] ? { ...row.projects[0], priority_level: val } : { priority_level: val }
                                return { ...row, projects: [p0 as never, ...(row.projects ?? []).slice(1)] }
                              }))
                            }}
                            className={`w-full text-xs font-semibold rounded-lg px-2.5 py-1.5 border cursor-pointer focus:outline-none ${priStyle}`}
                            style={{ appearance: 'none' }}>
                            <option value="High">▲ High</option>
                            <option value="Medium">● Medium</option>
                            <option value="Low">▼ Low</option>
                          </select>
                        </td>

                        {/* Col 3: Lead Info */}
                        <td className="px-5 py-4">
                          <div className="font-semibold text-slate-800 dark:text-zinc-100 text-base mb-2">
                            <InlineCell customerId={c.customer_id} field="full_name"
                              display={`${c.first_name} ${c.last_name}`.trim() || '—'}
                              raw={`${c.first_name} ${c.last_name}`.trim()} {...inlineProps} />
                          </div>
                          <div className="flex items-center gap-1.5 mb-1 text-sm text-slate-500">
                            {wa
                              ? <>
                                  <a href={wa} target="_blank" rel="noreferrer" className="text-green-600 hover:text-green-700 shrink-0" title="Open WhatsApp">
                                    <MessageCircle size={13} />
                                  </a>
                                  <span className="text-green-600 font-medium">
                                    <InlineCell customerId={c.customer_id} field="phone" display={c.phone || '—'} raw={c.phone ?? ''} {...inlineProps} />
                                  </span>
                                </>
                              : <span className="flex items-center gap-1 text-slate-400"><Phone size={13} /><InlineCell customerId={c.customer_id} field="phone" display="—" raw="" {...inlineProps} /></span>
                            }
                            {c.phone && (
                              <button onClick={() => copyText(c.phone, `${ikey}-ph`)} className="text-slate-300 hover:text-slate-500 transition">
                                {copied === `${ikey}-ph` ? <CheckCheck size={12} className="text-green-500" /> : <Copy size={12} />}
                              </button>
                            )}
                          </div>
                          <div className="flex items-center gap-1.5 mb-1 text-sm text-slate-500 dark:text-zinc-400">
                            <Mail size={13} className="text-slate-300 dark:text-zinc-600 shrink-0" />
                            <InlineCell customerId={c.customer_id} field="email" display={c.email || '—'} raw={c.email ?? ''} {...inlineProps} />
                            {c.email && (
                              <button onClick={() => copyText(c.email, `${ikey}-em`)} className="text-slate-300 hover:text-slate-500 transition">
                                {copied === `${ikey}-em` ? <CheckCheck size={12} className="text-green-500" /> : <Copy size={12} />}
                              </button>
                            )}
                          </div>
                          <div className="text-sm text-slate-400 dark:text-zinc-500">
                            <InlineCell customerId={c.customer_id} field="country" display={c.country || '—'} raw={c.country ?? ''} {...inlineProps} />
                          </div>
                        </td>

                        {/* Col 4: Project Details */}
                        <td className="px-5 py-4 text-sm">
                          <div className="font-semibold text-slate-700 dark:text-zinc-200 mb-2">
                            <InlineCell customerId={c.customer_id} field="project_name" display={p?.project_name || '—'} raw={p?.project_name ?? ''} {...inlineProps} />
                          </div>
                          <div className="text-slate-500 dark:text-zinc-400 mb-0.5"><span className="text-slate-400 dark:text-zinc-500 text-xs font-medium">Indexing: </span>
                            <InlineCell customerId={c.customer_id} field="indexing_type" display={p?.indexing_type || '—'} raw={p?.indexing_type ?? ''} {...inlineProps} />
                          </div>
                          <div className="text-slate-500 dark:text-zinc-400 mb-0.5"><span className="text-slate-400 dark:text-zinc-500 text-xs font-medium">Source: </span>
                            <InlineCell customerId={c.customer_id} field="intake_source" display={p?.intake_source || '—'} raw={p?.intake_source ?? ''} {...inlineProps} />
                          </div>
                          <div className="text-slate-500 dark:text-zinc-400"><span className="text-slate-400 dark:text-zinc-500 text-xs font-medium">Month: </span>
                            <InlineCell customerId={c.customer_id} field="intake_month" display={fmtMonth(p?.intake_month)} raw={p?.intake_month ?? ''} {...inlineProps} />
                          </div>
                        </td>

                        {/* Col 5: Notes */}
                        <td className="px-5 py-4 max-w-[220px]">
                          <div className="text-slate-600 dark:text-zinc-300 text-sm break-words leading-relaxed">
                            <InlineCell customerId={c.customer_id} field="project_description"
                              display={p?.project_description || '—'} raw={p?.project_description ?? ''} multiline {...inlineProps} />
                          </div>
                        </td>

                        {/* Col 6: Follow-up circles */}
                        <td className="px-5 py-4">
                          <div className="flex gap-1.5 flex-wrap mb-2">
                            {Array.from({ length: 7 }, (_, idx) => idx + 1).map(day => {
                              const status = (c.followups as Record<number,string>)?.[day] ?? 'pending'
                              const fuKey = `${c.customer_id}:${day}`
                              return (
                                <button key={day}
                                  onClick={() => toggleFollowup(c.customer_id, day, status)}
                                  disabled={fuSaving === fuKey}
                                  className={`w-8 h-8 rounded-full border-2 font-bold text-xs transition-all shadow-sm ${FU_STYLE[status] ?? FU_STYLE.pending} disabled:opacity-60`}
                                  title={`Day ${day}: ${status} — click to cycle`}>
                                  {day}
                                </button>
                              )
                            })}
                          </div>
                          <div className="flex gap-2.5">
                            <span className="flex items-center gap-1 text-xs text-slate-400"><span className="w-2 h-2 rounded-full bg-slate-400 inline-block" />Pending</span>
                            <span className="flex items-center gap-1 text-xs text-amber-600"><span className="w-2 h-2 rounded-full bg-amber-400 inline-block" />Sent</span>
                            <span className="flex items-center gap-1 text-xs text-green-600"><span className="w-2 h-2 rounded-full bg-green-400 inline-block" />Resp</span>
                          </div>
                        </td>

                        {/* Col 7: Actions */}
                        <td className="px-5 py-4">
                          <div className="flex flex-col gap-2">
                            <button onClick={() => openEdit(c)}
                              className="flex items-center gap-1.5 px-3 py-1.5 text-violet-600 dark:text-violet-400 hover:bg-violet-50 dark:hover:bg-violet-950/40 border border-violet-200 dark:border-violet-800 rounded-xl text-sm font-semibold transition">
                              <Pencil size={13} /> Edit
                            </button>
                            <button onClick={() => handleTrash(c)}
                              className="flex items-center gap-1.5 px-3 py-1.5 text-red-500 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 border border-red-200 dark:border-red-900 rounded-xl text-sm font-semibold transition">
                              <Trash2 size={13} /> Trash
                            </button>
                          </div>
                        </td>
                      </motion.tr>
                    )
                  })}
                </AnimatePresence>
              )}
            </tbody>
          </table>
        </div>

        {/* Pagination */}
        {totalPages > 0 && (
          <div className="flex flex-wrap items-center justify-between gap-4 px-5 py-4 border-t border-slate-100 dark:border-zinc-800 bg-slate-50/60 dark:bg-[#18181b]">
            <span className="text-sm text-slate-500 dark:text-zinc-400 font-medium">
              {totalCount > 0 ? `${startEntry}–${endEntry} of ${totalCount} leads` : '0 leads'}
            </span>
            <div className="flex items-center gap-1.5 flex-wrap">
              <button onClick={() => goTo(page - 1)} disabled={page === 1}
                className="p-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-700 disabled:opacity-30 transition text-slate-600 dark:text-zinc-400">
                <ChevronLeft size={15} />
              </button>
              {pageButtons()[0] > 1 && (
                <>
                  <button onClick={() => goTo(1)} className="min-w-[34px] h-8 rounded-lg text-sm hover:bg-slate-200 dark:hover:bg-zinc-700 text-slate-600 dark:text-zinc-400 transition">1</button>
                  {pageButtons()[0] > 2 && <span className="text-slate-400 dark:text-zinc-500 px-1 text-sm">…</span>}
                </>
              )}
              {pageButtons().map(pg => (
                <button key={pg} onClick={() => goTo(pg)}
                  className={`min-w-[34px] h-8 rounded-lg text-sm font-medium transition ${
                    pg === page ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow shadow-violet-900/30' : 'hover:bg-slate-200 dark:hover:bg-zinc-700 text-slate-600 dark:text-zinc-400'}`}>
                  {pg}
                </button>
              ))}
              {pageButtons()[pageButtons().length - 1] < totalPages && (
                <>
                  {pageButtons()[pageButtons().length - 1] < totalPages - 1 && <span className="text-slate-400 dark:text-zinc-500 px-1 text-sm">…</span>}
                  <button onClick={() => goTo(totalPages)} className="min-w-[34px] h-8 rounded-lg text-sm hover:bg-slate-200 dark:hover:bg-zinc-700 text-slate-600 dark:text-zinc-400 transition">{totalPages}</button>
                </>
              )}
              <button onClick={() => goTo(page + 1)} disabled={page === totalPages}
                className="p-2 rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-700 disabled:opacity-30 transition text-slate-600 dark:text-zinc-400">
                <ChevronRight size={15} />
              </button>
              {totalPages > 5 && (
                <div className="flex items-center gap-2 ml-3">
                  <span className="text-sm text-slate-500 dark:text-zinc-400">Go to:</span>
                  <input type="number" min={1} max={totalPages} value={goToPage}
                    onChange={e => setGoToPage(e.target.value)} onKeyDown={handleGoToPage}
                    placeholder={String(page)}
                    className="w-16 border border-slate-200 dark:border-zinc-700 rounded-xl px-2.5 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 text-center bg-white dark:bg-zinc-900 dark:text-zinc-100" />
                </div>
              )}
            </div>
          </div>
        )}
      </motion.div>

      {/* ════ MODALS ════ */}

      {/* Add / Edit Modal */}
      <AnimatePresence>
        {modalOpen && (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }}
            className="fixed inset-0 bg-black/60 backdrop-blur-sm z-50 flex items-start justify-center p-4 overflow-y-auto"
            onClick={e => e.target === e.currentTarget && setModalOpen(false)}>
            <motion.div initial={{ scale: 0.93, y: 20 }} animate={{ scale: 1, y: 0 }} exit={{ scale: 0.93, y: 20 }}
              className="bg-white dark:bg-[#111114] rounded-2xl shadow-2xl w-full max-w-2xl my-6">
              <div className="flex justify-between items-center px-6 py-4 border-b border-slate-100 dark:border-zinc-800 bg-gradient-to-r from-violet-600 to-indigo-600 rounded-t-2xl">
                <h2 className="text-base font-semibold text-white">
                  {editingCustomer ? `Edit — ${editingCustomer.first_name} ${editingCustomer.last_name}` : 'Add New Customer'}
                </h2>
                <button onClick={() => setModalOpen(false)} className="text-white/70 hover:text-white transition"><X size={18} /></button>
              </div>
              <form onSubmit={handleSave} className="p-6 space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  {(['first_name', 'last_name'] as const).map(key => (
                    <div key={key}>
                      <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">
                        {key === 'first_name' ? 'First Name' : 'Last Name'}
                      </label>
                      <input type="text" value={formData[key]}
                        onChange={e => setFormData(d => ({ ...d, [key]: e.target.value }))}
                        className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition" />
                    </div>
                  ))}
                </div>
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Email</label>
                    <input type="email" value={formData.email}
                      onChange={e => setFormData(d => ({ ...d, email: e.target.value }))}
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition" />
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Phone *</label>
                    <input type="tel" value={formData.phone} required
                      onChange={e => setFormData(d => ({ ...d, phone: e.target.value }))}
                      placeholder="+63 917 123 4567"
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition" />
                  </div>
                </div>
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Country</label>
                    <select value={formData.country}
                      onChange={e => setFormData(d => ({ ...d, country: e.target.value }))}
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition">
                      {COUNTRIES.map(c => <option key={c} value={c}>{c}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">
                      Customer ID <span className="font-normal text-slate-400 dark:text-zinc-500">(auto if blank)</span>
                    </label>
                    <input type="text" value={formData.customer_id} disabled={!!editingCustomer}
                      onChange={e => setFormData(d => ({ ...d, customer_id: e.target.value }))}
                      placeholder="Auto-generated"
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition disabled:bg-slate-50 dark:disabled:bg-zinc-800 disabled:text-slate-400 dark:disabled:text-zinc-500" />
                  </div>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Project Subject</label>
                  <input type="text" value={formData.subject}
                    onChange={e => setFormData(d => ({ ...d, subject: e.target.value }))}
                    className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition" />
                </div>
                <div className="grid grid-cols-3 gap-3">
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Indexing</label>
                    <select value={formData.indexing}
                      onChange={e => setFormData(d => ({ ...d, indexing: e.target.value }))}
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition">
                      <option value="">Select…</option>
                      {INDEXING_TYPES.map(t => <option key={t} value={t}>{t === 'WoS' ? 'Web of Science' : t}</option>)}
                    </select>
                    {formData.indexing === 'Others' && (
                      <input type="text" value={formData.customIndexing} placeholder="Custom indexing"
                        onChange={e => setFormData(d => ({ ...d, customIndexing: e.target.value }))}
                        className="w-full mt-1 border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100" />
                    )}
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Intake Source</label>
                    <select value={formData.intake}
                      onChange={e => setFormData(d => ({ ...d, intake: e.target.value }))}
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition">
                      {INTAKE_SOURCES.map(s => <option key={s} value={s}>{s}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Intake Month</label>
                    <input type="month" value={formData.intake_month}
                      onChange={e => setFormData(d => ({ ...d, intake_month: e.target.value }))}
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition" />
                  </div>
                </div>
                <div className="grid grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Lead Status</label>
                    <select value={formData.lead_status}
                      onChange={e => setFormData(d => ({ ...d, lead_status: e.target.value }))}
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition">
                      {LEAD_STATUSES.map(s => <option key={s} value={s}>{s}</option>)}
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Priority</label>
                    <select value={formData.priority}
                      onChange={e => setFormData(d => ({ ...d, priority: e.target.value }))}
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition">
                      <option value="High">High</option>
                      <option value="Medium">Medium</option>
                      <option value="Low">Low</option>
                    </select>
                  </div>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1 uppercase tracking-wide">Notes</label>
                  <textarea value={formData.notes} rows={3}
                    onChange={e => setFormData(d => ({ ...d, notes: e.target.value }))}
                    className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100 transition resize-none" />
                </div>
                <div className="flex justify-end gap-3 pt-1">
                  <button type="button" onClick={() => setModalOpen(false)}
                    className="px-5 py-2 bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-slate-700 dark:text-zinc-300 text-sm rounded-xl transition font-medium">Cancel</button>
                  <button type="submit" disabled={saving}
                    className="px-5 py-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white text-sm font-semibold rounded-xl shadow transition disabled:opacity-60">
                    {saving ? 'Saving…' : editingCustomer ? 'Update Customer' : 'Add Customer'}
                  </button>
                </div>
              </form>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Bulk Import Modal */}
      <AnimatePresence>
        {importOpen && (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }}
            className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4"
            onClick={e => e.target === e.currentTarget && setImportOpen(false)}>
            <motion.div initial={{ scale: 0.93 }} animate={{ scale: 1 }} exit={{ scale: 0.93 }}
              className="bg-white dark:bg-[#111114] rounded-2xl shadow-2xl w-full max-w-lg">
              <div className="flex justify-between items-center px-6 py-4 border-b border-slate-100 dark:border-zinc-800">
                <h2 className="text-base font-semibold text-slate-800 dark:text-zinc-100 flex items-center gap-2">
                  <Upload size={16} className="text-emerald-600" /> Bulk Import CSV
                </h2>
                <button onClick={() => setImportOpen(false)} className="text-slate-400 dark:text-zinc-500 hover:text-slate-700 dark:hover:text-zinc-200"><X size={18} /></button>
              </div>
              <form onSubmit={handleImport} className="p-6 space-y-4">
                <div className="bg-violet-50 dark:bg-violet-950/30 rounded-xl p-3 text-xs text-violet-700 dark:text-violet-300 space-y-1 border border-violet-200 dark:border-violet-900">
                  <p className="font-semibold">CSV Format Requirements</p>
                  <p><strong>Required:</strong> Phone / Mobile number column</p>
                  <p><strong>Optional:</strong> Name, First Name, Last Name, Email, Country</p>
                  <p><strong>Note:</strong> Duplicate phone numbers will be skipped</p>
                </div>
                <div className="border-2 border-dashed border-slate-300 rounded-xl p-8 text-center cursor-pointer hover:border-emerald-400 hover:bg-emerald-50/30 transition"
                  onClick={() => document.getElementById('csvInput')?.click()}>
                  <Upload size={28} className="mx-auto text-slate-400 mb-3" />
                  <p className="text-sm text-slate-600 font-medium">{csvFile ? csvFile.name : 'Click to select CSV'}</p>
                  <p className="text-xs text-slate-400 mt-1">.csv files only</p>
                  <input id="csvInput" type="file" accept=".csv" className="hidden"
                    onChange={e => setCsvFile(e.target.files?.[0] ?? null)} />
                </div>
                <div className="flex justify-end gap-3">
                  <button type="button" onClick={() => setImportOpen(false)}
                    className="px-4 py-2 bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-700 transition">Cancel</button>
                  <button type="submit" disabled={importing || !csvFile}
                    className="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-xl shadow transition disabled:opacity-60">
                    {importing ? 'Importing…' : 'Start Import'}
                  </button>
                </div>
              </form>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Drag ghost — hidden off-screen, used as setDragImage target */}
      <div
        ref={dragGhostRef}
        style={{ position: 'fixed', top: '-9999px', left: '-9999px', pointerEvents: 'none', zIndex: -1 }}
        className="inline-flex items-center gap-2.5 bg-white dark:bg-zinc-900 border border-violet-300 dark:border-violet-600 rounded-xl px-4 py-2.5 shadow-xl shadow-violet-900/25"
      >
        <span data-ghost-id className="font-mono text-[11px] font-semibold text-slate-400 dark:text-zinc-500 bg-slate-100 dark:bg-zinc-800 px-1.5 py-0.5 rounded-md" />
        <span data-ghost-name className="font-semibold text-slate-800 dark:text-zinc-100 text-sm max-w-[180px] truncate" />
      </div>

      {/* Drag-to-Pipeline Overlay */}
      <AnimatePresence>
        {draggedCustomerId && (
          <motion.div
            initial={{ opacity: 0, y: 80 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: 80 }}
            transition={{ type: 'spring', stiffness: 500, damping: 40 }}
            className="fixed bottom-0 inset-x-0 z-40 pb-4 px-6"
            style={{ pointerEvents: 'none' }}
          >
            <div className="max-w-5xl mx-auto bg-white/95 dark:bg-zinc-900/95 backdrop-blur-md rounded-2xl border border-violet-200 dark:border-violet-800 shadow-2xl shadow-violet-900/20 p-4" style={{ pointerEvents: 'auto' }}>
              <p className="text-center text-[11px] font-semibold text-violet-500 dark:text-violet-400 uppercase tracking-widest mb-3">
                ↓  Drop onto a stage to move this lead
              </p>
              <div className="grid grid-cols-7 gap-2">
                {LEAD_STATUSES.map(stage => {
                  const s = STATUS_STYLE[stage] ?? { bg: 'bg-slate-100', text: 'text-slate-600' }
                  const isOver = dragOverStage === stage
                  return (
                    <div
                      key={stage}
                      onDragOver={e => { e.preventDefault(); setDragOverStage(stage) }}
                      onDragLeave={() => setDragOverStage(null)}
                      onDrop={e => handleStageDrop(e, stage)}
                      className={`rounded-xl px-2 py-3 text-center text-xs font-bold border-2 transition-all select-none ${
                        isOver
                          ? `${s.bg} ${s.text} border-current scale-105 shadow-lg ring-2 ring-current ring-offset-1`
                          : `${s.bg} ${s.text} border-transparent opacity-70 hover:opacity-100`
                      }`}
                    >
                      {isOver ? '⬇ ' : ''}{stage}
                    </div>
                  )
                })}
              </div>
            </div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Change Credentials Modal */}
      <AnimatePresence>
        {credsOpen && (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }}
            className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4"
            onClick={e => e.target === e.currentTarget && setCredsOpen(false)}>
            <motion.div initial={{ scale: 0.93 }} animate={{ scale: 1 }} exit={{ scale: 0.93 }}
              className="bg-white dark:bg-[#111114] rounded-2xl shadow-2xl w-full max-w-sm">
              <div className="flex justify-between items-center px-6 py-4 border-b border-slate-100 dark:border-zinc-800">
                <h2 className="text-base font-semibold text-slate-800 dark:text-zinc-100 flex items-center gap-2">
                  <Key size={16} className="text-violet-600" /> Change Credentials
                </h2>
                <button onClick={() => setCredsOpen(false)} className="text-slate-400 dark:text-zinc-500 hover:text-slate-700 dark:hover:text-zinc-200"><X size={18} /></button>
              </div>
              <form onSubmit={handleSaveCreds} className="p-6 space-y-3">
                {[
                  { label: 'Current Password', val: currPw, set: setCurrPw, type: 'password' },
                  { label: 'New Username',      val: newUser, set: setNewUser, type: 'text' },
                  { label: 'New Password',      val: newPw,  set: setNewPw,  type: 'password' },
                ].map(f => (
                  <div key={f.label}>
                    <label className="block text-xs font-semibold text-slate-600 dark:text-zinc-400 mb-1">{f.label}</label>
                    <input type={f.type} value={f.val} required onChange={e => f.set(e.target.value)}
                      className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100" />
                  </div>
                ))}
                <div className="flex justify-end gap-3 pt-2">
                  <button type="button" onClick={() => setCredsOpen(false)}
                    className="px-4 py-2 bg-slate-100 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-sm rounded-xl hover:bg-slate-200 dark:hover:bg-zinc-700 transition">Cancel</button>
                  <button type="submit" disabled={savingCreds}
                    className="px-4 py-2 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white text-sm font-semibold rounded-xl shadow transition disabled:opacity-60">
                    {savingCreds ? 'Saving…' : 'Save Changes'}
                  </button>
                </div>
              </form>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  )
}
