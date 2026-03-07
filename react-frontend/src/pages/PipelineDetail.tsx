import { useEffect, useState } from 'react'
import { useParams, useNavigate } from 'react-router-dom'
import { motion, AnimatePresence } from 'framer-motion'
import { ArrowLeft, Trash2, MessageCircle, RefreshCw } from 'lucide-react'
import toast from 'react-hot-toast'
import { getCustomersByStatus, updateCustomerField, moveToTrash } from '../api/client'
import type { Customer } from '../api/client'

// Customer type imported from ../api/client

const LEAD_STATUSES = ['New Lead', 'Qualified', 'Hot Lead', 'Cold Lead', 'Converted', 'Lost']

const STATUS_COLORS: Record<string, string> = {
  'New Lead':  'bg-blue-100 text-blue-700',
  'Qualified': 'bg-emerald-100 text-emerald-700',
  'Hot Lead':  'bg-red-100 text-red-700',

  'Cold Lead': 'bg-slate-100 text-slate-600',
  'Converted': 'bg-green-100 text-green-700',
  'Lost':      'bg-rose-100 text-rose-700',
}

export default function PipelineDetail() {
  const { status } = useParams<{ status: string }>()
  const navigate = useNavigate()
  const [customers, setCustomers] = useState<Customer[]>([])
  const [loading, setLoading] = useState(true)
  const [updatingId, setUpdatingId] = useState<string | null>(null)

  const decodedStatus = decodeURIComponent(status ?? 'New Lead')

  async function load() {
    setLoading(true)
    try {
      const res = await getCustomersByStatus(decodedStatus)
      setCustomers(res.data?.customers ?? [])
    } catch { toast.error('Failed to load customers') }
    finally { setLoading(false) }
  }

  useEffect(() => { load() }, [status])

  async function handleStatusChange(customerId: string, newStatus: string) {
    setUpdatingId(customerId)
    try {
      const res = await updateCustomerField(customerId, 'lead_status', newStatus)
      if (res.data?.success) {
        toast.success(`Moved to ${newStatus}`)
        setCustomers(prev => prev.filter(c => c.customer_id !== customerId))
      } else {
        toast.error('Update failed')
      }
    } catch { toast.error('Error') }
    finally { setUpdatingId(null) }
  }

  async function handleMoveToTrash(customerId: string) {
    if (!confirm(`Move ${customerId} to trash?`)) return
    setUpdatingId(customerId)
    try {
      const res = await moveToTrash(customerId)
      if (res.data?.success) {
        toast.success('Moved to trash')
        setCustomers(prev => prev.filter(c => c.customer_id !== customerId))
      } else {
        toast.error('Failed')
      }
    } catch { toast.error('Error') }
    finally { setUpdatingId(null) }
  }

  const stageGradient: Record<string, string> = {
    'New Lead':  'from-blue-600 to-blue-800',
    'Qualified': 'from-emerald-600 to-emerald-800',
    'Hot Lead':  'from-red-600 to-red-800',

    'Cold Lead': 'from-slate-600 to-slate-800',
    'Converted': 'from-green-600 to-green-800',
    'Lost':      'from-rose-700 to-rose-900',
  }

  return (
      <div className="min-h-screen bg-[#f7f7fb] dark:bg-[#09090b] transition-colors">
      {/* Header */}
      <div className={`bg-gradient-to-r ${stageGradient[decodedStatus] ?? 'from-slate-700 to-slate-900'} text-white px-6 py-8`}>
        <div className="max-w-7xl mx-auto">
          <div className="flex justify-between items-start">
            <div>
              <motion.h1 initial={{ opacity: 0, x: -20 }} animate={{ opacity: 1, x: 0 }} className="text-2xl font-bold">
                {decodedStatus} Pipeline
              </motion.h1>
              <p className="text-white/70 mt-1 text-sm">Customers in {decodedStatus} status</p>
            </div>
            <div className="flex gap-2">
              <button onClick={() => navigate('/pipeline')} className="flex items-center gap-2 px-4 py-2 bg-white/10 hover:bg-white/20 text-white text-sm rounded-xl border border-white/20 transition">
                <ArrowLeft size={15} /> Back to Pipeline
              </button>
              <button onClick={load} className="flex items-center gap-2 px-4 py-2 bg-white/10 hover:bg-white/20 text-white text-sm rounded-xl border border-white/20 transition">
                <RefreshCw size={15} />
              </button>
            </div>
          </div>
          <div className="mt-4">
            <span className="bg-white/20 text-white text-sm px-3 py-1 rounded-full">
              {loading ? '…' : customers.length} customers
            </span>
          </div>
        </div>
      </div>

      {/* Table */}
      <div className="max-w-7xl mx-auto px-6 py-6">
        {loading ? (
          <div className="space-y-3">
            {Array.from({ length: 8 }).map((_, i) => (
              <div key={i} className="h-16 bg-slate-200 dark:bg-zinc-800 rounded-xl animate-pulse" />
            ))}
          </div>
        ) : customers.length === 0 ? (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="text-center py-16 bg-white dark:bg-zinc-900 rounded-2xl border border-slate-200 dark:border-zinc-800">
            <p className="text-slate-500 dark:text-zinc-400">No customers in {decodedStatus}</p>
          </motion.div>
        ) : (
          <div className="bg-white dark:bg-zinc-900 rounded-2xl shadow-sm border border-slate-200 dark:border-zinc-800 overflow-hidden">
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="bg-slate-50 dark:bg-zinc-800/50 border-b border-slate-200 dark:border-zinc-700">
                    <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Date</th>
                    <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Customer</th>
                    <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden md:table-cell">Contact</th>
                    <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden lg:table-cell">Project</th>
                    <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Status</th>
                    <th className="text-right px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <AnimatePresence>
                    {customers.map((c, i) => (
                      <motion.tr
                        key={c.customer_id}
                        initial={{ opacity: 0 }}
                        animate={{ opacity: 1 }}
                        exit={{ opacity: 0, x: 20 }}
                        transition={{ delay: i * 0.02 }}
                        className="border-b border-slate-100 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800/40 transition-colors"
                      >
                        <td className="px-5 py-4 text-sm text-slate-400 dark:text-zinc-500">
                          {c.created_date ? new Date(c.created_date).toLocaleDateString() : '—'}
                        </td>
                        <td className="px-5 py-4">
                          <div className="font-semibold text-[15px] text-slate-800 dark:text-zinc-100">{c.first_name} {c.last_name}</div>
                          <div className="text-sm text-slate-400 dark:text-zinc-500">{c.customer_id} · {c.country}</div>
                        </td>
                        <td className="px-5 py-4 hidden md:table-cell">
                          <div className="text-sm text-slate-700 dark:text-zinc-300">{c.email || '—'}</div>
                          {c.phone && (
                            <a href={`https://wa.me/${c.phone.replace(/\D/g, '')}`} target="_blank" rel="noreferrer"
                              className="text-green-600 text-sm hover:text-green-700 flex items-center gap-1 mt-0.5">
                              <MessageCircle size={11} />{c.phone}
                            </a>
                          )}
                        </td>
                        <td className="px-5 py-4 hidden lg:table-cell max-w-[200px]">
                          <div className="text-sm text-slate-700 dark:text-zinc-300 truncate">{c.projects?.[0]?.project_name ?? '—'}</div>
                          {c.projects?.[0]?.priority_level && (
                            <span className="text-sm text-slate-400">{c.projects[0].priority_level}</span>
                          )}
                        </td>
                        <td className="px-5 py-4">
                          <select
                            value={c.lead_status}
                            onChange={e => handleStatusChange(c.customer_id, e.target.value)}
                            disabled={updatingId === c.customer_id}
                            className={`text-sm font-semibold px-3 py-1.5 rounded-xl border-0 cursor-pointer appearance-none ${STATUS_COLORS[c.lead_status] ?? 'bg-slate-100 text-slate-600'}`}
                          >
                            {LEAD_STATUSES.map(s => (
                              <option key={s} value={s}>{s}</option>
                            ))}
                          </select>
                        </td>
                        <td className="px-5 py-4">
                          <div className="flex items-center justify-end gap-2">
                            <button
                              onClick={() => handleMoveToTrash(c.customer_id)}
                              disabled={updatingId === c.customer_id}
                              className="p-2 text-slate-400 dark:text-zinc-500 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/30 rounded-xl transition disabled:opacity-40"
                              title="Move to trash"
                            >
                              <Trash2 size={15} />
                            </button>
                          </div>
                        </td>
                      </motion.tr>
                    ))}
                  </AnimatePresence>
                </tbody>
              </table>
            </div>
          </div>
        )}
      </div>
    </div>
  )
}
