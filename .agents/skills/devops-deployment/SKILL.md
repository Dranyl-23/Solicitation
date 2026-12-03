---
name: devops-deployment
description: Prepare secure local, staging, and production deployment for the separate Vue frontend and Laravel backend.
---

# DevOps & Deployment Skill

## Environments

Maintain clear local, staging, and production configurations. Use separate credentials and databases. Never copy production secrets into source control.

## Build and deployment

- Install backend dependencies reproducibly.
- Install frontend dependencies from the lockfile.
- Build Vue frontend for production.
- Configure Laravel environment, app key, database, storage, queues, cache, and mail as required.
- Configure HTTPS and correct SPA/API origins.
- Run migrations with a reviewed deployment plan.
- Use Laravel production optimization commands as appropriate.
- Configure private file storage for receipts.
- Configure backups and retention.
- Monitor errors and uptime without logging sensitive donor data.

## Deployment safety

- Confirm backup before schema changes.
- Test restore procedures.
- Do not run destructive database commands in production.
- Do not expose `.env`, debug pages, logs, backups, or private uploads.
- Disable debug mode in production.
- Restrict database/network access.
- Use least privilege for deployment and database accounts.

## Handover checklist

- Production URL and environment documented.
- Admin account provisioned privately.
- Password changed from any temporary credential.
- GCash/Maya/bank instructions entered by owner and verified.
- Donation and receipt workflow tested end-to-end.
- Privacy and donation policies published.
- Backup/restore tested.
- Monitoring and incident contact documented.
