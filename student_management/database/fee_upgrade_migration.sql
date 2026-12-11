-- ============================================================================
-- Non-Destructive Fee Management & Dashboard Integrity Upgrade
-- Preserves all existing students, teachers, courses, invoices, and payments.
-- ============================================================================

USE student_management;

-- 1. Add fee_category to fee_invoices & standardize default status to 'Pending'
ALTER TABLE fee_invoices
    ADD COLUMN IF NOT EXISTS fee_category VARCHAR(60) NOT NULL DEFAULT 'Tuition Fee' AFTER title;

UPDATE fee_invoices
SET status = 'Pending'
WHERE status = 'Unpaid' AND paid_amount = 0;

ALTER TABLE fee_invoices
    MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Pending';

-- 2. Prevent duplicate payment entries (unique reference_no + idempotency token)
UPDATE fee_payments SET reference_no = NULL WHERE reference_no = '';

ALTER TABLE fee_payments
    ADD COLUMN IF NOT EXISTS submission_token VARCHAR(64) NULL AFTER reference_no;

ALTER TABLE fee_payments
    ADD UNIQUE INDEX IF NOT EXISTS uq_payment_reference (reference_no),
    ADD UNIQUE INDEX IF NOT EXISTS uq_payment_submission_token (submission_token);

-- 3. Upgrade v_fee_invoice_summary with admission_no, session_name, fee_category, and 'Pending' status
CREATE OR REPLACE VIEW v_fee_invoice_summary AS
SELECT
    fi.id,
    fi.invoice_no,
    fi.student_id,
    s.roll_number,
    s.admission_no,
    CONCAT(s.first_name, IF(s.last_name IS NOT NULL AND s.last_name <> '', CONCAT(' ', s.last_name), '')) AS student_name,
    cl.class_name,
    c.course_name,
    fi.session_id,
    sess.session_name,
    fi.title,
    fi.fee_category,
    fi.total_amount,
    fi.paid_amount,
    (fi.total_amount - fi.paid_amount) AS pending_amount,
    fi.due_date,
    CASE
        WHEN fi.paid_amount >= fi.total_amount THEN 'Paid'
        WHEN fi.due_date IS NOT NULL AND fi.due_date < CURDATE() AND fi.paid_amount < fi.total_amount THEN 'Overdue'
        WHEN fi.paid_amount > 0 THEN 'Partial'
        ELSE 'Pending'
    END AS effective_status,
    fi.status AS stored_status,
    fi.created_at
FROM fee_invoices fi
JOIN students s ON s.id = fi.student_id
LEFT JOIN classes cl ON cl.id = s.class_id
LEFT JOIN courses c ON c.id = s.course_id
LEFT JOIN academic_sessions sess ON sess.id = fi.session_id;

-- 4. Student-wise Fee Statement Summary View
CREATE OR REPLACE VIEW v_student_fee_summary AS
SELECT
    s.id AS student_id,
    s.roll_number,
    s.admission_no,
    CONCAT(s.first_name, IF(s.last_name IS NOT NULL AND s.last_name <> '', CONCAT(' ', s.last_name), '')) AS student_name,
    cl.class_name,
    COUNT(fi.id) AS total_invoices,
    COALESCE(SUM(fi.total_amount), 0.00) AS total_assigned_fees,
    COALESCE(SUM(fi.paid_amount), 0.00) AS total_paid_fees,
    COALESCE(SUM(fi.total_amount - fi.paid_amount), 0.00) AS remaining_balance,
    SUM(CASE WHEN fi.paid_amount < fi.total_amount AND fi.due_date IS NOT NULL AND fi.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_invoices,
    MIN(CASE WHEN fi.paid_amount < fi.total_amount THEN fi.due_date ELSE NULL END) AS next_due_date
FROM students s
LEFT JOIN classes cl ON cl.id = s.class_id
LEFT JOIN fee_invoices fi ON fi.student_id = s.id
GROUP BY s.id, s.roll_number, s.admission_no, s.first_name, s.last_name, cl.class_name;
