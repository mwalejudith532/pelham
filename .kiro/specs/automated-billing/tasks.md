# Automated Billing System - Implementation Plan

- [x] 1. Set up database schema and core data structures



  - Create service_items, service_pricing_history, invoice_items tables
  - Create subscription_plans, patient_subscriptions tables
  - Create insurance_providers, patient_insurance, insurance_claims tables
  - Create payment_reminders, billing_rules tables
  - Add indexes for performance optimization
  - _Requirements: 1.1, 2.1, 3.1, 5.1_

- [ ] 2. Implement Service Pricing Management
  - [ ] 2.1 Create service items CRUD interface
    - Build admin page for managing services (create, edit, delete)
    - Implement service categories (consultation, procedure, lab, medication)
    - Add form validation for service data
    - _Requirements: 2.1, 2.2_

  - [ ] 2.2 Implement pricing history tracking
    - Log all price changes with timestamps and user
    - Display price history on service detail page
    - _Requirements: 2.4_

  - [ ] 2.3 Create service packages functionality
    - Allow bundling multiple services with discounts
    - Calculate package pricing automatically
    - _Requirements: 2.3_

- [ ] 3. Build Auto-Invoice Generation System
  - [ ] 3.1 Create invoice generation trigger
    - Hook into appointment status change event
    - Detect when appointment is marked "completed"
    - Trigger invoice generation automatically
    - _Requirements: 1.1_

  - [ ] 3.2 Implement invoice builder
    - Generate unique invoice numbers
    - Add consultation fee based on doctor specialization
    - Create invoice_items entries for services
    - Calculate totals with taxes if applicable
    - _Requirements: 1.2, 1.4_

  - [ ] 3.3 Add manual service addition interface
    - Allow receptionist to add additional services before finalizing
    - Update invoice totals dynamically
    - _Requirements: 1.3_

  - [ ] 3.4 Apply billing rules
    - Check configured billing rules for the appointment type
    - Auto-add services based on rules
    - _Requirements: 1.5_

- [ ] 4. Implement Subscription Billing System
  - [ ] 4.1 Create subscription plans management
    - Build admin interface for creating health plans
    - Define monthly/quarterly/annual billing cycles
    - Set plan pricing and features
    - _Requirements: 3.1_

  - [ ] 4.2 Implement patient subscription enrollment
    - Allow assigning patients to subscription plans
    - Set start date and calculate next billing date
    - Track subscription status (active/paused/cancelled)
    - _Requirements: 3.1, 3.4_

  - [ ] 4.3 Build subscription billing processor
    - Create scheduled task to check due subscriptions
    - Generate invoices for active subscriptions on billing date
    - Update next_billing_date after processing
    - _Requirements: 3.2_

  - [ ] 4.4 Add subscription notifications
    - Send email when subscription invoice is generated
    - Notify patients of upcoming renewals
    - _Requirements: 3.3_

  - [ ] 4.5 Implement subscription management
    - Allow pausing subscriptions temporarily
    - Handle subscription cancellations
    - Maintain historical data
    - _Requirements: 3.4, 3.5_

- [ ] 5. Create Payment Reminder Engine
  - [ ] 5.1 Build overdue invoice checker
    - Query invoices by days unpaid (3, 7, 14 days)
    - Check if reminders already sent
    - Identify invoices needing reminders
    - _Requirements: 4.1, 4.2, 4.3_

  - [ ] 5.2 Implement reminder email system
    - Create email templates for each reminder type
    - Send friendly reminder at 3 days
    - Send overdue notice at 7 days
    - Send final notice at 14 days
    - _Requirements: 4.1, 4.2, 4.3_

  - [ ] 5.3 Add reminder logging
    - Log all reminder attempts with timestamps
    - Track delivery status (sent/failed/bounced)
    - _Requirements: 4.5_

  - [ ] 5.4 Create reminder configuration interface
    - Allow customizing reminder schedules
    - Edit email templates
    - Enable/disable reminders per patient
    - _Requirements: 4.4_

  - [ ] 5.5 Implement account flagging
    - Flag accounts with 14+ days overdue
    - Display warnings on patient records
    - _Requirements: 4.3_

