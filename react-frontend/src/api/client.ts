import axios from 'axios'

const api = axios.create({
  baseURL: '/',
  withCredentials: true,
})

// ── 401 interceptor — redirect to login on any unauthenticated response ───────
api.interceptors.response.use(
  res => res,
  err => {
    if (err.response?.status === 401) {
      // Avoid redirect loops if already on login page
      if (!window.location.pathname.includes('/login')) {
        window.location.href = '/app/login'
      }
    }
    return Promise.reject(err)
  },
)

// ── TypeScript Interfaces ─────────────────────────────────────────────────────

export interface Project {
  project_id: number | null
  project_name: string | null
  project_description: string | null
  priority_level: string
  intake_source: string | null
  intake_month: string | null
  project_status: string | null
  project_created_date: string | null
  indexing_type: string | null
}

export interface Customer {
  id: number
  customer_id: string
  first_name: string
  last_name: string
  email: string
  phone: string
  phone_only?: string
  country_code?: string
  country: string
  created_date: string
  status: string
  lead_status: string
  projects: Project[]
  followups: Record<number, 'pending' | 'sent' | 'responded'>
}

export interface PendingLead {
  id: number
  name: string
  email: string
  whatsapp: string
  subject: string
  indexing: string
  message: string
  source_ip: string
  status: 'pending' | 'approved' | 'dismissed'
  submitted_at: string
  processed_at: string | null
  customer_id: string | null
}

export interface PipelineCounts {
  'New Lead': number
  'Qualified': number
  'Hot Lead': number
  'Cold Lead': number
  'Converted': number
  'Lost': number
  [key: string]: number
}

export interface PipelineCustomer {
  customer_id: string
  first_name: string
  last_name: string
  phone: string
  status: string
  lead_status: string
  project_name: string | null
}

export interface FollowupTask {
  customer_id: string
  first_name: string
  last_name: string
  phone: string
  follow_up_number: number
  due_date: string
}

export interface Reminder {
  id: number
  customer_id: string
  project_id: number | null
  reminder_title: string
  reminder_description: string | null
  reminder_date: string
  reminder_time: string
  priority: string
  status: string
  reminder_type: string
  first_name: string
  last_name: string
  project_name: string | null
}

export interface ExportStats {
  total_customers: number
  total_projects: number
  recent_customers: number
  lead_status_counts: Record<string, number>
  priority_counts: Record<string, number>
}

export interface TrashStats {
  total_trashed: number
  total_customers: number
}

export interface FollowupDetail {
  follow_up_number: number
  status: 'pending' | 'sent' | 'responded'
  notes: string | null
  due_date: string
  message_template: string
}

export interface GetCustomersResponse {
  success: boolean
  customers: Customer[]
  total_count: number
  current_page: number
  total_pages: number
  per_page: number
  start_entry: number
  end_entry: number
}

export interface AddCustomerPayload {
  firstName: string
  lastName: string
  email?: string
  countryCode?: string
  phone: string
  country?: string
  customCountry?: string
  customerId?: string
  subject?: string
  indexing?: string
  customIndexing?: string
  intake?: string
  intakeMonth?: string
  leadStatus?: string
  priority?: string
  notes?: string
  nextFollowUp?: string
}

export interface EditCustomerPayload {
  customer_id: string
  project_id?: number | string | null
  firstName: string
  lastName: string
  email?: string
  countryCode?: string
  phone: string
  country?: string
  subject?: string
  indexing?: string
  intake?: string
  intakeMonth?: string
  leadStatus?: string
  priority?: string
  notes?: string
}

// ── Auth ─────────────────────────────────────────────────────────────────────

export const login = (username: string, password: string) => {
  const form = new URLSearchParams({ username, password })
  return api.post<{ success: boolean; message?: string }>('/pages/login.php', form)
}

export const logout = () => api.post('/pages/logout.php')

// ── Customers ────────────────────────────────────────────────────────────────

export const getCustomers = (params?: {
  page?: number
  search?: string
  sort_by?: 'created_date' | 'customer_id' | 'first_name' | 'name' | 'date'
  order?: 'asc' | 'desc'
  statuses?: string[]
}) => api.get<GetCustomersResponse>('/api/get_customers.php', {
  params,
  paramsSerializer: (p: Record<string, unknown>) => {
    const sp = new URLSearchParams()
    Object.entries(p).forEach(([k, v]) => {
      if (Array.isArray(v)) v.forEach((x: unknown) => sp.append(`${k}[]`, String(x)))
      else if (v != null) sp.set(k, String(v))
    })
    return sp.toString()
  },
})

/** GET /api/edit_customer.php?customer_id=X — fetch existing customer for editing */
export const fetchCustomerForEdit = (customerId: string) =>
  api.get<{ success: boolean; customer: Customer }>(
    '/api/edit_customer.php',
    { params: { customer_id: customerId } },
  )

export const addCustomer = (data: AddCustomerPayload) => {
  const form = new URLSearchParams()
  Object.entries(data).forEach(([k, v]) => { if (v != null && v !== '') form.append(k, String(v)) })
  return api.post<{ success: boolean; message: string; customer_id: string; project_id: number }>(
    '/api/add_customer.php', form,
  )
}

export const editCustomer = (data: EditCustomerPayload) => {
  const form = new URLSearchParams()
  Object.entries(data).forEach(([k, v]) => { if (v != null && v !== '') form.append(k, String(v)) })
  return api.post<{ success: boolean; message: string }>('/api/edit_customer.php', form)
}

