---
name: cloud-skill
description: Unified Laravel Cloud CLI skill covering common workflows.
runner: opencode/claude
inputs:
  action:
    type: enum
    values: [ship, deploy, provision-env, env-vars, database, cache, websockets, logs]
    default: provision-env
  repo_path:
    type: path
    default: .
  app_name:
    type: string
    default: from_git_remote
  region:
    type: string
    default: env:LARAVEL_CLOUD_REGION|us-east-2
  environment_name:
    type: string
    default: git_branch
  branch:
    type: string
    default: git_branch
  env_var_mode:
    type: enum
    values: [append, set, replace]
    default: set
  db_action:
    type: enum
    values: [create, snapshot, restore, list]
    default: create
  cache_action:
    type: enum
    values: [create, update, delete, list]
    default: create
  websocket_action:
    type: enum
    values: [create, update, delete, list]
    default: create
guardrails:
  - "Abort if LARAVEL_CLOUD_API_KEY is missing."
  - "Confirm before creating any billable resources (db/cache/websocket)."
  - "Confirm before replacing env vars when env_var_mode=replace."
  - "Abort if repo has no remote or app name cannot be derived."
---
 Skill: Cloud Skill
 Purpose
A single entry point for common Laravel Cloud CLI workflows. Uses repo signals (`composer.json`, `.env`, `.env.example`) to infer resources and flags.
 Required Env Vars
- `LARAVEL_CLOUD_API_KEY` (in app `.env`, never committed)
Optional:
- `LARAVEL_CLOUD_REGION`
- `LARAVEL_CLOUD_APP_NAME`
 Shared Preflight (all actions)
- Verify auth using `LARAVEL_CLOUD_API_KEY`.
- Resolve repo/app context from `repo_path`.
- Derive `app_name`, `environment_name`, `branch`.
- Load `composer.json` and `.env.example` (fallback `.env`).
 Dependency-Driven Flags (composer.json)
- `laravel/octane` -> enable `uses_octane`
- `inertiajs/inertia-laravel` -> enable `uses_inertia_ssr`
- `laravel/reverb` -> enable websocket cluster + application
- `laravel/horizon` -> enable `uses_scheduler`
 Env-Driven Resources (.env / .env.example)
- `DB_CONNECTION` -> create database cluster + database
- `CACHE_STORE` -> create cache if not `file`/`array`/`null`
- `BROADCAST_CONNECTION` or any `REVERB_*` -> create websocket cluster + application
---
 Action: ship
1) Create or select app  
2) Create environment  
3) Enable detected features  
4) Provision detected resources  
5) Push env vars  
6) Deploy and optionally open logs
Commands (typical):
- `cloud application:list`
- `cloud application:create --name --region`
- `cloud environment:create`
- `cloud instance:update`
- `cloud database-cluster:create`, `cloud database:create`
- `cloud cache:create`
- `cloud websocket-cluster:create`, `cloud websocket-application:create`
- `cloud environment:variables`
- `cloud deploy`
---
 Action: deploy
- `cloud deploy`
---
 Action: provision-env
1) Create or select app  
2) Create environment  
3) Enable detected features  
4) Provision detected resources  
5) Push env vars  
6) Output environment URL
Commands (typical):
- `cloud application:list`
- `cloud application:create --name --region`
- `cloud environment:create`
- `cloud instance:update`
- `cloud database-cluster:create`, `cloud database:create`
- `cloud cache:create`
- `cloud websocket-cluster:create`, `cloud websocket-application:create`
- `cloud environment:variables`
---
 Action: env-vars
- Append/set/replace env vars
- `cloud environment:variables <env_id> --action=<env_var_mode> --key=<key> --value=<value>`
  - If batch mode is supported, use batch.
---
 Action: database
- Based on `db_action`:
  - `create`: `cloud database-cluster:create` + `cloud database:create`
  - `snapshot`: `cloud database-snapshot:create`
  - `restore`: `cloud database-restore:create`
  - `list`: `cloud database-cluster:list` or `cloud database:list`
---
 Action: cache
- Based on `cache_action`:
  - `create`: `cloud cache:create`
  - `update`: `cloud cache:update`
  - `delete`: `cloud cache:delete`
  - `list`: `cloud cache:list`
---
 Action: websockets
- Based on `websocket_action`:
  - `create`: `cloud websocket-cluster:create` + `cloud websocket-application:create`
  - `update`: `cloud websocket-cluster:update` / `cloud websocket-application:update`
  - `delete`: `cloud websocket-cluster:delete` / `cloud websocket-application:delete`
  - `list`: `cloud websocket-cluster:list` / `cloud websocket-application:list`
---
 Action: logs
- `cloud environment:logs`
---
 Output
- Environment URL (if applicable)
- Resource IDs (db/cache/websocket)
- Enabled feature flags
- Suggested next steps (`cloud deploy`, `cloud environment:logs`)