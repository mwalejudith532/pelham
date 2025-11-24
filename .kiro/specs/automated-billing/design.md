# Automated Billing System - Design Document

## Overview

The automated billing system will integrate with the existing Pelham Clinic system to provide comprehensive billing automation. The system will use event-driven architecture for invoice generation, scheduled tasks for reminders, and a modular design for payment processing.

---

## Architecture

### High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    Presentation Layer                        │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Billing    │  │   Payment    │  │   Reports    │     │
│  │  Dashboard   │  │    Portal    │  │   & Export   │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
└─────────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────────┐
│                    Business Logic Layer                      │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Invoice    │  │  Subscription│  │   Insurance  │     │
│  │  Generator   │  │   Manager    │  │    Claims    │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Payment    │  │   Reminder   │  │  Notification│     │
│  │  Processor   │  │    Engine    │  │    Service   │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
└─────────────────────────────────────────────────────────────┘
                            │
┌─────────────────────────────────────────────────────────────┐
│                      Data Layer                              │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Invoices   │  │ Subscriptions│  │   Insurance  │     │
│  │   & Items    │  │   & Plans    │  │   Providers  │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Payments   │  │   Services   │  │   Reminders  │     │
│  │ & Transactions│  │  & Pricing   │  │     Log      │     │
│  └──────────────┘  └──────────────┘  └──────────────┘     │
└─────────────────────────────────────────────────────────────┘
```

### Event-Driven Invoice Generation

```
Appointment Completed → Trigger → Invoice Generator
                                        ↓
                                  Apply Billing Rules
                                        ↓
                                  Calculate Amounts
                                        ↓
                                  Create Invoice
                                        ↓
                                  Send Notification
```

### Scheduled Task Architecture

```
Cron Job (Daily 6 AM)
    ↓
┌─────────────────────────────────┐
│  Billing Automation Tasks       │
├─────────────────────────────────┤
│  1. Generate Subscription Bills │
│  2. Send Payment Reminders      │
│  3. Update Insurance Claims     │
│  4. Generate Daily Reports      │
└─────────────────────────────────┘
```

---

## Components and Interfaces

### 1. Invoice Generator Component

**Purpose:** Automatically create invoices based on appointments and services

**Key Functions:**
- `generateInvoiceFromAppointment($appointment_id)` - Create invoice when appointment completes
- `addServiceToInvoice($invoice_id, $service_id, $quantity)` - Add billable services
- `calculateInvoiceTotal($invoice_id)` - Calculate total with taxes/discounts
- `finalizeInvoice($invoice_id)` - Lock invoice and send to patient

**Integration Points:**
- Hooks into appointment status change events
- Queries service pricing database
- Triggers notification service

### 2. Service Pricing Manager

**Purpose:** Manage billable services and pricing

**Key Functions:**
- `createService($name, $description, $price, $category)` - Add new service
- `updateServicePrice($service_id, $new_price)` - Update pricing
- `getServicesByCategory($category)` - Retrieve services
- `createServicePackage($name, $services[], $discount)` - Bundle services

**Interface:**
- Admin UI for CRUD operations
- API for invoice generator to query prices

### 3. Subscription Manager

**Purpose:** Handle recurring billing for health plans

**Key Functions:**
- `createSubscription($patient_id, $plan_id, $billing_cycle)` - New subscription
- `processSubscriptionBilling()` - Generate invoices for due subscriptions
- `pauseSubscription($subscription_id)` - Temporarily stop billing
- `cancelSubscription($subscription_id)` - End subscription

**Scheduled Task:**
- Runs daily to check for due billing cycles
- Generates invoices automatically
- Sends notifications

### 4. Payment Reminder Engine

**Purpose:** Send automated reminders for unpaid invoices

**Key Functions:**
- `checkOverdueInvoices()` - Find invoices needing reminders
- `sendReminder($invoice_id, $reminder_type)` - Send email/SMS
- `logReminderAttempt($invoice_id, $status)` - Track attempts
- `escalateOverdueAccount($invoice_id)` - Flag severely overdue

**Reminder Schedule:**
- Day 3: Friendly reminder
- Day 7: Overdue notice
- Day 14: Final notice + account flag

### 5. Insurance Claim Manager

**Purpose:** Manage insurance claims and reimbursements

**Key Functions:**
- `createClaim($invoice_id, $insurance_provider_id)` - Submit claim
- `updateClaimStatus($claim_id, $status)` - Track progress
- `processClaimPayment($claim_id, $amount)` - Record reimbursement
- `generateClaimReport()` - Export claims data

**Workflow:**
- Invoice marked for insurance → Create claim
- Track status: submitted → pending → approved/rejected → paid
- Notify billing staff of status changes

### 6. Payment Processor

**Purpose:** Handle payment transactions and update invoice status

**Key Functions:**
- `processPayment($invoice_id, $amount, $method)` - Record payment
- `refundPayment($payment_id, $amount)` - Process refunds
- `verifyPaymentGateway($transaction_id)` - Confirm online payments
- `generateReceipt($payment_id)` - Create payment receipt

**Payment Methods:**
- Cash (manual entry)
- Card (payment gateway integration)
- Mobile Money (API integration)
- Insurance (claim processing)

### 7. Notification Service

**Purpose:** Send billing-related notifications

**Key Functions:**
- `sendInvoiceNotification($invoice_id)` - New invoice alert
- `sendPaymentReminder($invoice_id, $days_overdue)` - Reminder emails
- `sendPaymentConfirmation($payment_id)` - Receipt email
- `sendClaimUpdate($claim_id, $status)` - Insurance updates

**Channels:**
- Email (primary)
- SMS (optional, for reminders)
- In-app notifications

### 8. Billing Dashboard

**Purpose:** Provide analytics and reporting interface

**Key Metrics:**
- Total revenue (daily, monthly, yearly)
- Outstanding payments
- Overdue invoices (aging report)
- Insurance claims pending
- Payment method breakdown

**Reports:**
- Monthly billing summary
- Service revenue breakdown
- Patient payment history
- Insurance reimbursement tracking

---

## Data Models

### Service Items Table
```sql
CREATE TABLE service_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category ENUM('consultation', 'procedure', 'lab', 'medication', 'other'),
    base_price DECIMAL(10,2) NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Service Pricing History
