import { NavLink, useNavigate } from 'react-router-dom'
import { motion } from 'framer-motion'
import {
  LayoutDashboard,
  GitBranch,
  Inbox,
  CalendarCheck,
  Trash2,
  Download,
  LogOut,
  Menu,
  X,
  Sun,
  Moon,
  Sparkles,
} from 'lucide-react'
import { useState, useEffect } from 'react'
import { getTrashStats, getPendingLeadsCount } from '../api/client'
import { useTheme } from '../context/ThemeContext'
import clsx from 'clsx'

const navItems = [
  { to: '/dashboard',      label: 'Dashboard',      icon: LayoutDashboard },
  { to: '/pipeline',       label: 'Pipeline',        icon: GitBranch },
  { to: '/pending-leads',  label: 'Lead Inbox',      icon: Inbox,   badge: 'pending' },
  { to: '/followup-board', label: 'Follow-ups',      icon: CalendarCheck },
  { to: '/ai-analysis',    label: 'AI Analysis',     icon: Sparkles },
  { to: '/trash',          label: 'Trash',           icon: Trash2,  badge: 'trash' },
  { to: '/export',         label: 'Export / Import', icon: Download },
]

export default function Sidebar() {
  const navigate = useNavigate()
  const { toggle, isDark } = useTheme()
  const [collapsed, setCollapsed] = useState(false)
  const [trashCount, setTrashCount] = useState(0)
  const [pendingCount, setPendingCount] = useState(0)

  useEffect(() => {
    async function loadCounts() {
      try {
        const [t, p] = await Promise.all([getTrashStats(), getPendingLeadsCount()])
        setTrashCount(t.data?.stats?.total_trashed ?? 0)
        setPendingCount(p.data?.count ?? 0)
      } catch { /* silent */ }
    }
    loadCounts()
    const id = setInterval(loadCounts, 30_000)
    return () => clearInterval(id)
  }, [])

  const getBadge = (key?: string) => {
    if (key === 'trash') return trashCount
    if (key === 'pending') return pendingCount
    return 0
  }

  return (
    <motion.aside
      animate={{ width: collapsed ? 68 : 260 }}
      transition={{ type: 'spring', stiffness: 300, damping: 30 }}
      className="relative flex flex-col shrink-0 z-10 border-r border-slate-200 dark:border-zinc-800/60"
      style={{
        background: isDark
          ? 'linear-gradient(180deg, #09090b 0%, #0f0f12 50%, #111116 100%)'
          : '#ffffff',
        boxShadow: isDark ? 'none' : '2px 0 12px 0 rgba(124,58,237,0.07)',
      }}
    >
      {/* Toggle collapse button */}
      <button
        onClick={() => setCollapsed(!collapsed)}
        className="absolute -right-3.5 top-6 bg-violet-600 hover:bg-violet-500 rounded-full p-1.5 shadow-lg shadow-violet-900/50 transition-colors z-20 border border-violet-500/30"
      >
        {collapsed ? <Menu size={13} /> : <X size={13} />}
      </button>

      {/* Brand */}
      <div className={`flex items-center gap-3 px-5 py-6 border-b ${isDark ? 'border-white/5' : 'border-slate-100'}`}>
        <img src="/app/lo.png" alt="Logo" className="w-9 h-9 rounded-xl object-contain shrink-0" />
        {!collapsed && (
          <motion.div initial={{ opacity: 0 }} animate={{ opacity: 1 }}>
            <div className={`font-bold text-base leading-tight ${isDark ? 'text-white' : 'text-slate-800'}`}>Handwriters Publications</div>
            <div className={`text-xs mt-0.5 ${isDark ? 'text-violet-300/60' : 'text-violet-500'}`}>Lead Management</div>
          </motion.div>
        )}
      </div>

      {/* Nav */}
      <nav className="flex-1 py-4 overflow-y-auto">
        {navItems.map(({ to, label, icon: Icon, badge }) => {
          const count = getBadge(badge)
          return (
            <NavLink
              key={to}
              to={to}
              className={({ isActive }) =>
                clsx(
                  'flex items-center gap-3 px-4 py-3.5 mx-2 rounded-xl text-sm font-medium transition-all duration-200 relative',
                  isActive
                    ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white shadow-lg shadow-violet-900/50'
                    : isDark
                      ? 'text-zinc-400 hover:bg-white/[0.06] hover:text-white'
                      : 'text-slate-500 hover:bg-violet-50 hover:text-violet-700'
                )
              }
            >
              <Icon size={20} className="shrink-0" />
              {!collapsed && (
                <motion.span
                  initial={{ opacity: 0 }}
                  animate={{ opacity: 1 }}
                  className="truncate flex-1"
                >
                  {label}
                </motion.span>
              )}
              {!collapsed && count > 0 && (
                <span className="ml-auto bg-red-500 text-white text-xs font-bold rounded-full min-w-[20px] h-5 flex items-center justify-center px-1.5">
                  {count}
                </span>
              )}
              {collapsed && count > 0 && (
                <span className="absolute top-1 right-1 bg-red-500 text-white text-[9px] font-bold rounded-full w-4 h-4 flex items-center justify-center">
                  {count > 99 ? '99+' : count}
                </span>
              )}
            </NavLink>
          )
        })}
      </nav>

      {/* Bottom actions */}
      <div className={`p-3 border-t space-y-1 ${isDark ? 'border-white/5' : 'border-slate-100'}`}>
        {/* Dark mode toggle */}
        <button
          onClick={toggle}
          className={clsx(
            'flex items-center gap-3 w-full px-4 py-3 rounded-xl text-sm font-medium transition-all',
            isDark
              ? 'text-amber-300/80 hover:bg-amber-500/10 hover:text-amber-300'
              : 'text-slate-500 hover:bg-violet-50 hover:text-violet-700'
          )}
          title={isDark ? 'Switch to light mode' : 'Switch to dark mode'}
        >
          {isDark ? <Sun size={20} className="shrink-0" /> : <Moon size={20} className="shrink-0" />}
          {!collapsed && (
            <motion.span initial={{ opacity: 0 }} animate={{ opacity: 1 }}>
              {isDark ? 'Light Mode' : 'Dark Mode'}
            </motion.span>
          )}
        </button>

        {/* Logout */}
        <button
          onClick={() => {
            fetch('/pages/logout.php').finally(() => navigate('/login'))
          }}
          className={`flex items-center gap-3 w-full px-4 py-3 rounded-xl text-sm font-medium transition-all ${isDark ? 'text-zinc-400 hover:bg-red-600/15 hover:text-red-400' : 'text-slate-500 hover:bg-red-50 hover:text-red-500'}`}
        >
          <LogOut size={20} className="shrink-0" />
          {!collapsed && (
            <motion.span initial={{ opacity: 0 }} animate={{ opacity: 1 }}>
              Logout
            </motion.span>
          )}
        </button>
      </div>
    </motion.aside>
  )
}
