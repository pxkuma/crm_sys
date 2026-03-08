# Handwriters Publications — CRM

A full-stack lead management CRM built for a real estate publishing company. Tracks leads from first contact through conversion, with a modern React frontend and a PHP/MySQL backend running in Docker.

---

## Screenshots

### Dashboard
![Dashboard](screenshots/dashboard.png)

### AI Sentiment Analysis
![Pipeline](screenshots/pipeline.png)

### Pipeline View
![AI Analysis](screenshots/ai-analysis.png)

### AI Analysis — Results
![AI Analysis Results](screenshots/ai-analysis-results.png)

---

## Features

- **Lead Pipeline** — Visual kanban-style pipeline with 7 stages: New Lead → Qualified → Hot Lead → Pressure Sell → Cold Lead → Converted → Lost
- **Lead Inbox** — Incoming pending leads with approve / dismiss actions
- **Follow-up Board** — Schedule and track follow-ups with due-date reminders
- **AI Sentiment Analysis** — AI-powered lead scoring that classifies leads into pipeline stages based on conversation sentiment, confidence scores and intent tags
- **Bulk Import** — Import leads from CSV or Google Spreadsheet
- **Export / Reports** — Export filtered lead data with stats
- **Trash & Restore** — Soft-delete with full restore support
- **Dark Mode** — Full dark/light theme toggle
- **Single-user Auth** — Secure session-based login with bcrypt password hashing, forgot-password OTP flow and credential rotation

---

## Tech Stack

| Layer | Technology |
|---|---|
| Frontend | React 19 + TypeScript, Vite, Tailwind CSS, Framer Motion |
| Icons | Lucide React |
| Notifications | react-hot-toast |
| Backend | PHP 8 (Apache), MySQL / MariaDB |
| Infrastructure | Docker + Docker Compose |
| Email | SMTP (PHPMailer) for OTP delivery |

---

## Project Structure

```
├── api/                    PHP API endpoints
├── pages/                  PHP server-rendered pages (login, logout, etc.)
├── components/             PHP layout components
├── config/                 DB + credential config (gitignored)
├── react-frontend/         Vite + React app
│   └── src/
│       ├── pages/          Route-level page components
│       ├── components/     Shared UI (Sidebar, Layout, etc.)
│       ├── api/            Fetch client
│       ├── context/        Theme context
│       └── hooks/          Custom hooks
├── app/                    Built React dist (served by backend)
├── screenshots/            App screenshots
├── deploy.sh               Git commit + push + VM deploy
└── push_to_vm.sh           Direct rsync to production VM
```

---

## Getting Started (Local)

### Prerequisites

- Docker & Docker Compose
- Node.js 18+

### 1. Clone and configure

```bash
git clone <repo-url>
cd code
cp config/config-new.php config/config.php
# Edit config/config.php with your DB credentials
```

### 2. Start the backend

```bash
docker compose up -d
```

Backend runs at `http://localhost:8080`

### 3. Start the React dev server

```bash
cd react-frontend
npm install
npm run dev
```

App available at `http://localhost:5173/app/`

> The Vite dev server proxies `/api` and `/pages` to the Docker backend, so cookies and sessions work correctly.

### 4. Default credentials

Login with the credentials stored in `config/credentials.php` (set during initial setup). Credentials can be changed from the app settings.

---

## Deployment

### Build React and sync to VM

```bash
# Rebuild React + push everything to production VM
./push_to_vm.sh --build

# Or just push without rebuilding
./push_to_vm.sh
```

### Preview changes before syncing

```bash
./push_to_vm.sh --dry-run
```

---

## AI Sentiment Analysis

The **AI Analysis** page (`/ai-analysis`) classifies leads by analyzing conversation tone and intent signals. Each lead receives:

- **Sentiment** — Positive / Neutral / Negative
- **Score** — 0–100% sentiment strength bar
- **Stage Classification** — Suggested pipeline stage
- **Intent Tags** — e.g. "High Intent", "Price Sensitive", "Follow-up Ready"
- **Confidence %** — Model confidence in the classification
- **AI Reasoning** — Plain-English explanation of the classification

---

## License

Private / internal use only.
