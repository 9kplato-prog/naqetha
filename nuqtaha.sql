-- Create database
CREATE DATABASE IF NOT EXISTS nuqtaha CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nuqtaha;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    firstname VARCHAR(50) NOT NULL,
    lastname VARCHAR(50) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    city VARCHAR(50),
    birthdate DATE,
    role ENUM('admin', 'moderator', 'restaurant_owner', 'member') DEFAULT 'member',
    points INT DEFAULT 0,
    avatar VARCHAR(255),
    bank_name VARCHAR(100),
    bank_account_owner VARCHAR(100),
    iban VARCHAR(34),
    status ENUM('active', 'suspended', 'pending') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Restaurants table
CREATE TABLE restaurants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category_id INT,
    city VARCHAR(50) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    logo VARCHAR(255),
    rating DECIMAL(3,2) DEFAULT 0.00,
    total_reviews INT DEFAULT 0,
    total_visitors INT DEFAULT 0,
    owner_id INT,
    subscription_type ENUM('free', 'basic', 'premium', 'enterprise') DEFAULT 'free',
    subscription_expiry DATE,
    status ENUM('active', 'inactive', 'pending') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Restaurant categories (ادمن يضيف أقسام)
CREATE TABLE restaurant_categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    icon VARCHAR(50),
    color VARCHAR(20),
    sort_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Tasks table
CREATE TABLE tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    restaurant_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    requirements TEXT,
    points_reward INT NOT NULL,
    discount_percentage INT DEFAULT 0,
    discount_code VARCHAR(50) UNIQUE,
    available_slots INT NOT NULL,
    booked_slots INT DEFAULT 0,
    city VARCHAR(50),
    category_id INT,
    status ENUM('available', 'active', 'completed', 'expired') DEFAULT 'available',
    expiry_date DATE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id),
    FOREIGN KEY (category_id) REFERENCES restaurant_categories(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- User tasks (when member books a task)
CREATE TABLE user_tasks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    task_id INT NOT NULL,
    discount_code VARCHAR(50),
    google_review_link TEXT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    review_comment TEXT,
    status ENUM('booked', 'completed', 'verified', 'cancelled') DEFAULT 'booked',
    points_earned INT DEFAULT 0,
    points_withdrawn BOOLEAN DEFAULT FALSE,
    completed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (task_id) REFERENCES tasks(id)
);

-- Reviews table
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    helpful_count INT DEFAULT 0,
    reply TEXT,
    replied_by INT,
    replied_at TIMESTAMP NULL,
    is_verified BOOLEAN DEFAULT FALSE,
    status ENUM('pending', 'approved', 'reported', 'deleted') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants(id),
    FOREIGN KEY (replied_by) REFERENCES users(id)
);

-- Store products (ادمن يتحكم في المتجر)
CREATE TABLE store_products (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    category ENUM('mobile_credit', 'bank_transfer', 'coupons', 'tickets', 'other') NOT NULL,
    points_required INT NOT NULL,
    quantity INT DEFAULT -1, -- -1 means unlimited
    image VARCHAR(255),
    is_active BOOLEAN DEFAULT TRUE,
    sort_order INT DEFAULT 0,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Store orders (طلبات الأعضاء)
CREATE TABLE store_orders (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    points_paid INT NOT NULL,
    status ENUM('pending', 'processing', 'completed', 'cancelled') DEFAULT 'pending',
    delivery_code VARCHAR(100), -- كود الشحن للادمن
    delivery_notes TEXT,
    processed_by INT,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES store_products(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);

-- Bank transfers (طلبات التحويل البنكي)
CREATE TABLE bank_transfers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    points_used INT NOT NULL,
    bank_name VARCHAR(100) NOT NULL,
    account_owner VARCHAR(100) NOT NULL,
    iban VARCHAR(34) NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'transferred') DEFAULT 'pending',
    transfer_receipt VARCHAR(255),
    processed_by INT,
    processed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (processed_by) REFERENCES users(id)
);

