-- METI Student Portal Database Schema
-- Cochin Shipyard Limited - Marine Engineering Training Institute

CREATE DATABASE IF NOT EXISTS meti_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE meti_portal;

-- =============================================
-- COURSES TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(50) UNIQUE NOT NULL,
    course_name VARCHAR(255) NOT NULL,
    duration VARCHAR(100),
    total_seats INT DEFAULT 30,
    available_seats INT DEFAULT 30,
    fees DECIMAL(10,2) DEFAULT 0.00,
    description TEXT,
    eligibility TEXT,
    reg_start_date DATE,
    reg_end_date DATE,
    course_start_date DATE,
    status ENUM('active','inactive','closed') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- STUDENTS TABLE (Registered Users)
-- =============================================
CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    mobile VARCHAR(15) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    qualification VARCHAR(100),
    dob DATE,
    gender ENUM('Male','Female','Other'),
    nationality VARCHAR(100) DEFAULT 'Indian',
    aadhaar_number VARCHAR(20),
    category ENUM('General','OBC','SC','ST','EWS') DEFAULT 'General',
    address TEXT,
    city VARCHAR(100),
    state VARCHAR(100),
    pincode VARCHAR(10),
    photo VARCHAR(255),
    signature VARCHAR(255),
    is_verified TINYINT(1) DEFAULT 0,
    otp VARCHAR(10),
    otp_expiry DATETIME,
    status ENUM('active','inactive','blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =============================================
-- APPLICATIONS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id VARCHAR(50) UNIQUE NOT NULL,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    -- Basic Info
    father_name VARCHAR(255),
    mother_name VARCHAR(255),
    family_income DECIMAL(12,2),
    sponsorship_type ENUM('Self','Company','Government','Other') DEFAULT 'Self',
    sponsor_name VARCHAR(255),
    -- Educational Info
    tenth_board VARCHAR(100),
    tenth_year VARCHAR(10),
    tenth_percentage DECIMAL(5,2),
    tenth_school VARCHAR(255),
    twelfth_board VARCHAR(100),
    twelfth_year VARCHAR(10),
    twelfth_percentage DECIMAL(5,2),
    twelfth_school VARCHAR(255),
    diploma_college VARCHAR(255),
    diploma_year VARCHAR(10),
    diploma_percentage DECIMAL(5,2),
    degree_college VARCHAR(255),
    degree_year VARCHAR(10),
    degree_percentage DECIMAL(5,2),
    degree_specialization VARCHAR(100),
    -- Fee Info
    calculated_fee DECIMAL(10,2),
    fee_waiver ENUM('None','SC_ST','Female','Lakshadweep') DEFAULT 'None',
    -- Status
    status ENUM('Saved','Payment_Pending','Submitted','Under_Review','Accepted','Rejected','Withheld') DEFAULT 'Saved',
    rejection_reason TEXT,
    submitted_at DATETIME,
    reviewed_at DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- =============================================
-- APPLICATION DOCUMENTS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS application_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    application_id INT NOT NULL,
    doc_type ENUM('passport','degree_certificate','provisional_certificate','aicte_approval',
                  'mark_list','tenth_certificate','twelfth_certificate','medical_certificate',
                  'caste_certificate','sponsorship_letter','police_clearance','photo','signature') NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    is_verified TINYINT(1) DEFAULT 0,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
);

-- =============================================
-- ENROLLED STUDENTS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    application_id INT NOT NULL,
    roll_number VARCHAR(50) UNIQUE,
    enrollment_date DATE,
    batch VARCHAR(50),
    section VARCHAR(10),
    status ENUM('active','completed','dropped','suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (course_id) REFERENCES courses(id),
    FOREIGN KEY (application_id) REFERENCES applications(id)
);

-- =============================================
-- ATTENDANCE TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    date DATE NOT NULL,
    subject VARCHAR(255),
    status ENUM('Present','Absent','Late','Excused') DEFAULT 'Absent',
    marked_by INT,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

-- =============================================
-- EXAMS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS exams (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    exam_name VARCHAR(255) NOT NULL,
    exam_type ENUM('Internal','External','Practical','Oral','Final') DEFAULT 'Internal',
    exam_date DATE,
    exam_time TIME,
    total_marks INT DEFAULT 100,
    pass_marks INT DEFAULT 40,
    venue VARCHAR(255),
    status ENUM('upcoming','completed','cancelled') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

-- =============================================
-- EXAM RESULTS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS exam_results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    exam_id INT NOT NULL,
    student_id INT NOT NULL,
    enrollment_id INT NOT NULL,
    marks_obtained DECIMAL(6,2),
    grade VARCHAR(5),
    status ENUM('Pass','Fail','Absent','Withheld') DEFAULT 'Absent',
    remarks TEXT,
    published_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id)
);

-- =============================================
-- FEES TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS fees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enrollment_id INT NOT NULL,
    student_id INT NOT NULL,
    fee_type ENUM('Tuition','Exam','Registration','Library','Medical','Miscellaneous','Caution_Deposit') NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    due_date DATE,
    status ENUM('Pending','Paid','Waived','Overdue') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id),
    FOREIGN KEY (student_id) REFERENCES students(id)
);