/** Inline field update — PHP reads $_POST['customer_id'], $_POST['field'], $_POST['value'] */
export const updateCustomerField = (customerId: string, field: string, value: string) => {
  const form = new URLSearchParams({ customer_id: customerId, field, value })
  return api.post<{ success: boolean; message: string }>('/api/update_customer_field.php', form)
}

/** Sends JSON body: { customer_id } */
export const moveToTrash = (customerId: string) =>
  api.post<{ success: boolean; message: string }>('/api/move_to_trash.php', { customer_id: customerId })

export const deleteCustomer = (customerId: string) => {
  const form = new URLSearchParams({ customer_id: customerId })
  return api.post<{ success: boolean; message: string }>('/api/delete_customer.php', form)
}

export const bulkImportCsv = (formData: FormData) =>
  api.post<{ success: boolean; message: string; imported: number; skipped: number; errors: string[] }>(
    '/api/bulk_import_csv.php', formData, { headers: { 'Content-Type': 'multipart/form-data' } },
  )

// ── Pipeline ─────────────────────────────────────────────────────────────────

export const getPipelineCounts = () =>
  api.get<{ success: boolean; counts: PipelineCounts }>('/api/get_pipeline_counts.php')

/** Returns all customers with lead_status grouped — no status filter on this endpoint */
export const getPipelineData = () =>
  api.get<{ success: boolean; customers: PipelineCustomer[] }>('/api/get_pipeline_data.php')

export const getCustomersByStatus = (status: string) =>
  api.get<{ success: boolean; customers: Customer[] }>(
    '/api/get_customers_by_status.php', { params: { status } },
  )

// ── Pending Leads ─────────────────────────────────────────────────────────────

export const getPendingLeadsCount = () =>
  api.get<{ success: boolean; count: number }>('/api/get_pending_leads_count.php')

/** PHP reads $_GET['status'] — use 'status', NOT 'filter' */
export const getPendingLeadsInbox = (status: 'pending' | 'approved' | 'dismissed' | 'all') =>
  api.get<{ success: boolean; leads: PendingLead[]; pending_count: number }>(
    '/api/get_pending_leads_inbox.php', { params: { status } },
  )

/** PHP reads $_POST['id'] — must be form-encoded */
export const approvePendingLead = (id: number) => {
  const form = new URLSearchParams({ id: String(id) })
  return api.post<{ success: boolean; message: string; customer_id: string }>(
    '/api/approve_pending_lead.php', form,
  )
}

/** PHP reads $_POST['id'] — must be form-encoded */
export const dismissPendingLead = (id: number) => {
  const form = new URLSearchParams({ id: String(id) })
  return api.post<{ success: boolean; message: string }>('/api/dismiss_pending_lead.php', form)
}

// ── Follow-ups ────────────────────────────────────────────────────────────────

export const getPendingFollowups = () =>
  api.get<{ success: boolean; tasks: FollowupTask[] }>('/api/get_pending_followups.php')

export const getReminders = () =>
  api.get<{
    success: boolean
    reminders: Reminder[]
    upcoming_reminders: Reminder[]
    overdue: Reminder[]
  }>('/api/get_reminders.php')

/** Accepts JSON body: { customer_id, day, status, notes } */
export const saveFollowup = (data: {
  customer_id: string
  day: number
  status: 'pending' | 'sent' | 'responded'
  notes?: string
}) => api.post<{ success: boolean; message: string }>('/api/save_followup.php', data)

/** GET ?customer_id=X — returns customer + 7-day followup details with WhatsApp templates */
export const getFollowupManager = (customerId: string) =>
  api.get<{ success: boolean; customer: Customer; followups: FollowupDetail[] }>(
    '/api/followup_manager.php', { params: { customer_id: customerId } },
  )

// ── Trash ─────────────────────────────────────────────────────────────────────

export const getTrashLeads = (search?: string) =>
  api.get<{ success: boolean; customers: Customer[] }>(
    '/api/get_trash_leads.php', { params: search ? { search } : undefined },
  )

export const getTrashStats = () =>
  api.get<{ success: boolean; stats: TrashStats }>('/api/get_trash_stats.php')

/** Sends JSON body: { customer_id } */
export const restoreLead = (customerId: string) =>
  api.post<{ success: boolean; message: string }>('/api/restore_lead.php', { customer_id: customerId })

/** Sends JSON body: { customer_id } */
export const permanentDeleteLead = (customerId: string) =>
  api.post<{ success: boolean; message: string }>('/api/permanent_delete_lead.php', { customer_id: customerId })

export const emptyTrash = () =>
  api.post<{ success: boolean; message: string }>('/api/empty_trash.php', {})

// ── Export ────────────────────────────────────────────────────────────────────

export const getExportStats = () =>
  api.get<{ success: boolean; stats: ExportStats }>('/api/get_export_stats.php')

export const fetchSpreadsheetData = (params?: Record<string, unknown>) =>
  api.get('/api/fetch_spreadsheet_data.php', { params })

export const importSpreadsheetData = (data: Record<string, unknown>) =>
  api.post('/api/import_spreadsheet_data.php', data)

// ── Credentials ───────────────────────────────────────────────────────────────

/** PHP reads $_POST['current_password'], $_POST['new_username'], $_POST['new_password'] */
export const changeCredentials = (
  currentPassword: string,
  newUsername: string,
  newPassword: string,
) => {
  const form = new URLSearchParams({
    current_password: currentPassword,
    new_username: newUsername,
    new_password: newPassword,
  })
  return api.post<{ success: boolean; message: string }>('/api/change_credentials.php', form)
}

export default api