- [ ] 6. Build Insurance Claim Management
  - [ ] 6.1 Create insurance provider management
    - Build interface to add/edit insurance companies
    - Store contact info and submission methods
    - _Requirements: 5.1_

  - [ ] 6.2 Implement patient insurance records
    - Allow associating patients with insurance providers
    - Store policy numbers and coverage dates
    - Support multiple insurance policies per patient
    - _Requirements: 5.1_

  - [ ] 6.3 Build claim creation system
    - Generate claim forms from invoices
    - Auto-populate patient and service details
    - Assign unique claim numbers
    - _Requirements: 5.2_

  - [ ] 6.4 Implement claim status tracking
    - Track claims through workflow stages
    - Update status: submitted → pending → approved/rejected → paid
    - Record approved and paid amounts
    - _Requirements: 5.3_

  - [ ] 6.5 Add claim notifications
    - Email billing staff when status changes
    - Notify on approvals, rejections, payments
    - _Requirements: 5.4_

  - [ ] 6.6 Create claims reporting
    - Generate outstanding claims report
    - Show reimbursement amounts by provider
    - Export claims data
    - _Requirements: 5.5_

- [ ] 7. Implement Payment Processing
  - [ ] 7.1 Enhance payment recording
    - Support multiple payment methods (cash, card, mobile money, insurance)
    - Record payment transactions with timestamps
    - Update invoice status to "paid" automatically
    - _Requirements: 7.2, 7.3_

  - [ ] 7.2 Create online payment page
    - Build secure payment interface for patients
    - Display invoice details and amount due
    - Integrate payment gateway (placeholder for now)
    - _Requirements: 7.1_

  - [ ] 7.3 Implement payment confirmation
    - Generate payment receipts
    - Send confirmation emails with receipt PDF
    - Log all transactions
    - _Requirements: 7.4, 7.5_

  - [ ] 7.4 Add refund processing
    - Allow processing refunds for overpayments
    - Track refund transactions
    - Update invoice balances
    - _Requirements: 7.3_

- [ ] 8. Build Billing Dashboard and Reports
  - [ ] 8.1 Create billing dashboard
    - Display total revenue (daily, monthly, yearly)
    - Show pending payments amount
    - Display overdue invoices count
    - Show active subscriptions count
    - _Requirements: 6.1_

  - [ ] 8.2 Implement revenue charts
    - Create line chart for revenue trends over time
    - Add pie chart for payment method breakdown
    - Show service category revenue distribution
    - _Requirements: 6.1_

  - [ ] 8.3 Build aging report
    - Show unpaid invoices by age (0-30, 31-60, 60+ days)
    - Calculate total outstanding by age bracket
    - Highlight severely overdue accounts
    - _Requirements: 6.3_

  - [ ] 8.4 Create monthly billing reports
    - Generate comprehensive monthly summaries
    - Break down by service type and payment method
    - Include subscription revenue
    - _Requirements: 6.2_

  - [ ] 8.5 Add export functionality
    - Export billing data to CSV format
    - Export to Excel format
    - Include filters for date ranges and status
    - _Requirements: 6.4_

  - [ ] 8.6 Implement revenue trend analysis
    - Display month-over-month growth
    - Show year-over-year comparisons
    - Highlight top revenue services
    - _Requirements: 6.5_

- [ ] 9. Create Notification System
  - [ ] 9.1 Build email notification service
    - Create reusable email sending function
    - Design professional email templates
    - Handle email queue for batch sending
    - _Requirements: 8.1, 8.2_

  - [ ] 9.2 Implement invoice notifications
    - Send email when new invoice is generated
    - Include invoice details and payment link
    - Attach invoice PDF
    - _Requirements: 8.1, 8.2, 8.3_

  - [ ] 9.3 Add payment confirmation emails
    - Send receipt email after successful payment
    - Include payment details and receipt PDF
    - _Requirements: 8.5_

  - [ ] 9.4 Create SMS notification support
    - Integrate SMS provider API (optional)
    - Allow patients to opt-in for SMS alerts
    - Send SMS for payment reminders
    - _Requirements: 8.4_

