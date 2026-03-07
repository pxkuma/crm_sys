import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom'
import { Toaster } from 'react-hot-toast'
import { ThemeProvider } from './context/ThemeContext'
import Login from './pages/Login'
import ForgotPassword from './pages/ForgotPassword'
import ResetPassword from './pages/ResetPassword'
import Dashboard from './pages/Dashboard'
import Pipeline from './pages/Pipeline'
import PipelineDetail from './pages/PipelineDetail'
import PendingLeads from './pages/PendingLeads'
import FollowupBoard from './pages/FollowupBoard'
import TrashLeads from './pages/TrashLeads'
import ExportData from './pages/ExportData'
import SentimentAnalysis from './pages/SentimentAnalysis'
import Layout from './components/Layout'

export default function App() {
  return (
    <ThemeProvider>
      <BrowserRouter basename="/app">
        <Toaster position="top-right" toastOptions={{ duration: 3500 }} />
        <Routes>
          {/* Public routes */}
          <Route path="/login" element={<Login />} />
          <Route path="/forgot-password" element={<ForgotPassword />} />
          <Route path="/reset-password" element={<ResetPassword />} />

          {/* Protected routes with sidebar layout */}
          <Route element={<Layout />}>
            <Route path="/" element={<Navigate to="/dashboard" replace />} />
            <Route path="/dashboard" element={<Dashboard />} />
            <Route path="/pipeline" element={<Pipeline />} />
            <Route path="/pipeline/:status" element={<PipelineDetail />} />
            <Route path="/pending-leads" element={<PendingLeads />} />
            <Route path="/followup-board" element={<FollowupBoard />} />
            <Route path="/trash" element={<TrashLeads />} />
            <Route path="/export" element={<ExportData />} />
            <Route path="/ai-analysis" element={<SentimentAnalysis />} />
          </Route>

          <Route path="*" element={<Navigate to="/dashboard" replace />} />
        </Routes>
      </BrowserRouter>
    </ThemeProvider>
  )
}
