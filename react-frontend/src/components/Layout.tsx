import { useEffect, useState } from 'react'
import { Outlet, useNavigate } from 'react-router-dom'
import Sidebar from './Sidebar'

export default function Layout() {
  const navigate = useNavigate()
  const [checked, setChecked] = useState(false)

  useEffect(() => {
    fetch('/api/auth_check.php', { credentials: 'include' })
      .then(r => {
        if (r.status === 401) navigate('/login', { replace: true })
        else setChecked(true)
      })
      .catch(() => navigate('/login', { replace: true }))
  }, [navigate])

  if (!checked) return null   // splash-free blank while checking

  return (
    <div className="flex h-screen bg-[#f7f7fb] dark:bg-[#09090b] overflow-hidden transition-colors duration-300">
      <Sidebar />
      <main className="flex-1 overflow-y-auto">
        <Outlet />
      </main>
    </div>
  )
}
