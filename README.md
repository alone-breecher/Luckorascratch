# WalletApp — Complete Setup Guide

## File Structure

```
walletapp/
│
├── .htaccess                   # Security headers, routing, directory blocks
├── setup.sh                    # One-command Ubuntu VPS installer
│
├── sql/
│   ├── schema.sql              # Full database schema + default config
│   └── rate_limits.sql         # Rate limiter table (run after schema.sql)
│
├── includes/                   # !! NOT web-accessible (blocked by .htaccess) !!
│   ├── db.php                  # PDO connection + cfg() helper
│   ├── auth.php                # Session auth for users and admins
│   ├── wallet.php              # All balance operations (credit/debit/transfer)
│   ├── register.php            # User registration logic
│   └── rate_limit.php          # DB-backed rate limiter
│
├── api/                        # User-facing JSON endpoints
│   ├── register.php            # POST — create account
│   ├── login.php               # POST — user login
│   ├── logout.php              # GET  — logout + redirect
│   ├── wallet_info.php         # GET  — balance + last 20 txns + referral stats
│   ├── transfer.php            # POST — user-to-user transfer
│   ├── deposit.php             # POST — submit deposit request
│   ├── withdraw.php            # POST — submit withdrawal request
│   ├── txn_history.php         # GET  — paginated transaction history
│   ├── lookup_user.php         # GET  — verify recipient by phone
│   └── config_public.php       # GET  — safe config values for JS
│
├── admin/
│   ├── index.php               # Admin dashboard (single-page app)
│   ├── login.php               # Admin login page
│   └── api/
│       ├── action.php          # POST — approve/reject deposit or withdrawal
│       ├── config.php          # POST — update platform config (superadmin only)
│       ├── users.php           # POST — search/credit/debit/agent level/toggle
│       ├── list.php            # GET  — feeds all admin tables
│       ├── stats.php           # GET  — dashboard summary numbers
│       └── logout.php          # POST — admin logout
│
├── login.php                   # User login + register page
├── dashboard.php               # User home — balance, quick actions, txn list
├── transfer.php                # Dedicated transfer page with live recipient lookup
├── deposit.php                 # Deposit page with method selector + instructions
├── withdraw.php                # Withdrawal page with dynamic account fields
└── history.php                 # Full paginated transaction history
```

---

## Quick Install (Ubuntu VPS)

```bash
# 1. Upload walletapp/ folder to your server at /tmp/walletapp/
scp -r walletapp/ user@your-server:/tmp/

# 2. SSH in and run the setup script
ssh user@your-server
sudo bash /tmp/walletapp/setup.sh yourdomain.com

# 3. Add HTTPS (strongly recommended)
sudo apt install certbot python3-certbot-apache -y
sudo certbot --apache -d yourdomain.com
```

That's it. The script:
- Installs Apache, PHP 8.2, MySQL
- Creates the database and a dedicated DB user with a random password
- Imports both SQL files
- Deploys files to `/var/www/walletapp`
- Sets correct file permissions
- Creates the Apache VirtualHost
- Saves credentials to `/root/walletapp_credentials.txt`

---

## First Steps After Install

### 1. Change admin password
Log in at `/admin/` with `superadmin / Admin@1234`, then change your password.

### 2. Update your payment details
Edit `deposit.php` and update these values to your real accounts:

```php
// UPI ID
value="yourname@upi"

// Bank account
value="000123456789"   // account number
value="SBIN0001234"    // IFSC

// USDT TRC20 address
value="TYOUR_TRC20_ADDRESS_HERE"
```

### 3. Configure fees and limits
Log in to admin → Config tab and adjust:

