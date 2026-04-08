# Deskora

> Deskora adalah aplikasi operasi IT terpadu yang menggabungkan ticketing, two-level approval, SLA tracking, asset management, dan async reporting dalam satu workspace yang konsisten.

<p align="left">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=flat-square&logo=laravel&logoColor=white">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white">
  <img alt="React" src="https://img.shields.io/badge/React-18-61DAFB?style=flat-square&logo=react&logoColor=0b0f19">
  <img alt="TypeScript" src="https://img.shields.io/badge/TypeScript-5.x-3178C6?style=flat-square&logo=typescript&logoColor=white">
  <img alt="Inertia" src="https://img.shields.io/badge/Inertia-2.x-9553E9?style=flat-square">
  <img alt="Tailwind" src="https://img.shields.io/badge/Tailwind-3.x-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white">
</p>

## Status Proyek

- `MVP siap dipresentasikan`: alur utama product sudah berjalan end-to-end.
- `Active in development`: kualitas frontend, reporting, dan operasional hardening terus ditingkatkan wave-by-wave.
- `Portfolio-grade`: repo ini dibangun untuk menunjukkan product thinking, arsitektur modular, dan disiplin verification.

## Daftar Isi

- [Kenapa Deskora](#kenapa-deskora)
- [Yang Bisa Dilakukan](#yang-bisa-dilakukan)
- [Arsitektur Sistem](#arsitektur-sistem)
- [Workflow Utama](#workflow-utama)
- [Frontend Workspace](#frontend-workspace)
- [Tech Stack](#tech-stack)
- [Struktur Proyek](#struktur-proyek)
- [Setup Lokal](#setup-lokal)
- [Verifikasi](#verifikasi)
- [Status Saat Ini](#status-saat-ini)
- [Roadmap](#roadmap)
- [Dokumentasi Internal](#dokumentasi-internal)

## Kenapa Deskora

Di banyak tim IT internal, proses operasional masih tersebar di beberapa tempat:

- ticket dibuat di satu tempat
- approval berjalan di chat atau email
- SLA dipantau manual
- asset tidak terhubung rapi ke ticket
- reporting sering dibuat belakangan dan tidak real-time

Deskora dibuat untuk menyatukan alur itu ke dalam satu sistem yang:

- lebih mudah dipantau
- lebih mudah diaudit
- lebih konsisten untuk user operasional
- tetap maintainable secara engineering

Target utamanya bukan sekadar membuat CRUD app, tetapi menunjukkan bagaimana sebuah `modular monolith` bisa dipakai untuk menangani workflow operasional yang nyata dan saling terkait.

## Yang Bisa Dilakukan

### 1. Ticketing Lifecycle
- create ticket
- triage ticket
- assign ticket
- transition status dengan guard yang jelas
- resolve, close, dan reopen ticket

### 2. Two-Level Approval
- approval `L1 -> L2`
- reject dengan alasan
- optimistic locking via `version`
- fallback approver rules untuk kondisi approver tidak tersedia

### 3. SLA Tracking
- SLA policy berbasis `ticket_type + priority`
- first response dan resolution timer
- pause/resume saat `waiting_user` atau `waiting_vendor`
- breach tracking dan dashboard overview

### 4. Asset Management
- inventory list
- detail asset
- assignment ke user atau ticket
- status management (`in_stock`, `in_use`, `maintenance`, `retired`)
- assignment history

### 5. Reporting
- request export secara async
- monitor job status
- open/download hasil ketika siap
- support `PDF` dan `Excel`

### 6. Frontend Workspace Modern
- sidebar navigation desktop-first
- dashboard command center
- list workspace dan detail workspace yang dipisah jelas
- `light`, `dark`, dan `system` mode

## Arsitektur Sistem

Deskora dibangun sebagai `modular monolith` dengan boundary domain yang jelas.

```mermaid
flowchart LR
    U[User Roles\nadmin / technician / user]

    subgraph FE[Frontend - Inertia React TypeScript]
        APP[App Shell\nSidebar + Topbar + Theme System]
        TKT[Tickets Module]
        APR[Approvals Module]
        SLA[SLA Module]
        AST[Assets Module]
        RPT[Reporting Module]
        SHR[Shared UI Primitives]
    end

    subgraph BE[Backend - Laravel 12]
        HTTP[HTTP Controllers]
        WF[Application Workflows]

        subgraph DOM[Domain Modules]
            DT[Tickets]
            DA[Approvals]
            DS[SLA]
            DX[Assets]
            DR[Reporting]
            DU[Users / RBAC]
        end
    end

    subgraph DATA[Data & Infra]
        DB[(SQLite local\nPostgreSQL target)]
        Q[(Database/Redis Queue)]
        EXP[PDF / Excel Export Files]
    end

    U --> APP
    APP --> TKT
    APP --> APR
    APP --> SLA
    APP --> AST
    APP --> RPT
    APP --> SHR

    TKT --> HTTP
    APR --> HTTP
    SLA --> HTTP
    AST --> HTTP
    RPT --> HTTP

    HTTP --> WF
    WF --> DT
    WF --> DA
    WF --> DS
    WF --> DX
    WF --> DR
    WF --> DU

    DT --> DB
    DA --> DB
    DS --> DB
    DX --> DB
    DR --> DB
    DU --> DB

    DR --> Q
    Q --> EXP
```

### Prinsip arsitektur yang dipakai

- `Domain boundary jelas`: ticket, approval, SLA, assets, reporting, dan users tidak dicampur aduk.
- `Application workflow terpisah`: orchestration lintas domain tidak ditaruh di controller.
- `Frontend module-based`: setiap domain punya pages, components, dan adapter sendiri di `resources/js/modules/*`.
- `Incremental evolution`: frontend dirework wave-by-wave, bukan rewrite sekali jalan.

## Workflow Utama

Workflow inti Deskora adalah operasi ticket yang bisa memicu approval dan SLA secara otomatis.

```mermaid
flowchart TD
    A[Ticket Created] --> B[Triaged]
    B --> C{Approval Required?}

    C -- No --> D[In Progress]
    C -- Yes --> E[Approval L1]
    E --> F{L1 Approved?}
    F -- No --> R[Rejected]
    F -- Yes --> G[Approval L2]
    G --> H{L2 Approved?}
    H -- No --> R
    H -- Yes --> D

    D --> I{Needs Pause?}
    I -- Waiting User --> J[Waiting User]
    I -- Waiting Vendor --> K[Waiting Vendor]
    I -- No --> L[Resolved]

    J --> D
    K --> D
    L --> M[Closed]
    M --> N{Reopened?}
    N -- Yes --> O[Reopened]
    O --> B
```

### Kenapa workflow ini penting

- `Approval` bukan fitur terpisah; ia mempengaruhi status ticket secara nyata.
- `SLA` bukan dashboard kosmetik; ia mengikuti lifecycle ticket dan pause/resume states.
- `Assets` juga tidak berdiri sendiri; asset bisa ditautkan ke ticket aktif.
- `Reporting` membaca status operasional dari dataset yang benar-benar dipakai user sehari-hari.

## Frontend Workspace

Frontend Deskora dirework menjadi model workspace yang lebih mudah dibaca dan digunakan.

```mermaid
flowchart LR
    SHELL[App Shell\nSidebar + Topbar + Theme Toggle]
    SHELL --> DASH[Dashboard\nCommand Center]
    SHELL --> LIST[List Workspace\nTickets / Approvals / Assets / Reporting]
    SHELL --> DETAIL[Detail Workspace\nTicket / Approval / Asset]
    SHELL --> THEME[Theme System\nLight / Dark / System]
```

### Pola UI yang dipakai

- `Dashboard`: padat, tapi tetap terkontrol dan mudah discan.
- `List Workspace`: fokus ke filter, hierarchy, empty state, dan CTA primer.
- `Detail Workspace`: ringkasan utama di kiri, action panel jelas di kanan.
- `Theme System`: semantic tokens, bukan hardcoded warna per halaman.

### Hasil frontend rework

- `FE-1`: theme foundation, shared shell, test harness frontend
- `FE-2`: dashboard + navigation workspace
- `FE-3`: tickets + approvals workspace
- `FE-4`: SLA + assets workspace
- `FE-5`: reporting + guest/auth surfaces + QA hardening

## Tech Stack

| Layer | Teknologi |
| --- | --- |
| Backend | Laravel 12, PHP 8.3 |
| Frontend | Inertia.js, React 18, TypeScript |
| Styling | Tailwind CSS |
| Database | SQLite untuk local quickstart, PostgreSQL target runtime |
| Queue / Async | Laravel queue, database queue local, Redis target runtime |
| RBAC | spatie/laravel-permission |
| Export Excel | maatwebsite/excel |
| Export PDF | barryvdh/laravel-dompdf |
| Testing | PHPUnit + Vitest + Testing Library |
| Tooling | Vite, Ziggy, Laravel Breeze |

## Struktur Proyek

```text
app/
  Domain/               # business rules per domain
  Application/          # cross-domain workflows / orchestration
  Infrastructure/       # infra concerns (exports, queue, etc.)
  Http/Controllers/     # web/API entry points
resources/js/
  modules/
    tickets/
    approvals/
    sla/
    assets/
    reporting/
    shared/
  Pages/Auth/           # auth screens
  Layouts/              # app and guest layouts
resources/css/
  app.css               # theme tokens + shared visual foundation
database/
  migrations/
  seeders/
docs/
  runbooks/
  superpowers/specs/
  superpowers/plans/
tests/
  Feature/
  Unit/
```

## Setup Lokal

### Prerequisites
- `PHP 8.3+`
- `Composer 2.9+`
- `Node.js 22+`
- `npm 10+`
- `SQLite` untuk quick local setup

### Install

```bash
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
```

### Run App

```bash
composer run dev
```

Lalu buka:

```text
http://127.0.0.1:8000/login
```

### Default Local Access

- Admin email: `admin@deskora.local`
- Admin password: `password`

Local environment juga menjalankan `DemoDataSeeder` untuk mengisi sample data yang lebih realistis.

## Verifikasi

Command yang paling relevan untuk membuktikan project ini berjalan:

```bash
php artisan test
npm run test:run
npm run build
php artisan queue:work --once
```

Command regresi yang sering dipakai saat development:

```bash
php artisan test tests/Feature/Frontend
php artisan test tests/Feature/Regression/RoleJourneyRegressionTest.php
php artisan test tests/Feature/Tickets tests/Feature/Approvals tests/Feature/SLA tests/Feature/Assets tests/Feature/Reporting
```

## Status Saat Ini

### Yang sudah siap dipresentasikan
- Modular backend dengan workflow domain yang nyata
- Ticketing end-to-end
- Approval `L1/L2`
- SLA lifecycle dan dashboard
- Asset inventory + assignment
- Async reporting flow
- Frontend workspace rework lengkap `FE-1` sampai `FE-5`

### Yang masih active in development
- QA manual lintas semua mode/theme dan semua role
- Cleanup coverage gate frontend agar lebih representatif
- Hardening deployment profile untuk environment yang lebih production-like
- Pengayaan fitur operasional lanjutan

## Roadmap

- Deployment profile untuk VPS / production-like environment
- Business-hours SLA calendar
- Attachment dan komentar ticket
- Audit trail dan observability yang lebih kaya
- Reporting filters yang lebih advanced
- Notifikasi dan event integration
- API/public integration layer bila proyek dikembangkan lebih jauh

## Dokumentasi Internal

- MVP spec: [docs/superpowers/specs/2026-04-07-deskora-design.md](docs/superpowers/specs/2026-04-07-deskora-design.md)
- Frontend rework spec: [docs/superpowers/specs/2026-04-08-deskora-frontend-rework-design.md](docs/superpowers/specs/2026-04-08-deskora-frontend-rework-design.md)
- Frontend rework plan: [docs/superpowers/plans/2026-04-08-deskora-frontend-rework.md](docs/superpowers/plans/2026-04-08-deskora-frontend-rework.md)
- Local setup runbook: [docs/runbooks/local-setup.md](docs/runbooks/local-setup.md)
- QA checklist: [docs/runbooks/qa-checklist.md](docs/runbooks/qa-checklist.md)

## Portfolio Note

Deskora diposisikan sebagai proyek portfolio yang menekankan tiga hal:

- `Product thinking`: fitur dan workflow dirancang untuk masalah operasional yang nyata.
- `Architecture discipline`: modular monolith dengan boundary yang jelas.
- `Execution quality`: development dilakukan wave-by-wave, test-backed, dan diverifikasi secara eksplisit.

Jika Anda melihat repo ini sebagai recruiter, client, atau engineer yang penasaran, inti yang ingin ditunjukkan adalah: project ini bukan sekadar demo CRUD, tetapi MVP yang memang dirancang untuk tumbuh menjadi sistem operasional yang lebih serius.