-- Admin settings (التحكم المتقدم للأدمن)
CREATE TABLE admin_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    setting_type ENUM('color', 'text', 'number', 'boolean', 'select') DEFAULT 'text',
    category VARCHAR(50),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Design settings (تنسيق الصفحات)
CREATE TABLE design_settings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    element_name VARCHAR(100) NOT NULL,
    element_type ENUM('button', 'header', 'sidebar', 'card', 'text') NOT NULL,
    color VARCHAR(20),
    background_color VARCHAR(20),
    border_color VARCHAR(20),
    font_size VARCHAR(20),
    font_family VARCHAR(50),
    custom_css TEXT,
    is_active BOOLEAN DEFAULT TRUE,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Reported comments (التعليقات المبلغ عنها)
CREATE TABLE reported_comments (
    id INT PRIMARY KEY AUTO_INCREMENT,
    review_id INT NOT NULL,
    reported_by INT NOT NULL,
    reason TEXT,
    status ENUM('pending', 'reviewed', 'action_taken') DEFAULT 'pending',
    action_taken ENUM('none', 'comment_deleted', 'user_warned', 'user_banned') DEFAULT 'none',
    action_notes TEXT,
    handled_by INT,
    handled_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (review_id) REFERENCES reviews(id),
    FOREIGN KEY (reported_by) REFERENCES users(id),
    FOREIGN KEY (handled_by) REFERENCES users(id)
);

-- Chat messages (المراسلات)
CREATE TABLE chat_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_id) REFERENCES users(id)
);

-- Insert initial admin user (password: admin123)
INSERT INTO users (firstname, lastname, email, password, phone, city, role, points) 
VALUES ('أحمد', 'المدير', 'admin@nuqtaha.com', '$2y$10$YourHashedPasswordHere', '0550000001', 'الرياض', 'admin', 0);

-- Insert some categories
INSERT INTO restaurant_categories (name, icon, color, sort_order) VALUES
('برقر', 'fas fa-hamburger', '#FF6B35', 1),
('شورما', 'fas fa-utensils', '#2A9D8F', 2),
('شعبي', 'fas fa-drumstick-bite', '#E9C46A', 3),
('مأكولات بحرية', 'fas fa-fish', '#0EA5E9', 4),
('بيتزا', 'fas fa-pizza-slice', '#EF4444', 5),
('كوفي', 'fas fa-coffee', '#8B5CF6', 6);

-- Insert default design settings
INSERT INTO admin_settings (setting_key, setting_value, setting_type, category) VALUES
('primary_color', '#ff6b35', 'color', 'design'),
('secondary_color', '#2a9d8f', 'color', 'design'),
('dark_mode_enabled', '0', 'boolean', 'design'),
('site_logo', '', 'text', 'design'),
('show_best100', '1', 'boolean', 'homepage'),
('show_categories', '1', 'boolean', 'homepage'),
('max_tasks_per_user', '5', 'number', 'tasks'),
('points_per_review', '150', 'number', 'rewards'),
('min_review_length', '20', 'number', 'reviews'),
('auto_approve_reviews', '1', 'boolean', 'reviews');

-- Insert sample store products
INSERT INTO store_products (name, description, category, points_required, quantity) VALUES
('رصيد موبايلي 50 ريال', 'رصيد جوال لشبكة موبايلي', 'mobile_credit', 500, 100),
('رصيد نون 100 ريال', 'كوبون تسوق من موقع نون', 'coupons', 1000, 50),
('تحويل بنكي 50 ريال', 'تحويل مباشر إلى حسابك البنكي', 'bank_transfer', 600, -1),
('تذكرة سينما', 'تذكرة لفيلم في أي سينما', 'tickets', 300, 200),
('كوبون ستاربكس', 'كوبون 30 ريال لستاربكس', 'coupons', 400, 150);