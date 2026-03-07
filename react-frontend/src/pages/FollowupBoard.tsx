import { useEffect, useState } from 'react'
import { motion } from 'framer-motion'
import { CalendarCheck, MessageCircle, RefreshCw, Phone } from 'lucide-react'
import toast from 'react-hot-toast'
import { getPendingFollowups } from '../api/client'
import type { FollowupTask } from '../api/client'

// FollowupTask from API: { customer_id, first_name, last_name, phone, follow_up_number, due_date }
// All tasks returned by get_pending_followups.php are by definition 'pending' (due today = pending)

const STATUS_CONFIG: Record<string, { label: string; bg: string; text: string; border: string }> = {
  pending:   { label: 'Pending',   bg: 'bg-red-50',   text: 'text-red-700',   border: 'border-red-200' },
  sent:      { label: 'Sent',      bg: 'bg-amber-50', text: 'text-amber-700', border: 'border-amber-200' },
  responded: { label: 'Responded', bg: 'bg-green-50', text: 'text-green-700', border: 'border-green-200' },
}

export default function FollowupBoard() {
  const [tasks, setTasks] = useState<FollowupTask[]>([])
  const [loading, setLoading] = useState(true)

  async function load() {
    setLoading(true)
    try {
      const res = await getPendingFollowups()
      setTasks(res.data?.tasks ?? [])
    } catch { toast.error('Failed to load follow-ups') }
    finally { setLoading(false) }
  }

  useEffect(() => { load() }, [])

  // Group by customer_id, pick latest follow_up_number per customer
  const latestByCustomer = Object.values(
    tasks.reduce<Record<string, FollowupTask>>((acc, t) => {
      if (!acc[t.customer_id] || t.follow_up_number > acc[t.customer_id].follow_up_number) {
        acc[t.customer_id] = t
      }
      return acc
    }, {})
  )

  const WALink = (phone: string) =>
    `https://api.whatsapp.com/send?phone=${phone.replace(/\D/g, '')}&text=Hello`

  return (
    <div className="p-6 lg:p-8 bg-[#f7f7fb] dark:bg-[#09090b] min-h-screen transition-colors">
      <motion.div initial={{ opacity: 0, y: -16 }} animate={{ opacity: 1, y: 0 }} className="flex justify-between items-start mb-6">
        <div>
          <h1 className="text-2xl font-bold text-slate-800 dark:text-zinc-100 flex items-center gap-2">
            <CalendarCheck size={22} className="text-violet-600" /> Follow-up Board
          </h1>
          <p className="text-slate-500 dark:text-zinc-400 mt-1">Pending follow-ups that need action today</p>
        </div>
        <button onClick={load} className="flex items-center gap-2 px-4 py-2 bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-700 hover:bg-slate-50 dark:hover:bg-zinc-800 text-slate-600 dark:text-zinc-300 text-sm rounded-xl shadow-sm transition">
          <RefreshCw size={14} /> Refresh
        </button>
      </motion.div>

      {/* Stats bar */}
      {!loading && (
        <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="flex gap-4 mb-6">
          <div className={`flex items-center gap-2 px-5 py-3 rounded-xl border ${STATUS_CONFIG.pending.bg} ${STATUS_CONFIG.pending.border}`}>
            <span className={`text-2xl font-bold ${STATUS_CONFIG.pending.text}`}>{latestByCustomer.length}</span>
            <span className={`text-sm ${STATUS_CONFIG.pending.text}`}>Pending follow-ups</span>
          </div>
        </motion.div>
      )}

      {loading ? (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {Array.from({ length: 6 }).map((_, i) => (
            <div key={i} className="h-44 bg-slate-200 rounded-2xl animate-pulse" />
          ))}
        </div>
      ) : latestByCustomer.length === 0 ? (
        <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }} className="text-center py-16 bg-white dark:bg-[#111114] rounded-2xl border border-slate-200 dark:border-zinc-800">
          <CalendarCheck size={40} className="mx-auto text-slate-300 dark:text-zinc-600 mb-3" />
          <h3 className="text-lg font-medium text-slate-500 dark:text-zinc-400">No pending follow-ups</h3>
          <p className="text-slate-400 dark:text-zinc-500 text-sm">All follow-ups are up to date!</p>
        </motion.div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
          {latestByCustomer.map((task, i) => (
            <motion.div
              key={task.customer_id}
              initial={{ opacity: 0, y: 16 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: i * 0.05 }}
              className={`bg-white dark:bg-[#111114] rounded-2xl border-l-4 shadow-sm p-6 hover:shadow-md transition-shadow ${STATUS_CONFIG.pending.border}`}
            >
              {/* Customer */}
              <div className="flex justify-between items-start mb-4">
                <div>
                  <p className="font-semibold text-base text-slate-800 dark:text-zinc-100">{task.first_name} {task.last_name}</p>
                  <p className="text-sm text-slate-400 dark:text-zinc-500">{task.customer_id}</p>
                </div>
                <span className={`px-3 py-1.5 rounded-xl text-sm font-medium border ${STATUS_CONFIG.pending.bg} ${STATUS_CONFIG.pending.text} ${STATUS_CONFIG.pending.border}`}>
                  Pending
                </span>
              </div>

              {/* Follow-up info */}
              <div className="flex gap-3 text-sm mb-5">
                <div className="bg-violet-50 dark:bg-violet-950/40 text-violet-700 dark:text-violet-300 px-3 py-1.5 rounded-xl text-sm font-medium">
                  Follow-up #{task.follow_up_number}
                </div>
              </div>

              {/* Actions */}
              <div className="flex gap-2">
                {task.phone && (
                  <a
                    href={WALink(task.phone)}
                    target="_blank"
                    rel="noreferrer"
                    className="flex items-center gap-1.5 px-4 py-2 bg-green-500 hover:bg-green-600 text-white text-sm font-semibold rounded-xl transition"
                  >
                    <MessageCircle size={13} /> WhatsApp
                  </a>
                )}
                {task.phone && (
                  <a
                    href={`tel:${task.phone}`}
                    className="flex items-center gap-1.5 px-4 py-2 bg-violet-50 dark:bg-violet-950/40 hover:bg-violet-100 dark:hover:bg-violet-950/70 text-violet-700 dark:text-violet-300 text-sm font-semibold rounded-xl transition"
                  >
                    <Phone size={13} /> Call
                  </a>
                )}
              </div>

              {/* Due date */}
              {task.due_date && (
                <p className="text-xs text-slate-400 dark:text-zinc-500 mt-3">
                  Due: {new Date(task.due_date).toLocaleDateString()}
                </p>
              )}
            </motion.div>
          ))}
        </div>
      )}
    </div>
  )
}
