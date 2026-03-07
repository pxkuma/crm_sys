import { useEffect, useState } from 'react'
import { motion, AnimatePresence } from 'framer-motion'
import { Inbox, RefreshCw, CheckCircle, XCircle, Clock, List } from 'lucide-react'
import toast from 'react-hot-toast'
import { getPendingLeadsInbox, approvePendingLead, dismissPendingLead } from '../api/client'

type FilterType = 'pending' | 'approved' | 'dismissed' | 'all'

interface PendingLead {
  id: number
  name: string
  email: string
  whatsapp: string
  subject: string
  indexing: string
  message: string
  submitted_at: string
  status: string
  source_ip?: string
  processed_at?: string | null
  customer_id?: string | null
}

const TABS: { key: FilterType; label: string; icon: React.ReactNode; color: string }[] = [
  { key: 'pending',   label: 'Pending',   icon: <Clock size={14} />,       color: 'text-amber-600' },
  { key: 'approved',  label: 'Approved',  icon: <CheckCircle size={14} />, color: 'text-green-600' },
  { key: 'dismissed', label: 'Dismissed', icon: <XCircle size={14} />,     color: 'text-slate-500' },
  { key: 'all',       label: 'All',       icon: <List size={14} />,        color: 'text-blue-600'  },
]

export default function PendingLeads() {
  const [filter, setFilter] = useState<FilterType>('pending')
  const [leads, setLeads] = useState<PendingLead[]>([])
  const [loading, setLoading] = useState(true)
  const [actionId, setActionId] = useState<number | null>(null)

  // Approve modal state
  const [approveLead, setApproveLead] = useState<PendingLead | null>(null)
  const [dismissLead, setDismissLead] = useState<PendingLead | null>(null)

  async function load(f: FilterType = filter) {
    setLoading(true)
    try {
      const res = await getPendingLeadsInbox(f)
      setLeads(res.data?.leads ?? [])
    } catch { toast.error('Failed to load leads') }
    finally { setLoading(false) }
  }

  useEffect(() => { load() }, [filter])

  async function confirmApprove() {
    if (!approveLead) return
    setActionId(approveLead.id)
    try {
      const res = await approvePendingLead(approveLead.id)
      if (res.data?.success) {
        toast.success('Lead added to CRM!')
        setApproveLead(null)
        load()
      } else {
        toast.error(res.data?.message ?? 'Failed')
      }
    } catch { toast.error('Error') }
    finally { setActionId(null) }
  }

  async function confirmDismiss() {
    if (!dismissLead) return
    setActionId(dismissLead.id)
    try {
      const res = await dismissPendingLead(dismissLead.id)
      if (res.data?.success) {
        toast.success('Lead dismissed')
        setDismissLead(null)
        load()
      } else {
        toast.error(res.data?.message ?? 'Failed')
      }
    } catch { toast.error('Error') }
    finally { setActionId(null) }
  }

  const statusBadge = (status: string) => {
    const map: Record<string, string> = {
      pending:   'bg-amber-100 text-amber-700',
      approved:  'bg-green-100 text-green-700',
      dismissed: 'bg-slate-100 text-slate-600',
    }
    return map[status] ?? 'bg-slate-100 text-slate-600'
  }

  return (
    <div className="p-6 lg:p-8 bg-[#f7f7fb] dark:bg-[#09090b] min-h-screen transition-colors">
      {/* Header */}
      <motion.div initial={{ opacity: 0, y: -16 }} animate={{ opacity: 1, y: 0 }} className="flex justify-between items-start mb-6">
        <div>
          <h1 className="text-2xl font-bold text-slate-800 dark:text-zinc-100 flex items-center gap-2">
            <Inbox size={22} className="text-orange-500" /> Lead Inbox
          </h1>
          <p className="text-slate-500 dark:text-zinc-400 mt-1">Form submissions from the landing page waiting for review</p>
        </div>
        <button onClick={() => load()} className="flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 text-sm rounded-xl shadow-sm transition">
          <RefreshCw size={14} /> Refresh
        </button>
      </motion.div>

      {/* Tabs */}
      <div className="flex gap-1 mb-6 bg-slate-100 dark:bg-zinc-800 p-1 rounded-xl w-fit">
        {TABS.map(tab => (
          <button
            key={tab.key}
            onClick={() => setFilter(tab.key)}
            className={`flex items-center gap-1.5 px-4 py-2 rounded-lg text-sm font-medium transition-all ${
              filter === tab.key ? 'bg-white dark:bg-zinc-700 shadow text-slate-800 dark:text-zinc-100' : 'text-slate-500 dark:text-zinc-400 hover:text-slate-700 dark:hover:text-zinc-200'
            }`}
          >
            <span className={tab.color}>{tab.icon}</span>
            {tab.label}
          </button>
        ))}
      </div>

      {/* Content */}
      {loading ? (
        <div className="space-y-3">
          {Array.from({ length: 5 }).map((_, i) => (
            <div key={i} className="h-16 bg-slate-200 rounded-xl animate-pulse" />
          ))}
        </div>
      ) : leads.length === 0 ? (
        <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="text-center py-20 bg-white dark:bg-[#111114] rounded-2xl border border-slate-200 dark:border-zinc-800">
          <Inbox size={40} className="mx-auto text-slate-300 dark:text-zinc-600 mb-3" />
          <p className="text-slate-500 dark:text-zinc-400">No leads in this category</p>
        </motion.div>
      ) : (
          <div className="bg-white dark:bg-[#111114] rounded-2xl shadow-sm border border-slate-200 dark:border-zinc-800 overflow-hidden">
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="bg-slate-50 dark:bg-[#18181b] border-b border-slate-200 dark:border-zinc-800">
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">#</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Name</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden md:table-cell">Email</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden md:table-cell">WhatsApp</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden lg:table-cell">Subject</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden lg:table-cell">Indexing</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider hidden xl:table-cell">Submitted</th>
                  <th className="text-left px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Status</th>
                  <th className="text-right px-5 py-4 text-xs font-semibold text-slate-500 dark:text-zinc-400 uppercase tracking-wider">Actions</th>
                </tr>
              </thead>
              <tbody>
                <AnimatePresence>
                  {leads.map((lead, i) => (
                    <motion.tr
                      key={lead.id}
                      initial={{ opacity: 0 }}
                      animate={{ opacity: 1 }}
                      transition={{ delay: i * 0.03 }}
                      className="border-b border-slate-100 dark:border-zinc-800 hover:bg-slate-50 dark:hover:bg-zinc-800/40 transition-colors"
                    >
                      <td className="px-5 py-4 text-slate-400 dark:text-zinc-500">{i + 1}</td>
                      <td className="px-5 py-4 font-semibold text-[15px] text-slate-800 dark:text-zinc-100">{lead.name}</td>
                      <td className="px-5 py-4 text-sm text-slate-600 dark:text-zinc-300 hidden md:table-cell">{lead.email || '—'}</td>
                      <td className="px-5 py-4 text-sm text-slate-600 dark:text-zinc-300 hidden md:table-cell">
                        {lead.whatsapp ? (
                          <a href={`https://wa.me/${lead.whatsapp.replace(/\D/g, '')}`} target="_blank" rel="noreferrer" className="text-green-600 hover:text-green-700 font-medium">
                            {lead.whatsapp}
                          </a>
                        ) : '—'}
                      </td>
                      <td className="px-5 py-4 hidden lg:table-cell max-w-[200px] truncate text-sm text-slate-600 dark:text-zinc-300">{lead.subject || '—'}</td>
                      <td className="px-5 py-4 hidden lg:table-cell">
                        {lead.indexing && (
                          <span className="px-3 py-1 bg-violet-50 dark:bg-violet-950/40 text-violet-700 dark:text-violet-300 text-sm rounded-lg">{lead.indexing}</span>
                        )}
                      </td>
                      <td className="px-5 py-4 text-slate-400 dark:text-zinc-500 text-sm hidden xl:table-cell">
                        {lead.submitted_at ? new Date(lead.submitted_at).toLocaleDateString() : '—'}
                      </td>
                      <td className="px-5 py-4">
                        <span className={`px-3 py-1.5 text-sm rounded-xl font-medium capitalize ${statusBadge(lead.status)}`}>
                          {lead.status}
                        </span>
                      </td>
                      <td className="px-5 py-4">
                        {lead.status === 'pending' && (
                          <div className="flex items-center justify-end gap-2">
                            <button
                              onClick={() => setApproveLead(lead)}
                              disabled={actionId === lead.id}
                              className="flex items-center gap-1.5 px-4 py-2 bg-green-50 dark:bg-green-950/30 hover:bg-green-100 dark:hover:bg-green-950/60 text-green-700 dark:text-green-400 text-sm font-semibold rounded-xl transition"
                            >
                              <CheckCircle size={13} /> Approve
                            </button>
                            <button
                              onClick={() => setDismissLead(lead)}
                              disabled={actionId === lead.id}
                              className="flex items-center gap-1.5 px-4 py-2 bg-slate-50 dark:bg-zinc-800 hover:bg-slate-100 dark:hover:bg-zinc-700 text-slate-600 dark:text-zinc-300 text-sm font-semibold rounded-xl transition"
                            >
                              <XCircle size={13} /> Dismiss
                            </button>
                          </div>
                        )}
                      </td>
                    </motion.tr>
                  ))}
                </AnimatePresence>
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* Approve Modal */}
      <AnimatePresence>
        {approveLead && (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }}
            className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4"
            onClick={e => e.target === e.currentTarget && setApproveLead(null)}
          >
            <motion.div initial={{ scale: 0.9, y: 20 }} animate={{ scale: 1, y: 0 }} exit={{ scale: 0.9, y: 20 }}
              className="bg-white dark:bg-[#111114] rounded-2xl shadow-2xl w-full max-w-lg"
            >
              <div className="p-6 border-b border-slate-200 dark:border-zinc-800" style={{ background: 'linear-gradient(135deg,#7c3aed,#4f46e5)' }}>
                <h2 className="text-white text-lg font-semibold flex items-center gap-2">
                  <CheckCircle size={20} /> Add Lead to CRM
                </h2>
              </div>
              <div className="p-6 grid grid-cols-2 gap-4 text-sm">
                {[
                  ['Name', approveLead.name],
                  ['Email', approveLead.email],
                  ['WhatsApp', approveLead.whatsapp],
                  ['Subject', approveLead.subject],
                  ['Indexing', approveLead.indexing],
                  ['Message', approveLead.message],
                ].map(([label, value]) => (
                  <div key={label}>
                    <p className="text-xs text-slate-400 dark:text-zinc-500 font-semibold uppercase mb-1">{label}</p>
                    <p className="text-slate-700 dark:text-zinc-200">{value || '—'}</p>
                  </div>
                ))}
              </div>
              <div className="px-6 pb-6 flex justify-end gap-3">
                <button onClick={() => setApproveLead(null)} className="px-4 py-2 bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-slate-700 dark:text-zinc-300 text-sm rounded-xl transition">Cancel</button>
                <button onClick={confirmApprove} className="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-xl transition">
                  <CheckCircle size={14} className="inline mr-1.5" />Add to CRM
                </button>
              </div>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Dismiss Modal */}
      <AnimatePresence>
        {dismissLead && (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} exit={{ opacity: 0 }}
            className="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4"
            onClick={e => e.target === e.currentTarget && setDismissLead(null)}
          >
            <motion.div initial={{ scale: 0.9 }} animate={{ scale: 1 }} exit={{ scale: 0.9 }}
              className="bg-white dark:bg-[#111114] rounded-2xl shadow-2xl w-full max-w-sm p-6"
            >
              <h2 className="text-lg font-semibold text-slate-800 dark:text-zinc-100 mb-3">Dismiss Lead</h2>
              <p className="text-slate-600 dark:text-zinc-400 text-sm mb-6">
                Dismiss <strong>{dismissLead.name}</strong>? The lead will be kept as <em>dismissed</em> for reference.
              </p>
              <div className="flex justify-end gap-3">
                <button onClick={() => setDismissLead(null)} className="px-4 py-2 bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-slate-700 dark:text-zinc-300 text-sm rounded-xl transition">Cancel</button>
                <button onClick={confirmDismiss} className="px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-xl transition">Dismiss</button>
              </div>
            </motion.div>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  )
}
