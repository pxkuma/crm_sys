import { useEffect, useState } from 'react'
import type { FormEvent } from 'react'
import { motion } from 'framer-motion'
import { Download, BarChart2, FileText, Calendar } from 'lucide-react'
import ReactApexChart from 'react-apexcharts'
import toast from 'react-hot-toast'
import { getExportStats } from '../api/client'
import type { ExportStats } from '../api/client'

export default function ExportData() {
  const [stats, setStats] = useState<ExportStats | null>(null)
  const [loadingStats, setLoadingStats] = useState(true)
  const [exporting, setExporting] = useState(false)

  const [dateFrom, setDateFrom] = useState('')
  const [dateTo, setDateTo]     = useState('')
  const [exportType, setExportType] = useState('all')
  const [exportFormat, setExportFormat] = useState('csv')

  useEffect(() => {
    async function load() {
      try {
        const res = await getExportStats()
        setStats(res.data?.stats ?? res.data ?? null)
      } catch { /* silent */ }
      finally { setLoadingStats(false) }
    }
    load()
  }, [])

  async function handleExport(e: FormEvent) {
    e.preventDefault()
    setExporting(true)
    try {
      const params = new URLSearchParams({
        export_format: exportFormat,
        export_type: exportType,
        date_from: dateFrom,
        date_to: dateTo,
      })
      const res = await fetch(`/pages/export_data.php?${params}`, {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params,
      })
      if (!res.ok) throw new Error('Export failed')
      const blob = await res.blob()
      const url = URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = `crm_export_${new Date().toISOString().slice(0, 10)}.${exportFormat}`
      a.click()
      URL.revokeObjectURL(url)
      toast.success('Export downloaded!')
    } catch {
      toast.error('Export failed. Please try again.')
    } finally {
      setExporting(false)
    }
  }

  const statusLabels = stats ? Object.keys(stats.lead_status_counts) : []
  const statusSeries = stats ? Object.values(stats.lead_status_counts) : []
  const priorityLabels = stats ? Object.keys(stats.priority_counts) : []
  const prioritySeries = stats ? Object.values(stats.priority_counts) : []

  const statusChartOpts = {
    chart: { type: 'donut' as const },
    labels: statusLabels,
    colors: ['#4e73df', '#1cc88a', '#e74a3b', '#f39c12', '#858796', '#28a745', '#dc3545'],
    legend: { position: 'bottom' as const },
    plotOptions: { pie: { donut: { size: '65%' } } },
    dataLabels: { enabled: true },
  }

  const priorityChartOpts = {
    chart: { type: 'donut' as const },
    labels: priorityLabels,
    colors: ['#e74a3b', '#f39c12', '#1cc88a'],
    legend: { position: 'bottom' as const },
    plotOptions: { pie: { donut: { size: '65%' } } },
    dataLabels: { enabled: true },
  }

  return (
    <div className="p-6 lg:p-8 bg-[#f7f7fb] dark:bg-[#09090b] min-h-screen transition-colors">
      <motion.div initial={{ opacity: 0, y: -16 }} animate={{ opacity: 1, y: 0 }} className="mb-6">
        <h1 className="text-2xl font-bold text-slate-800 dark:text-zinc-100 flex items-center gap-2">
          <Download size={22} className="text-violet-600" /> Export / Import Data
        </h1>
        <p className="text-slate-500 dark:text-zinc-400 mt-1">Export CRM data or import from a spreadsheet</p>
      </motion.div>

      {/* Stats cards */}
      <div className="grid grid-cols-2 md:grid-cols-4 gap-5 mb-8">
        {[
          { label: 'Total Customers', value: stats?.total_customers  ?? '—', icon: FileText,  color: 'text-blue-600',    bg: 'bg-blue-50' },
          { label: 'Total Projects',  value: stats?.total_projects   ?? '—', icon: BarChart2, color: 'text-emerald-600', bg: 'bg-emerald-50' },
          { label: 'Recent Customers',value: stats?.recent_customers ?? '—', icon: Calendar,  color: 'text-amber-600',  bg: 'bg-amber-50' },
          { label: 'Lead Stages',     value: statusLabels.length     || '—', icon: BarChart2, color: 'text-purple-600', bg: 'bg-purple-50' },
        ].map(card => (
          <motion.div key={card.label} initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }}
            className="bg-white dark:bg-[#111114] rounded-2xl border border-slate-200 dark:border-zinc-800 p-5 shadow-sm"
          >
            <div className={`w-12 h-12 ${card.bg} rounded-xl flex items-center justify-center mb-3`}>
              <card.icon size={20} className={card.color} />
            </div>
            <div className="text-2xl font-bold text-slate-800 dark:text-zinc-100">
              {loadingStats ? <div className="h-7 w-12 bg-slate-200 rounded animate-pulse" /> : card.value}
            </div>
            <p className="text-sm text-slate-500 dark:text-zinc-400 mt-0.5">{card.label}</p>
          </motion.div>
        ))}
      </div>

      <div className="grid grid-cols-1 xl:grid-cols-2 gap-6">
        {/* Export form */}
        <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.1 }}
          className="bg-white dark:bg-[#111114] rounded-2xl border border-slate-200 dark:border-zinc-800 shadow-sm p-7"
        >
          <h2 className="text-lg font-semibold text-slate-800 dark:text-zinc-100 mb-5 flex items-center gap-2">
            <Download size={17} className="text-violet-600" /> Export Data
          </h2>
          <form onSubmit={handleExport} className="space-y-4">
            {/* Format */}
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-zinc-300 mb-1.5">Format</label>
              <div className="flex gap-2">
                {['csv', 'excel'].map(f => (
                  <button
                    key={f}
                    type="button"
                    onClick={() => setExportFormat(f)}
                    className={`flex-1 py-3 text-sm font-medium rounded-xl border transition ${
                      exportFormat === f ? 'bg-gradient-to-r from-violet-600 to-indigo-600 text-white border-violet-600' : 'bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 border-slate-200 dark:border-zinc-700 hover:border-violet-300'}
                    }`}
                  >
                    {f.toUpperCase()}
                  </button>
                ))}
              </div>
            </div>

            {/* Export type */}
            <div>
              <label className="block text-sm font-medium text-slate-700 dark:text-zinc-300 mb-1.5">Include</label>
              <select
                value={exportType}
                onChange={e => setExportType(e.target.value)}
                className="w-full border border-slate-200 dark:border-zinc-700 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-violet-500 bg-white dark:bg-zinc-900 dark:text-zinc-100"
              >
                <option value="all">All customers & projects</option>
                <option value="projects_only">Projects only</option>
              </select>
            </div>

            {/* Date range */}
            <div className="grid grid-cols-2 gap-3">
              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1.5">From</label>
                <input type="date" value={dateFrom} onChange={e => setDateFrom(e.target.value)}
                  className="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>
              <div>
                <label className="block text-sm font-medium text-slate-700 mb-1.5">To</label>
                <input type="date" value={dateTo} onChange={e => setDateTo(e.target.value)}
                  className="w-full border border-slate-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>
            </div>

            <motion.button type="submit" disabled={exporting} whileTap={{ scale: 0.97 }}
              className="w-full flex items-center justify-center gap-2 py-3 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-500 hover:to-indigo-500 text-white font-semibold rounded-xl shadow shadow-violet-900/30 transition disabled:opacity-60"
            >
              {exporting
                ? <svg className="animate-spin w-5 h-5" viewBox="0 0 24 24" fill="none"><circle className="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" strokeWidth="4"/><path className="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/></svg>
                : <Download size={16} />}
              {exporting ? 'Generating…' : 'Download Export'}
            </motion.button>
          </form>
        </motion.div>

        {/* Charts */}
        <div className="space-y-6">
          {/* Status donut */}
          {statusSeries.length > 0 && (
            <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.2 }}
              className="bg-white dark:bg-[#111114] rounded-2xl border border-slate-200 dark:border-zinc-800 shadow-sm p-7"
            >
              <h3 className="text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-4">Leads by Status</h3>
              <ReactApexChart
                type="donut"
                options={statusChartOpts}
                series={statusSeries}
                height={270}
              />
            </motion.div>
          )}
          {/* Priority donut */}
          {prioritySeries.length > 0 && (
            <motion.div initial={{ opacity: 0, y: 20 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: 0.3 }}
              className="bg-white dark:bg-[#111114] rounded-2xl border border-slate-200 dark:border-zinc-800 shadow-sm p-7"
            >
              <h3 className="text-sm font-semibold text-slate-700 dark:text-zinc-300 mb-4">Leads by Priority</h3>
              <ReactApexChart
                type="donut"
                options={priorityChartOpts}
                series={prioritySeries}
                height={270}
              />
            </motion.div>
          )}
        </div>
      </div>

    </div>
  )
}