```sql
CREATE TABLE service_pricing_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    service_id INT NOT NULL,
    old_price DECIMAL(10,2),
    new_price DECIMAL(10,2) NOT NULL,
    changed_by INT,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES service_items(id),
    FOREIGN KEY (changed_by) REFERENCES users(id)
);
```

### Invoice Items (Enhancement to existing)
```sql
CREATE TABLE invoice_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    service_id INT,
    description VARCHAR(255) NOT NULL,
    quantity INT DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES service_items(id)
);
```

### Subscription Plans
```sql
CREATE TABLE subscription_plans (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    billing_cycle ENUM('monthly', 'quarterly', 'annual') NOT NULL,
    features TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Patient Subscriptions
```sql
CREATE TABLE patient_subscriptions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    plan_id INT NOT NULL,
    start_date DATE NOT NULL,
    next_billing_date DATE NOT NULL,
    status ENUM('active', 'paused', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (plan_id) REFERENCES subscription_plans(id)
);
```

### Insurance Providers
```sql
CREATE TABLE insurance_providers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(200) NOT NULL,
    contact_email VARCHAR(255),
    contact_phone VARCHAR(20),
    claim_submission_method ENUM('email', 'portal', 'api'),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### Patient Insurance
```sql
CREATE TABLE patient_insurance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    patient_id INT NOT NULL,
    provider_id INT NOT NULL,
    policy_number VARCHAR(100) NOT NULL,
    coverage_start DATE,
    coverage_end DATE,
    is_primary BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id),
    FOREIGN KEY (provider_id) REFERENCES insurance_providers(id)
);
```

