# Moodle Plugin: Local Payment Gate (`local_paymentgate`)

**Developer:** Shameer Puthuppalli  
**Organization:** National eLearning Center, Riyadh, Saudi Arabia  

---

## Overview

This plugin enforces a **global paywall** in Moodle.  
All users (regardless of authentication method) must complete a **one-time site-wide payment** before they can access or enrol in any course.

- Supports **NELC Payment Gateway** integration (via Hosted Payment Page, redirection flow).
- Extensible design: new gateways (e.g., HyperPay, Stripe) can be added in future.
- Centralised settings for administrators.
- Secure, standards-compliant implementation following Moodle’s API and coding style.

---

## Key Features

- 🔐 **Universal Access Control**  
  Blocks course enrolment and manual enrolment until payment is confirmed.

- 💳 **Payment Flow**  
  - User clicks **Pay now**.  
  - Plugin creates a checkout with NELC API.  
  - User is redirected to the hosted payment page (sandbox or production).  
  - After payment, NELC redirects back to Moodle `/local/paymentgate/return.php`.  
  - Plugin verifies payment via API → marks user as paid.  

- 🧾 **Transaction Logging**  
  Table `mdl_local_paymentgate_tx` stores:
  - `id, userid, courseid, status, amount, response_text, checkoutid, paymentmethod, timecreated`.

- ⚙️ **Configurable Settings**  
  Admin UI under **Site administration → Plugins → Local plugins → Payment Gate**:
  - Global payment amount & currency.  
  - Gateway credentials (Client ID, Secret, Environment).  
  - Default payment method & brands.  
  - Toggle banners on Profile/My Courses pages.  

- 🚫 **Enrolment Blocking**  
  - Self-enrolment → “Pay now” replaces **Enrol me** button.  
  - Manual enrolment by teachers/admins is blocked if user not paid.  

- 🌍 **Multilingual Support**  
  English (`en`) and Arabic (`ar`) language packs included.  

---

## Supported Pages for Paywall Banner

- **Course enrolment page** (`/enrol/index.php?id=123`)  
- **Profile page** (`/user/profile.php`)  
- **My Courses page** (`/my/courses.php`)  

Unpaid users will see an alert banner with **Pay now** button.

---

## Database

The plugin creates one custom table:

- `mdl_local_paymentgate_tx` → Stores all payment attempts (pending/success/failure).

User payment state is stored in `mdl_user_preferences`:
- Key: `local_paymentgate_paid`  
- Value: `1` = paid, empty = unpaid  

---

## Security Considerations

- No card data is handled by Moodle. All sensitive information is processed on the hosted NELC page.  
- Plugin verifies payment status with NELC API server-to-server.  
- API credentials are stored securely in Moodle config settings.  
- Capability `local/paymentgate:bypass` allows admins/managers to skip payment.  

---

## Installation

1. Copy plugin folder to:  
local/paymentgate
2. Run Moodle upgrade:
php admin/cli/upgrade.php
3. Configure plugin via:  
Site administration → Plugins → Local plugins → Payment Gate
4. Enter:
- Payment amount  
- Currency
5. NELC Gateway Settings
Site administration → Plugins → Local plugins → NELC Gateway Settings
- NELC credentials (Client ID & Secret)  
- Environment (Sandbox/Production)  
- Brands (e.g., VISA MASTER MADA APPLEPAY)
- Gateway name
- Default payment method
- Payment brands

## Testing

### Sandbox Mode
- Uses `https://api-test.nelc.gov.sa`  
- Shows a **test payment widget** or **success/failure selector**.

### Production Mode
- Uses `https://api.nelc.gov.sa`  
- Shows a **real hosted payment form**.  
- Requires actual merchant account with NELC.

---

## Future Extensions

- Per-course payments (different fee per course).  
- Additional gateways (HyperPay, Stripe, PayPal, etc.).  
- Reporting dashboard for administrators.  

---

## License

This plugin is distributed under the [GNU GPL v3](https://www.gnu.org/licenses/gpl-3.0.en.html), in line with Moodle requirements.

