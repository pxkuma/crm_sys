import { useEffect, useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { Trash2, RotateCcw, X, AlertTriangle } from 'lucide-react'
import toast from 'react-hot-toast'
import { getTrashLeads, restoreLead, permanentDeleteLead, emptyTrash } from '../api/client'
import type { Customer } from '../api/client'

// Use Customer type from client.ts (trashed customers share the same shape)

export default function TrashLeads() {
  const [leads, setLeads] = useState<Customer[]>([])
  const [loading, setLoading] = useState(true)
  const [actionId, setActionId] = useState<string | null>(null)

  async function load() {
    setLoading(true)
    try {
      const res = await getTrashLeads()
      setLeads(res.data?.customers ?? [])
    } catch { toast.error('Failed to load trash') }
    finally { setLoading(false) }
  }

  useEffect(() => { load() }, [])

  async function handleRestore(id: string) {
    if (!confirm(`Restore customer ${id}?`)) return
    setActionId(id)
    try {
      const res = await restoreLead(id)
      if (res.data?.success) { toast.success('Restored!'); load() }
      else toast.error(res.data?.message ?? 'Failed')
    } catch { toast.error('Error') }
    finally { setActionId(null) }
  }

  async function handleDelete(id: string) {
    if (!confirm(`PERMANENTLY delete ${id}? This cannot be undone.`)) return
    setActionId(id)
    try {
      const res = await permanentDeleteLead(id)
      if (res.data?.success) { toast.success('Deleted permanently'); load() }
      else toast.error(res.data?.message ?? 'Failed')
    } catch { toast.error('Error') }
    finally { setActionId(null) }
  }

  async function handleEmptyTrash() {
    if (!confirm('PERMANENTLY DELETE ALL trashed entries? This cannot be undone!')) return
    try {
      const res = await emptyTrash()
      if (res.data?.success) { toast.success('Trash emptied'); load() }
      else toast.error(res.data?.message ?? 'Failed')
    } catch { toast.error('Error') }
  }

  return (
    <div className="p-6 lg:p-8 bg-[#f7f7fb] dark:bg-[#09090b] min-h-screen transition-colors">
      <motion.div initial={{ opacity: 0, y: -16 }} animate={{ opacity: 1, y: 0 }} className="flex justify-between items-start mb-6">
        <div>
          <h1 className="text-2xl font-bold text-slate-800 dark:text-zinc-100 flex items-center gap-2">
            <Trash2 size={22} className="text-red-500" /> Trash
          </h1>
          <p className="text-slate-500 dark:text-zinc-400 mt-1">Deleted leads — restore or permanently remove them</p>
        </div>
        {leads.length > 0 && (
          <motion.button
            whileTap={{ scale: 0.95 }}
            onClick={handleEmptyTrash}
            className="flex items-center gap-2 px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-xl shadow transition"
          >
            <Trash2 size={15} /> Empty Trash ({leads.length})
          </motion.button>
        )}
      </motion.div>

      {loading ? (
        <div className="space-y-3">
          {Array.from({ length: 5 }).map((_, i) => (
            <div key={i} className="h-16 bg-slate-200 dark:bg-zinc-800 rounded-xl animate-pulse" />
          ))}
        </div>
      ) : leads.length === 0 ? (
        <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="text-center py-20">
          <Trash2 size={48} className="mx-auto text-slate-300 dark:text-zinc-700 mb-4" />
          <h3 className="text-lg font-medium text-slate-500 dark:text-zinc-400">Trash is empty</h3>
          <p className="text-slate-400 dark:text-zinc-500 text-sm">Deleted leads will appear here</p>
        </motion.div>
      ) : (
        <div className="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-slate-200 dark:border-zinc-800 overflow-hidden">
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="bg-slate-50 dark:bg-zinc-800/50 border-b border-slate-200 dark:border-zinc-700">
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Customer</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden md:table-cell">Contact</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden lg:table-cell">Country</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden lg:table-cell">Status</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden md:table-cell">Deleted At</th>
                  <th className="text-right px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody>
                <AnimatePresence>
                  {leads.map(lead => (
                    <motion.tr
                      key={lead.customer_id}
                      initial={{ opacity: 0, x: -10 }}
                      animate={{ opacity: 1, x: 0 }}
                      exit={{ opacity: 0, x: 10 }}
                      className="border-b border-slate-100 dark:border-zinc-700/50 hover:bg-slate-50 dark:hover:bg-zinc-800/40 transition-colors"
                    >
                      <td className="px-5 py-4">
                        <div className="font-semibold text-[15px] text-slate-800 dark:text-zinc-100">{lead.first_name} {lead.last_name}</div>
                        <div className="text-sm text-slate-400 dark:text-zinc-500">{lead.customer_id}</div>
                      </td>
                      <td className="px-5 py-4 hidden md:table-cell">
                        <div className="text-sm text-slate-700 dark:text-zinc-200">{lead.email || '—'}</div>
                        <div className="text-sm text-slate-400 dark:text-zinc-500">{lead.phone}</div>
                      </td>
                      <td className="px-5 py-4 text-sm text-slate-600 dark:text-zinc-300 hidden lg:table-cell">{lead.country || '—'}</td>
                      <td className="px-5 py-4 hidden lg:table-cell">
                        <span className="px-3 py-1.5 bg-slate-100 dark:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-sm rounded-xl">{lead.lead_status || '—'}</span>
                      </td>
                      <td className="px-5 py-4 text-sm text-slate-400 dark:text-zinc-500 hidden md:table-cell">
                        {lead.created_date ? new Date(lead.created_date).toLocaleDateString() : '—'}
                      </td>
                      <td className="px-5 py-4">
                        <div className="flex items-center justify-end gap-2">
                          <button
                            onClick={() => handleRestore(lead.customer_id)}
                            disabled={actionId === lead.customer_id}
                            className="flex items-center gap-1.5 px-4 py-2 bg-green-50 dark:bg-green-950/30 hover:bg-green-100 dark:hover:bg-green-950/60 text-green-700 dark:text-green-400 text-sm font-semibold rounded-xl transition disabled:opacity-50"
                          >
                            <RotateCcw size={13} /> Restore
                          </button>
                          <button
                            onClick={() => handleDelete(lead.customer_id)}
                            disabled={actionId === lead.customer_id}
                            className="flex items-center gap-1.5 px-4 py-2 bg-red-50 dark:bg-red-950/30 hover:bg-red-100 dark:hover:bg-red-950/60 text-red-700 dark:text-red-400 text-sm font-semibold rounded-xl transition disabled:opacity-50"
                          >
                            <X size={13} /> Delete
                          </button>
                        </div>
                      </td>
                    </motion.tr>
                  ))}
                </AnimatePresence>
              </tbody>
            </table>
          </div>

          {/* Warning banner */}
            <div className="px-4 py-3 bg-amber-50 dark:bg-amber-950/20 border-t border-amber-100 dark:border-amber-900/30 flex items-center gap-2">
              <AlertTriangle size={14} className="text-amber-500 shrink-0" />
              <p className="text-xs text-amber-700 dark:text-amber-400">Permanently deleted items cannot be recovered. Restore important leads before deleting.</p>
          </div>
        </div>
      )}
    </div>
  )
}