### Insurance Claims
```sql
CREATE TABLE insurance_claims (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    patient_insurance_id INT NOT NULL,
    claim_number VARCHAR(100) UNIQUE,
    claim_amount DECIMAL(10,2) NOT NULL,
    status ENUM('submitted', 'pending', 'approved', 'rejected', 'paid') DEFAULT 'submitted',
    submitted_date DATE,
    approved_amount DECIMAL(10,2),
    paid_amount DECIMAL(10,2),
    rejection_reason TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id),
    FOREIGN KEY (patient_insurance_id) REFERENCES patient_insurance(id)
);
```

### Payment Reminders Log
```sql
CREATE TABLE payment_reminders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    invoice_id INT NOT NULL,
    reminder_type ENUM('first', 'second', 'final') NOT NULL,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sent_via ENUM('email', 'sms', 'both') DEFAULT 'email',
    status ENUM('sent', 'failed', 'bounced') DEFAULT 'sent',
    FOREIGN KEY (invoice_id) REFERENCES invoices(id)
);
```

### Billing Rules
```sql
CREATE TABLE billing_rules (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    trigger_event ENUM('appointment_complete', 'admission', 'discharge', 'prescription'),
    service_id INT,
    auto_generate BOOLEAN DEFAULT TRUE,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (service_id) REFERENCES service_items(id)
);
```

---

## Error Handling

### Invoice Generation Errors
- Missing service pricing → Use default consultation fee
- Duplicate invoice → Check existing, don't recreate
- Invalid appointment → Log error, notify admin

### Payment Processing Errors
- Gateway timeout → Retry up to 3 times
- Insufficient funds → Notify patient, keep invoice unpaid
- Invalid payment method → Show error, offer alternatives

### Reminder Sending Errors
- Email bounce → Try SMS if available
- Invalid email → Flag patient record for update
- SMTP failure → Queue for retry

### Insurance Claim Errors
- Missing policy info → Notify billing staff
- Claim rejection → Update status, notify staff
- API timeout → Retry submission

---

## Testing Strategy

### Unit Tests
- Service pricing calculations
- Invoice total calculations
- Subscription billing date logic
- Reminder schedule logic

### Integration Tests
- Invoice generation from appointment
- Payment processing flow
- Email notification delivery
- Insurance claim submission

### End-to-End Tests
- Complete patient billing cycle
- Subscription renewal process
- Payment reminder sequence
- Insurance claim workflow

### Performance Tests
- Bulk invoice generation (100+ invoices)
- Reminder batch processing (1000+ reminders)
- Dashboard load time with large datasets
- Report generation speed

---

## Security Considerations

### Data Protection
- Encrypt payment card data
- Secure insurance policy numbers
- Audit log for all billing transactions
- Role-based access to billing functions

### Payment Security
- PCI DSS compliance for card payments
- Secure payment gateway integration
- Transaction verification
- Fraud detection

### Access Control
- Billing staff: Create/edit invoices, process payments
- Finance manager: View reports, manage pricing
- Receptionist: View invoices, record cash payments
- Patients: View own invoices, make payments

---

## Performance Optimization

### Database Optimization
- Index on invoice status and dates
- Index on patient_id for quick lookups
- Partition large tables by date
- Cache frequently accessed pricing data

### Batch Processing
- Process reminders in batches of 100
- Generate subscription invoices in parallel
- Queue email notifications
- Async insurance claim submissions

### Caching Strategy
- Cache service pricing (1 hour TTL)
- Cache dashboard metrics (5 minutes TTL)
- Cache patient insurance info (session)
- Invalidate cache on updates

---

## Deployment Considerations

### Database Migration
- Create new tables without disrupting existing system
- Migrate existing invoice data to new structure
- Populate service items with current pricing
- Set up initial billing rules

### Scheduled Tasks Setup
- Configure cron job for daily billing automation
- Set up email queue processing
- Schedule report generation
- Monitor task execution

### Third-Party Integrations
- Payment gateway API keys
- SMS provider configuration
- Email service (SMTP/SendGrid)
- Insurance portal APIs (if available)

### Rollout Strategy
- Phase 1: Service pricing and manual invoice generation
- Phase 2: Auto-invoice generation from appointments
- Phase 3: Payment reminders and subscriptions
- Phase 4: Insurance claims and full automation