-- =============================================
-- FEE PAYMENTS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS fee_payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    enrollment_id INT,
    fee_id INT,
    receipt_number VARCHAR(50) UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('UPI','Credit_Card','Debit_Card','Net_Banking','Wallet','Cash','DD') NOT NULL,
    transaction_id VARCHAR(255),
    payment_gateway VARCHAR(100),
    status ENUM('Success','Failed','Pending','Refunded') DEFAULT 'Pending',
    payment_date DATETIME,
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id),
    FOREIGN KEY (fee_id) REFERENCES fees(id)
);

-- =============================================
-- CERTIFICATES TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS certificates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    enrollment_id INT NOT NULL,
    cert_type ENUM('Course_Completion','Grade_Sheet','Bonafide','Character','NOC','Medical_Fitness') NOT NULL,
    cert_number VARCHAR(100) UNIQUE,
    issued_date DATE,
    valid_until DATE,
    file_path VARCHAR(500),
    status ENUM('Issued','Requested','Processing','Cancelled') DEFAULT 'Requested',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id)
);

-- =============================================
-- STUDY MATERIALS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS study_materials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    subject VARCHAR(255),
    material_type ENUM('Notes','Textbook','Assignment','Reference','Video','Other') DEFAULT 'Notes',
    file_path VARCHAR(500),
    file_name VARCHAR(255),
    uploaded_by INT,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

-- =============================================
-- NOTIFICATIONS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info','success','warning','danger') DEFAULT 'info',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- =============================================
-- ADMIN USERS TABLE
-- =============================================
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin','admin','faculty','registrar') DEFAULT 'admin',
    is_active TINYINT(1) DEFAULT 1,
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- =============================================
-- SAMPLE DATA
-- =============================================

-- Insert sample courses
INSERT INTO courses (course_code, course_name, duration, total_seats, available_seats, fees, description, eligibility, reg_start_date, reg_end_date, course_start_date, status) VALUES
('METI-GP-2024', 'General Purpose Rating (GP Rating)', '6 Months', 40, 35, 45000.00, 'IMO compliant GP Rating course for aspiring seafarers. Covers basic seamanship, safety, and navigation.', 'Passed 10th Standard with 40% marks. Age between 17-25 years.', '2024-01-01', '2024-12-31', '2024-02-01', 'active'),
('METI-ETO-2024', 'Electro-Technical Officer (ETO)', '12 Months', 30, 25, 85000.00, 'Comprehensive ETO course covering marine electrical systems, automation, and control systems.', 'B.E/B.Tech in Electrical/Electronics. Valid INDOS number.', '2024-01-01', '2024-12-31', '2024-03-01', 'active'),
('METI-NAUTI-2024', 'Nautical Science', '3 Years', 60, 50, 120000.00, 'Full-time degree program in Nautical Science approved by DG Shipping.', '12th pass with PCM with minimum 60%. Age below 25 years.', '2024-01-01', '2024-06-30', '2024-07-01', 'active'),
('METI-MEO-2024', 'Marine Engineering Officer (MEO)', '3 Years', 60, 45, 130000.00, 'Full-time degree in Marine Engineering. DG Shipping approved program.', '12th pass with PCM with minimum 60%. Age below 25 years.', '2024-01-01', '2024-06-30', '2024-07-01', 'active'),
('METI-BSST-2024', 'Basic Safety Training (STCW)', '5 Days', 50, 40, 8500.00, 'Mandatory STCW Basic Safety Training as per IMO requirements.', 'Any seafarer or aspiring seafarer. Valid Medical Certificate.', '2024-01-01', '2024-12-31', '2024-01-15', 'active'),
('METI-PSCRB-2024', 'Proficiency in Survival Craft & Rescue Boats', '5 Days', 40, 30, 9500.00, 'STCW approved training for survival craft and rescue boat operations.', 'Valid CoC or approved sea service of 12 months.', '2024-01-01', '2024-12-31', '2024-02-15', 'active');

-- Insert default admin user (password: Admin@1234)
INSERT INTO admin_users (name, email, password, role) VALUES 
('Super Admin', 'admin@meti.csl.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin'),
('Registrar', 'registrar@meti.csl.in', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'registrar');

-- =============================================
-- INDEXES FOR PERFORMANCE
-- =============================================
CREATE INDEX idx_students_mobile ON students(mobile);
CREATE INDEX idx_students_email ON students(email);
CREATE INDEX idx_applications_student ON applications(student_id);
CREATE INDEX idx_applications_status ON applications(status);
CREATE INDEX idx_enrollments_student ON enrollments(student_id);
CREATE INDEX idx_attendance_student_date ON attendance(student_id, date);
CREATE INDEX idx_fees_student ON fees(student_id);
CREATE INDEX idx_payments_student ON fee_payments(student_id);