| Setting | Default | Description |
|---|---|---|
| transfer_fee_pct | 2.00 | % fee on user-to-user transfers |
| withdrawal_fee_pct | 1.50 | % fee on withdrawals |
| min_deposit | 100 | Minimum deposit amount |
| max_deposit | 500000 | Maximum deposit amount |
| min_withdrawal | 200 | Minimum withdrawal |
| max_withdrawal | 100000 | Maximum per withdrawal |
| referral_deposit_bonus | 50 | Fixed bonus to referrer on first deposit |
| agent_l1_deposit_pct | 2.00 | L1 agent commission % on deposits |
| agent_l2_deposit_pct | 1.00 | L2 agent commission % on deposits |
| agent_l1_withdraw_pct | 1.00 | L1 commission on withdrawals |
| agent_l2_withdraw_pct | 0.50 | L2 commission on withdrawals |
| agent_l1_transfer_pct | 0.50 | L1 commission on transfers |
| agent_l2_transfer_pct | 0.25 | L2 commission on transfers |

---

## How the Agent/Referral System Works

1. **User A** registers with referral code of **Agent X** (agent_level=1)
2. Agent X is set as `referred_by` for User A
3. When User A deposits, the system:
   - Walks up the referral chain (max 2 levels)
   - Pays Agent X `agent_l1_deposit_pct`% of the deposit amount
   - If Agent X was referred by Agent Y (level 2), pays Y `agent_l2_deposit_pct`%
   - Same logic applies to withdrawals and transfers
4. **First deposit bonus**: when User A makes their first approved deposit, referrer gets a flat `referral_deposit_bonus` credit

**To promote a user to agent:**
Admin → Users → search → Manage → Set Agent Level = 1 or 2

---

## Database Tables Reference

| Table | Purpose |
|---|---|
| `users` | Accounts, balances, referral chain |
| `wallet_transactions` | Every single balance change — full audit log |
| `deposits` | Deposit requests (pending → approved/rejected) |
| `withdrawals` | Withdrawal requests with fee/net tracking |
| `transfers` | User-to-user transfer log |
| `commissions` | Agent commission payment log |
| `referral_bonuses` | Referral bonus payment log |
| `admins` | Admin accounts (separate from users) |
| `config` | All configurable platform settings |
| `rate_limits` | Anti-abuse rate limiting records |

---

## API Reference (User)

All endpoints return `{"ok": true/false, ...}`.
Auth: session cookie (set by `/api/login.php`).

| Method | Endpoint | Body / Params |
|---|---|---|
| POST | /api/register.php | username, phone, password, referral_code |
| POST | /api/login.php | phone, password |
| GET | /api/logout.php | — |
| GET | /api/wallet_info.php | — |
| POST | /api/transfer.php | receiver_phone, amount |
| POST | /api/deposit.php | amount, method, txn_reference |
| POST | /api/withdraw.php | amount, method, account_detail (JSON string) |
| GET | /api/txn_history.php | type, page, per_page |
| GET | /api/lookup_user.php | phone |
| GET | /api/config_public.php | — |

---

## Admin Role Levels

| Role | Can Do |
|---|---|
| support | View users, view all lists |
| finance | Approve/reject deposits & withdrawals, manual credit/debit |
| superadmin | All of the above + update config, set agent levels, toggle users |

---

## Security Notes

- All SQL uses PDO prepared statements — no raw interpolation
- Passwords hashed with bcrypt (cost=12)
- Sessions: HttpOnly, SameSite=Strict, regenerated on login
- Balance changes wrapped in MySQL transactions with row-level locks (`FOR UPDATE`)
- Rate limiting on transfer (20/hr), lookup (30/min)
- Admin and user sessions are completely separate
- `includes/` directory is blocked from web access via `.htaccess` and Apache config
- Config keys are whitelisted — only known keys can be updated via the API
- Admin roles are enforced server-side on every request

---

## Production Checklist

- [ ] Run `setup.sh` with your real domain
- [ ] Enable HTTPS with Let's Encrypt (`certbot --apache`)
- [ ] Change default admin password
- [ ] Update payment account details in `deposit.php`
- [ ] Set fees and limits in admin Config tab
- [ ] Create dedicated MySQL user (done by setup.sh)
- [ ] Confirm `display_errors = Off` in PHP (done by .htaccess)
- [ ] Set up daily MySQL backups (`mysqldump walletapp | gzip > backup.sql.gz`)
- [ ] Monitor `/var/log/walletapp/php_errors.log`