- [ ] 10. Implement Scheduled Automation Tasks
  - [ ] 10.1 Create billing automation cron script
    - Build PHP script to run daily billing tasks
    - Check and process due subscriptions
    - Send payment reminders
    - Update insurance claim statuses
    - _Requirements: 3.2, 4.1, 4.2, 4.3_

  - [ ] 10.2 Set up Windows Task Scheduler job
    - Create batch file to run billing automation
    - Schedule to run daily at 6:00 AM
    - Log execution results
    - _Requirements: 3.2, 4.1_

  - [ ] 10.3 Add error handling and logging
    - Log all automation task executions
    - Email admin on critical failures
    - Retry failed operations
    - _Requirements: All_

- [ ] 11. Add Billing Configuration Interface
  - [ ] 11.1 Create billing settings page
    - Configure default consultation fees by specialization
    - Set tax rates if applicable
    - Configure payment reminder schedules
    - _Requirements: 1.2, 4.4_

  - [ ] 11.2 Implement billing rules management
    - Create interface to define auto-billing rules
    - Set triggers (appointment complete, admission, etc.)
    - Associate services with triggers
    - Enable/disable rules
    - _Requirements: 1.5_

- [ ] 12. Enhance Existing Pages
  - [ ] 12.1 Update appointment completion workflow
    - Add "Generate Invoice" button on appointment details
    - Show invoice status on appointment list
    - Link to invoice from appointment
    - _Requirements: 1.1_

  - [ ] 12.2 Enhance patient profile
    - Display billing summary (total billed, paid, outstanding)
    - Show active subscriptions
    - Display insurance information
    - Link to payment history
    - _Requirements: 5.1, 3.1_

  - [ ] 12.3 Update receptionist dashboard
    - Add billing widgets (today's revenue, pending payments)
    - Show overdue invoice alerts
    - Quick links to billing functions
    - _Requirements: 6.1_

- [ ] 13. Create User Documentation
  - [ ] 13.1 Write billing system user guide
    - Document how to manage services and pricing
    - Explain invoice generation process
    - Guide for processing payments
    - Instructions for insurance claims
    - _Requirements: All_

  - [ ] 13.2 Create admin setup guide
    - How to configure billing rules
    - Setting up subscription plans
    - Configuring payment reminders
    - Managing insurance providers
    - _Requirements: All_

- [ ] 14. Testing and Quality Assurance
  - [ ] 14.1 Test invoice generation
    - Verify auto-generation from appointments
    - Test manual service additions
    - Validate total calculations
    - _Requirements: 1.1, 1.2, 1.3_

  - [ ] 14.2 Test subscription billing
    - Verify billing cycle calculations
    - Test invoice generation on due dates
    - Validate pause/cancel functionality
    - _Requirements: 3.1, 3.2, 3.4_

  - [ ] 14.3 Test payment reminders
    - Verify reminder timing (3, 7, 14 days)
    - Test email delivery
    - Validate logging
    - _Requirements: 4.1, 4.2, 4.3, 4.5_

  - [ ] 14.4 Test insurance claims
    - Create and track test claims
    - Verify status updates
    - Test notifications
    - _Requirements: 5.2, 5.3, 5.4_

  - [ ] 14.5 Test payment processing
    - Process test payments with different methods
    - Verify invoice status updates
    - Test receipt generation
    - _Requirements: 7.2, 7.3, 7.4_

  - [ ] 14.6 Performance testing
    - Test with 100+ invoices
    - Verify dashboard load time
    - Test batch reminder processing
    - _Requirements: All_
