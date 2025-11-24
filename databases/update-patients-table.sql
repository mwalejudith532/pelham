-- Update patients table with additional fields

-- Add new columns to patients table
ALTER TABLE patients 
ADD COLUMN IF NOT EXISTS national_id VARCHAR(50) NULL,
ADD COLUMN IF NOT EXISTS marital_status ENUM('single', 'married', 'divorced', 'widowed') NULL,
ADD COLUMN IF NOT EXISTS alt_phone VARCHAR(20) NULL,
ADD COLUMN IF NOT EXISTS emergency_name VARCHAR(100) NULL,
ADD COLUMN IF NOT EXISTS emergency_relationship ENUM('spouse', 'parent', 'child', 'sibling', 'friend', 'other') NULL,
ADD COLUMN IF NOT EXISTS emergency_phone VARCHAR(20) NULL,
ADD COLUMN IF NOT EXISTS blood_type ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NULL,
ADD COLUMN IF NOT EXISTS occupation VARCHAR(100) NULL,
ADD COLUMN IF NOT EXISTS allergies TEXT NULL,
ADD COLUMN IF NOT EXISTS current_medications TEXT NULL,
ADD COLUMN IF NOT EXISTS medical_history TEXT NULL,
ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- Add index for national_id for faster lookups
ALTER TABLE patients ADD INDEX IF NOT EXISTS idx_national_id (national_id);

-- Add index for emergency contact searches
ALTER TABLE patients ADD INDEX IF NOT EXISTS idx_emergency_phone (emergency_phone);