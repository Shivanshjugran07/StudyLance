-- ========================================
-- StudyLance Freelancing Platform Database
-- ========================================

-- Note: On InfinityFree, you cannot create databases.
-- Use your assigned database name instead of 'studylance'
-- Replace 'your_database_name' with your actual InfinityFree database name
USE your_database_name;

-- ========================================
-- USERS TABLE
-- Stores all user accounts (clients, freelancers, admins)
-- ========================================
CREATE TABLE users (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'client', 'freelancer') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_email (email),
    INDEX idx_role (role)
);

-- ========================================
-- JOBS TABLE
-- Stores job postings by clients
-- ========================================
CREATE TABLE jobs (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    budget DECIMAL(10,2) NOT NULL,
    client_id INT(11) NOT NULL,
    status ENUM('open', 'in_progress', 'completed', 'cancelled') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (client_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_client_id (client_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- ========================================
-- PROPOSALS TABLE
-- Stores proposals submitted by freelancers
-- ========================================
CREATE TABLE proposals (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    job_id INT(11) NOT NULL,
    freelancer_id INT(11) NOT NULL,
    proposal_text TEXT NOT NULL,
    bid_amount DECIMAL(10,2) NOT NULL,
    estimated_time VARCHAR(50),
    status ENUM('pending', 'accepted', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
    FOREIGN KEY (freelancer_id) REFERENCES users(id) ON DELETE CASCADE,
    
    -- Ensure one proposal per freelancer per job
    UNIQUE KEY unique_proposal (job_id, freelancer_id),
    
    INDEX idx_job_id (job_id),
    INDEX idx_freelancer_id (freelancer_id),
    INDEX idx_status (status)
);

-- ========================================
-- MESSAGES TABLE
-- Stores messages between users
-- ========================================
CREATE TABLE messages (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    sender_id INT(11) NOT NULL,
    receiver_id INT(11) NOT NULL,
    message TEXT NOT NULL,
    job_id INT(11) NULL, -- Optional: link message to a specific job
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE SET NULL,
    
    INDEX idx_sender_receiver (sender_id, receiver_id),
    INDEX idx_job_id (job_id),
    INDEX idx_created_at (created_at),
    INDEX idx_is_read (is_read)
);

-- ========================================
-- INSERT DEFAULT ADMIN USER
-- ========================================
INSERT INTO users (name, email, password, role) VALUES 
('Admin User', 'admin@studylance.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ========================================
-- SAMPLE DATA (Optional - for testing)
-- ========================================

-- Sample Client
INSERT INTO users (name, email, password, role) VALUES 
('John Client', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client');

-- Sample Freelancer
INSERT INTO users (name, email, password, role) VALUES 
('Jane Freelancer', 'jane@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'freelancer');

-- Sample Job
INSERT INTO jobs (title, description, budget, client_id) VALUES 
('WordPress Website Development', 'Need a professional WordPress website for my small business. Must include e-commerce functionality.', 1500.00, 2);

-- Sample Proposal
INSERT INTO proposals (job_id, freelancer_id, proposal_text, bid_amount, estimated_time) VALUES 
(1, 3, 'I have 5 years of experience in WordPress development. I can create a professional e-commerce website with all the features you need.', 1200.00, '2-3 weeks');

-- ========================================
-- VIEWS FOR EASY DATA RETRIEVAL (Optional)
-- ========================================

-- View for job with client details
CREATE VIEW job_details AS
SELECT 
    j.id, j.title, j.description, j.budget, j.status, j.created_at,
    u.name as client_name, u.email as client_email
FROM jobs j
JOIN users u ON j.client_id = u.id;

-- View for proposal with freelancer and job details
CREATE VIEW proposal_details AS
SELECT 
    p.id, p.proposal_text, p.bid_amount, p.estimated_time, p.status, p.created_at,
    u.name as freelancer_name, u.email as freelancer_email,
    j.title as job_title, j.budget as job_budget
FROM proposals p
JOIN users u ON p.freelancer_id = u.id
JOIN jobs j ON p.job_id = j.id;

-- ========================================
-- STORED PROCEDURES (Optional - for complex operations)
-- ========================================

DELIMITER //

-- Procedure to accept a proposal and reject others
CREATE PROCEDURE accept_proposal(IN proposal_id INT, IN client_id INT)
BEGIN
    DECLARE job_id_var INT;
    DECLARE freelancer_id_var INT;
    
    -- Get job and freelancer info
    SELECT job_id, freelancer_id INTO job_id_var, freelancer_id_var
    FROM proposals 
    WHERE id = proposal_id AND job_id IN (SELECT id FROM jobs WHERE client_id = client_id);
    
    -- Accept the proposal
    UPDATE proposals SET status = 'accepted' WHERE id = proposal_id;
    
    -- Reject other proposals for the same job
    UPDATE proposals SET status = 'rejected' 
    WHERE job_id = job_id_var AND id != proposal_id AND status = 'pending';
    
    -- Update job status
    UPDATE jobs SET status = 'in_progress' WHERE id = job_id_var;
    
END //

DELIMITER ;

-- ========================================
-- TRIGGERS (Optional - for data integrity)
-- ========================================

-- Trigger to update job status when proposal is accepted
DELIMITER //
CREATE TRIGGER after_proposal_accept
AFTER UPDATE ON proposals
FOR EACH ROW
BEGIN
    IF NEW.status = 'accepted' AND OLD.status = 'pending' THEN
        UPDATE jobs SET status = 'in_progress' WHERE id = NEW.job_id;
    END IF;
END //
DELIMITER ;

-- ========================================
-- DATABASE SETUP COMPLETE
-- ========================================

-- Show created tables
SHOW TABLES;

-- Show database structure
DESCRIBE users;
DESCRIBE jobs;
DESCRIBE proposals;
DESCRIBE messages;

-- ========================================
-- MEETINGS TABLE
-- Stores video call meetings/rooms
-- ========================================
CREATE TABLE meetings (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    room_id VARCHAR(100) UNIQUE NOT NULL,
    host_id INT(11) NOT NULL,
    job_id INT(11) NULL,
    title VARCHAR(200) NOT NULL,
    status ENUM('active', 'ended', 'scheduled') DEFAULT 'active',
    max_participants INT(11) DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ended_at TIMESTAMP NULL,
    
    FOREIGN KEY (host_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE SET NULL,
    
    INDEX idx_room_id (room_id),
    INDEX idx_host_id (host_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- ========================================
-- MEETING_PARTICIPANTS TABLE
-- Tracks participants in meetings
-- ========================================
CREATE TABLE meeting_participants (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    meeting_id INT(11) NOT NULL,
    user_id INT(11) NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    left_at TIMESTAMP NULL,
    
    FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    UNIQUE KEY unique_participant (meeting_id, user_id),
    INDEX idx_meeting_id (meeting_id),
    INDEX idx_user_id (user_id)
);

-- ========================================
-- SIGNALING_MESSAGES TABLE
-- WebRTC signaling data (offers, answers, ICE candidates)
-- ========================================
CREATE TABLE signaling_messages (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    meeting_id INT(11) NOT NULL,
    sender_id INT(11) NOT NULL,
    receiver_id INT(11) NULL,
    type ENUM('offer', 'answer', 'ice-candidate', 'join', 'leave') NOT NULL,
    data TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_meeting_id (meeting_id),
    INDEX idx_sender_id (sender_id),
    INDEX idx_receiver_id (receiver_id),
    INDEX idx_type (type),
    INDEX idx_created_at (created_at)
);

-- ========================================
-- NOTIFICATIONS TABLE
-- In-app notifications for meeting invites, etc.
-- ========================================
CREATE TABLE notifications (
    id INT(11) PRIMARY KEY AUTO_INCREMENT,
    user_id INT(11) NOT NULL,
    type ENUM('meeting_invite', 'meeting_started', 'message', 'proposal_accepted') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(500) NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMP NULL,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    INDEX idx_user_id (user_id),
    INDEX idx_type (type),
    INDEX idx_is_read (is_read),
    INDEX idx_created_at (created_at)
);
