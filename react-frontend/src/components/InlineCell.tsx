/**
 * InlineCell — premium inline-edit widget for table cells.
 *
 * Behavior:
 *  - Idle  : text shown; hovering reveals a small pencil icon.
 *            Double-click OR pencil click → opens edit mode.
 *  - Active: beautifully styled input / textarea / custom dropdown /
 *            MonthPicker with Save + Cancel buttons.
 *
 * IMPORTANT: must be defined at module level (not inside a parent component)
 * so React never unmounts it during a parent re-render.
 */

import { useEffect, useRef, useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { Pencil, Check, X, ChevronDown } from 'lucide-react'
import MonthPicker from './MonthPicker'

// ─── Domain constants ────────────────────────────────────────────────────────

export const INTAKE_SOURCES  = ['Website Form', 'Referral', 'Social Media', 'Email Campaign', 'Phone Inquiry', 'Event', 'Online Ad', 'Other']
export const INDEXING_TYPES  = ['Scopus', 'WoS', 'Others']
export const COUNTRIES       = ['Philippines', 'Vietnam', 'USA', 'UK', 'India', 'Australia', 'Canada', 'UAE', 'Other']
export const LEAD_STATUSES   = ['New Lead', 'Qualified', 'Hot Lead', 'Pressure Sell', 'Cold Lead', 'Converted', 'Lost']
export const PRIORITY_LEVELS = ['High', 'Medium', 'Low']

export const DROPDOWN_FIELDS: Record<string, string[]> = {
  intake_source:  INTAKE_SOURCES,
  indexing_type:  INDEXING_TYPES,
  country:        COUNTRIES,
  priority_level: PRIORITY_LEVELS,
  lead_status:    LEAD_STATUSES,
}

// ─── Types ───────────────────────────────────────────────────────────────────

export interface EditCell { customerId: string; field: string; value: string }

export interface InlineCellProps {
  customerId: string
  field:      string
  display:    string
  raw:        string
  multiline?: boolean

  editCell:        EditCell | null
  savingCell:      boolean
  onStartEdit:     (customerId: string, field: string, raw: string) => void
  onValueChange:   (value: string) => void
  onKeyDown:       (e: React.KeyboardEvent) => void
  onCommit:        () => void
  /** Commit with an explicit value (used by dropdowns / month picker so they
   *  don't rely on the stale editCell state snapshot). */
  onCommitValue:   (value: string) => void
  onCancel:        () => void
}

// ─── Helpers ─────────────────────────────────────────────────────────────────

function fmtMonthDisplay(m: string) {
  if (!m) return ''
  const parts = m.split('-')
  if (parts.length === 2) {
    const d = new Date(`${parts[0]}-${parts[1]}-01`)
    return d.toLocaleDateString('en-GB', { month: 'short', year: 'numeric' })
  }
  return m
}

// ─── Sub-components ───────────────────────────────────────────────────────────

/** Reusable Save + Cancel button pair */
function SaveCancel({ onCommit, onCancel, savingCell }: { onCommit: () => void; onCancel: () => void; savingCell: boolean }) {
  return (
    <span className="flex gap-1.5 mt-1">
      <button
        type="button"
        onClick={onCommit}
        disabled={savingCell}
        className="flex items-center gap-1 px-2.5 py-1 bg-green-500 hover:bg-green-600 text-white text-xs font-semibold rounded-lg transition-colors shadow-sm disabled:opacity-60"
      >
        <Check size={12} /> Save
      </button>
      <button
        type="button"
        onClick={onCancel}
        className="flex items-center gap-1 px-2.5 py-1 bg-slate-100 hover:bg-slate-200 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-slate-600 dark:text-zinc-300 text-xs font-semibold rounded-lg transition-colors"
      >
        <X size={12} /> Cancel
      </button>
    </span>
  )
}

// ─── Main component ───────────────────────────────────────────────────────────

export function InlineCell({
  customerId, field, display, raw, multiline = false,
  editCell, savingCell,
  onStartEdit, onValueChange, onKeyDown, onCommit, onCommitValue, onCancel,
}: InlineCellProps) {
  const isActive   = editCell?.customerId === customerId && editCell?.field === field
  const isDropdown = !multiline && field in DROPDOWN_FIELDS && field !== 'intake_month'
  const isMonth    = field === 'intake_month'

  const inputRef   = useRef<HTMLInputElement | HTMLTextAreaElement | null>(null)
  const wrapperRef = useRef<HTMLDivElement>(null)
  const [dropOpen, setDropOpen] = useState(false)

  // Auto-focus + select-all when activated
  useEffect(() => {
    if (isActive && inputRef.current) {
      inputRef.current.focus()
      inputRef.current.select()
    }
    if (!isActive) setDropOpen(false)
  }, [isActive])

  // Close dropdown/month-picker on outside click
  useEffect(() => {
    if (!dropOpen) return
    function onDown(e: MouseEvent) {
      if (wrapperRef.current && !wrapperRef.current.contains(e.target as Node)) {
        setDropOpen(false)
      }
    }
    document.addEventListener('mousedown', onDown)
    return () => document.removeEventListener('mousedown', onDown)
  }, [dropOpen])

  // ── Idle state ─────────────────────────────────────────────────────────────

  if (!isActive) {
    const isEmpty = !display || display === '—'
    return (
      <span className="group/cell inline-flex items-center gap-1 max-w-full">
        <span
          onDoubleClick={() => onStartEdit(customerId, field, raw)}
          className={`cursor-text rounded px-0.5 transition-colors leading-snug ${
            isEmpty
              ? 'text-slate-300 dark:text-zinc-600 italic'
              : 'hover:text-violet-600 dark:hover:text-violet-300'
          }`}
          title="Double-click or click ✏ to edit"
        >
          {isEmpty ? '—' : display}
        </span>
        <button
          type="button"
          onClick={() => onStartEdit(customerId, field, raw)}
          className="opacity-0 group-hover/cell:opacity-100 transition-opacity p-0.5 rounded hover:bg-violet-100 dark:hover:bg-violet-900/40 text-violet-400 hover:text-violet-600 dark:hover:text-violet-300 shrink-0"
          title="Edit"
        >
          <Pencil size={11} />
        </button>
      </span>
    )
  }

  // ── Active — Month picker ──────────────────────────────────────────────────

  if (isMonth) {
    return (
      <AnimatePresence mode="wait">
        <motion.span
          key="month"
          initial={{ opacity: 0, scale: 0.95, y: -3 }}
          animate={{ opacity: 1, scale: 1, y: 0 }}
          exit={{ opacity: 0, scale: 0.95 }}
          transition={{ duration: 0.15 }}
          className="relative inline-flex flex-col"
          ref={wrapperRef as unknown as React.RefObject<HTMLSpanElement>}
          onClick={e => e.stopPropagation()}
        >
          <button
            type="button"
            onClick={() => setDropOpen(v => !v)}
            className="flex items-center gap-2 px-3 py-2 bg-white dark:bg-zinc-900 border border-violet-300 dark:border-violet-700 rounded-lg ring-2 ring-violet-500/70 shadow-md shadow-violet-500/10 text-sm text-slate-700 dark:text-zinc-200 font-medium transition-all"
          >
            <span className="flex-1 text-left min-w-[110px]">
              {editCell!.value ? fmtMonthDisplay(editCell!.value) : <span className="text-slate-400 dark:text-zinc-500">Select month…</span>}
            </span>
            <ChevronDown size={14} className="text-violet-400 shrink-0" />
          </button>

          {dropOpen && (
            <MonthPicker
              value={editCell!.value}
              onChange={v => {
                onValueChange(v)
                setDropOpen(false)
              }}
            />
          )}

          <SaveCancel onCommit={onCommit} onCancel={onCancel} savingCell={savingCell} />
        </motion.span>
      </AnimatePresence>
    )
  }

  // ── Active — Custom dropdown ───────────────────────────────────────────────

  if (isDropdown) {
    const options = DROPDOWN_FIELDS[field]
    return (
      <AnimatePresence mode="wait">
        <motion.span
          key="dropdown"
          initial={{ opacity: 0, scale: 0.95, y: -3 }}
          animate={{ opacity: 1, scale: 1, y: 0 }}
          exit={{ opacity: 0, scale: 0.95 }}
          transition={{ duration: 0.15 }}
          className="relative inline-flex flex-col"
          ref={wrapperRef as unknown as React.RefObject<HTMLSpanElement>}
          onClick={e => e.stopPropagation()}
        >
          <button
            type="button"
            onClick={() => setDropOpen(v => !v)}
            className="flex items-center gap-2 px-3 py-2 bg-white dark:bg-zinc-900 border border-violet-300 dark:border-violet-700 rounded-lg ring-2 ring-violet-500/70 shadow-md shadow-violet-500/10 text-sm text-slate-700 dark:text-zinc-200 font-medium transition-all"
          >
            <span className="flex-1 text-left min-w-[120px]">{editCell!.value || <span className="text-slate-400">Select…</span>}</span>
            <ChevronDown size={14} className="text-violet-400 shrink-0" />
          </button>

          {dropOpen && (
            <div className="absolute z-50 top-full left-0 mt-1 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 rounded-xl shadow-2xl shadow-black/20 py-1 min-w-[160px] max-h-52 overflow-y-auto">
              {options.map(opt => (
                <button
                  key={opt}
                  type="button"
                  onClick={() => {
                    setDropOpen(false)
                    onCommitValue(opt)
                  }}
                  className={`w-full text-left px-3 py-2 text-sm transition-colors ${
                    editCell!.value === opt
                      ? 'bg-violet-50 dark:bg-violet-950/50 text-violet-700 dark:text-violet-300 font-semibold'
                      : 'text-slate-700 dark:text-zinc-200 hover:bg-violet-50 dark:hover:bg-violet-950/30 hover:text-violet-700 dark:hover:text-violet-300'
                  }`}
                >
                  {opt}
                </button>
              ))}
            </div>
          )}
        </motion.span>
      </AnimatePresence>
    )
  }

  // ── Active — Text input / Textarea ─────────────────────────────────────────

  return (
    <AnimatePresence mode="wait">
      <motion.span
        key="text"
        initial={{ opacity: 0, scale: 0.97 }}
        animate={{ opacity: 1, scale: 1 }}
        exit={{ opacity: 0, scale: 0.97 }}
        transition={{ duration: 0.12 }}
        className="inline-flex flex-col gap-0"
        onClick={e => e.stopPropagation()}
      >
        {multiline ? (
          <textarea
            ref={inputRef as React.RefObject<HTMLTextAreaElement>}
            value={editCell!.value}
            rows={4}
            onChange={e => onValueChange(e.target.value)}
            onKeyDown={onKeyDown}
            autoFocus
            className="px-3 py-2 bg-white dark:bg-zinc-900 border border-violet-300 dark:border-violet-700 rounded-lg ring-2 ring-violet-500/70 shadow-md shadow-violet-500/10 text-sm text-slate-800 dark:text-zinc-100 focus:outline-none resize-none transition-all"
            style={{ minWidth: 220 }}
          />
        ) : (
          <input
            ref={inputRef as React.RefObject<HTMLInputElement>}
            type="text"
            value={editCell!.value}
            onChange={e => onValueChange(e.target.value)}
            onKeyDown={onKeyDown}
            autoFocus
            className="px-3 py-2 bg-white dark:bg-zinc-900 border border-violet-300 dark:border-violet-700 rounded-lg ring-2 ring-violet-500/70 shadow-md shadow-violet-500/10 text-sm text-slate-800 dark:text-zinc-100 focus:outline-none transition-all"
            style={{ minWidth: 170 }}
          />
        )}
        <SaveCancel onCommit={onCommit} onCancel={onCancel} savingCell={savingCell} />
      </motion.span>
    </AnimatePresence>
  )
}
