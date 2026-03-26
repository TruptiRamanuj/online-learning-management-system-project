-- ============================================================
-- LearnHub LMS — Great Learning Inspired Database
-- 11 courses, real topic-specific YouTube videos per lesson
-- ============================================================
-- Run: mysql -u root -p < database.sql   OR   phpMyAdmin Import
-- ============================================================

CREATE DATABASE IF NOT EXISTS lms_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lms_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS lesson_progress;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS enrollments;
DROP TABLE IF EXISTS wishlist;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS lessons;
DROP TABLE IF EXISTS sections;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- TABLES
-- =====================================================================
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','instructor','student') NOT NULL DEFAULT 'student',
    avatar VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_role (role), INDEX idx_email (email)
) ENGINE=InnoDB;

CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    icon VARCHAR(80) DEFAULT 'bi-book',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(220) NOT NULL,
    slug VARCHAR(250) NOT NULL UNIQUE,
    description TEXT,
    short_desc VARCHAR(400),
    requirements TEXT,
    what_you_learn TEXT,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount_price DECIMAL(10,2) DEFAULT NULL,
    thumbnail VARCHAR(255) DEFAULT NULL,
    preview_video VARCHAR(500) DEFAULT NULL,
    instructor_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    level ENUM('beginner','intermediate','advanced','all') NOT NULL DEFAULT 'all',
    language VARCHAR(60) DEFAULT 'English',
    status ENUM('pending','approved','rejected','draft') NOT NULL DEFAULT 'pending',
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    total_duration INT UNSIGNED DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id)  REFERENCES categories(id) ON DELETE RESTRICT,
    INDEX idx_status (status), INDEX idx_instructor (instructor_id),
    INDEX idx_category (category_id), FULLTEXT idx_search (title, description)
) ENGINE=InnoDB;

CREATE TABLE sections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id INT UNSIGNED NOT NULL,
    title VARCHAR(220) NOT NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_course (course_id)
) ENGINE=InnoDB;

CREATE TABLE lessons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    title VARCHAR(220) NOT NULL,
    video_url VARCHAR(500) DEFAULT NULL,
    duration INT UNSIGNED DEFAULT 0,
    is_preview TINYINT(1) NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id)  ON DELETE CASCADE,
    INDEX idx_course (course_id), INDEX idx_section (section_id)
) ENGINE=InnoDB;

CREATE TABLE enrollments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    amount_paid DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    coupon_code VARCHAR(50) DEFAULT NULL,
    enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_enrollment (user_id, course_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_user (user_id), INDEX idx_course (course_id)
) ENGINE=InnoDB;

CREATE TABLE lesson_progress (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    lesson_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    completed TINYINT(1) NOT NULL DEFAULT 0,
    completed_at DATETIME DEFAULT NULL,
    UNIQUE KEY uq_progress (user_id, lesson_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review (user_id, course_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_course (course_id)
) ENGINE=InnoDB;

CREATE TABLE wishlist (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_wishlist (user_id, course_id),
    FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE coupons (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    discount_value DECIMAL(10,2) NOT NULL,
    max_uses INT UNSIGNED DEFAULT NULL,
    used_count INT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================================
-- SEED DATA
-- Passwords: admin=password | others=Pass@1234
-- =====================================================================

INSERT INTO users (name, email, password, role, bio) VALUES
('Admin',         'admin@lms.com',       '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin',      NULL),
('Jane Smith',    'instructor@lms.com',  '$2y$10$TKh8H1.PfuA2dP4/E3L.HuDsU0K.O6hJMaJVUVP71W9p9/OkzGYfS', 'instructor', 'Senior Full-Stack Developer & Online Educator. 12+ years in industry, 50,000+ students taught. Expert in PHP, JavaScript, React and modern web technologies. Passionate about project-based learning.'),
('Bob Johnson',   'bob@lms.com',         '$2y$10$TKh8H1.PfuA2dP4/E3L.HuDsU0K.O6hJMaJVUVP71W9p9/OkzGYfS', 'instructor', 'Data Scientist & ML Engineer, PhD Computer Science. Former Google & Amazon. Author of 3 textbooks on ML. Specializes in making complex AI accessible through real-world projects and datasets.'),
('Anil Kumar',    'anil@lms.com',        '$2y$10$TKh8H1.PfuA2dP4/E3L.HuDsU0K.O6hJMaJVUVP71W9p9/OkzGYfS', 'instructor', 'Backend Engineer & System Architect. 15 years building scalable systems at top startups. Expert in Node.js, Django, databases, and cloud architecture. Love turning complex concepts into simple explanations.'),
('Alice Brown',   'student@lms.com',     '$2y$10$TKh8H1.PfuA2dP4/E3L.HuDsU0K.O6hJMaJVUVP71W9p9/OkzGYfS', 'student', NULL),
('Raj Patel',     'raj@lms.com',         '$2y$10$TKh8H1.PfuA2dP4/E3L.HuDsU0K.O6hJMaJVUVP71W9p9/OkzGYfS', 'student', NULL),
('Priya Mehta',   'priya@lms.com',       '$2y$10$TKh8H1.PfuA2dP4/E3L.HuDsU0K.O6hJMaJVUVP71W9p9/OkzGYfS', 'student', NULL),
('Sam Wilson',    'sam@lms.com',         '$2y$10$TKh8H1.PfuA2dP4/E3L.HuDsU0K.O6hJMaJVUVP71W9p9/OkzGYfS', 'student', NULL),
('Meera Joshi',   'meera@lms.com',       '$2y$10$TKh8H1.PfuA2dP4/E3L.HuDsU0K.O6hJMaJVUVP71W9p9/OkzGYfS', 'student', NULL);

INSERT INTO categories (name, slug, icon) VALUES
('Web Development',    'web-development',    'bi-code-slash'),
('Data Science',       'data-science',       'bi-bar-chart-line'),
('Mobile Development', 'mobile-development', 'bi-phone'),
('Design',             'design',             'bi-palette'),
('Business',           'business',           'bi-briefcase'),
('Marketing',          'marketing',          'bi-megaphone'),
('Photography',        'photography',        'bi-camera'),
('Music',              'music',              'bi-music-note-beamed');

-- =====================================================================
-- COURSES (11 total)
-- =====================================================================
INSERT INTO courses (title,slug,description,short_desc,requirements,what_you_learn,price,thumbnail,preview_video,instructor_id,category_id,level,status,is_featured) VALUES

-- ── Course 1: PHP & MySQL ──────────────────────────────────
('Complete PHP & MySQL Web Development Bootcamp',
 'complete-php-mysql-bootcamp',
 'Master PHP 8+ and MySQL from scratch. Build 5 real-world projects: a blog, user auth system, REST API, admin dashboard, and a complete e-commerce store. Covers OOP, MVC design pattern, PDO with prepared statements, and full security hardening including CSRF, XSS, and SQL injection prevention.',
 'Go from zero to hero with PHP & MySQL — build 5 real projects including a full e-commerce site!',
 'Basic HTML & CSS knowledge|No PHP experience needed|A computer with XAMPP or WAMP installed',
 'Install and configure a local PHP dev environment|Master PHP 8 syntax, OOP, and design patterns|Connect to MySQL using PDO with prepared statements|Build complete CRUD applications securely|Implement bcrypt authentication and session management|Protect against SQL injection, XSS, and CSRF|Build and deploy a REST API|Create a full e-commerce store with cart and payments',
 1499.00,'php-course.jpg','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0',
 2,1,'beginner','approved',1),

-- ── Course 2: Python Data Science ─────────────────────────
('Python for Data Science & Machine Learning',
 'python-data-science-ml',
 'The most comprehensive Python Data Science course. Learn NumPy, Pandas, Matplotlib, Seaborn, Plotly, Scikit-Learn, and TensorFlow. Work with real datasets (stocks, healthcare, e-commerce). Build and deploy an end-to-end ML pipeline as a Flask API. Covers regression, classification, clustering, and deep learning.',
 'Learn Python for Data Science, ML, NumPy, Pandas, TensorFlow — real datasets, real projects!',
 'Basic Python OR complete our free Intro course|High school maths (algebra, basic stats)|Laptop capable of running Jupyter Notebooks',
 'Set up Anaconda and Jupyter Notebooks|Master NumPy for numerical computing|Analyse data with Pandas DataFrames|Visualise insights with Matplotlib, Seaborn, Plotly|Build regression and classification models with Scikit-Learn|Evaluate, tune, and prevent overfitting|Build neural networks with TensorFlow & Keras|Deploy ML models as a Flask REST API',
 1999.00,'python-course.jpg','https://www.youtube.com/embed/rfscVS0vtbw?rel=0',
 3,2,'intermediate','approved',1),

-- ── Course 3: HTML CSS JS ─────────────────────────────────
('HTML, CSS & JavaScript — The Complete Frontend Guide',
 'html-css-js-complete-guide',
 'The ultimate frontend web development course. Start from zero and build 30+ real projects. Covers semantic HTML5, modern CSS3 with Flexbox and Grid, CSS animations, responsive design, and full modern JavaScript ES6+. Learn to fetch data from live APIs, manipulate the DOM, and deploy sites to GitHub Pages.',
 'Build beautiful responsive websites with HTML, CSS & JavaScript — 30+ real projects!',
 'Zero coding experience needed|A computer and modern browser|VS Code (free) — setup guide included',
 'Write semantic HTML5 and understand browser rendering|Style with CSS3 Flexbox and Grid|Create animations and transitions|Make fully responsive mobile-first designs|Write modern ES6+ JavaScript|Manipulate the DOM and handle events|Fetch from live APIs using Fetch and async/await|Deploy to GitHub Pages for free|Build 30+ portfolio projects',
 999.00,'html-course.jpg','https://www.youtube.com/embed/mU6anWqZJcc?rel=0',
 2,1,'beginner','approved',1),

-- ── Course 4: React.js ────────────────────────────────────
('React.js — The Complete Guide (Hooks, Redux, Router)',
 'reactjs-complete-guide',
 'The most comprehensive React.js course. Master functional components, all React Hooks, Redux Toolkit, React Router v6, performance optimization, and testing. Build 10 real projects including a social media dashboard, expense tracker, and full-stack app with Node.js backend.',
 'Master React.js with Hooks, Redux Toolkit, Router — 10 real projects, job-ready skills!',
 'Solid JavaScript ES6+ knowledge|Basic HTML & CSS|Node.js installed',
 'Build modern React apps with functional components and JSX|Master useState, useEffect, useContext, useReducer, useMemo|Manage global state with Redux Toolkit|Implement routing with React Router v6|Connect to REST APIs and handle async data|Optimize performance with code splitting|Write tests with React Testing Library|Deploy to Vercel and Netlify|Build 10 complete projects',
 1799.00,'react-course.jpg','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0',
 2,1,'intermediate','approved',0),

-- ── Course 5: UI/UX Design ────────────────────────────────
('UI/UX Design Masterclass with Figma',
 'ui-ux-design-masterclass',
 'Become a professional UI/UX designer from scratch. Master the complete design process — user research, personas, wireframes, high-fidelity prototypes, and developer handoff — all in Figma. Build 6 complete portfolio projects: mobile banking app, SaaS dashboard, food delivery app, and more.',
 'Learn UI/UX Design with Figma — 6 real projects, industry-ready portfolio, get hired!',
 'No design experience required|Free Figma account|A creative mindset and curiosity',
 'Master Figma: auto layout, components, variants, prototyping|Conduct user research and create personas|Design responsive layouts with grid systems|Apply colour theory and typography hierarchy|Build interactive prototypes and run usability tests|Create and maintain a design system|Hand off designs to developers|Design 6 complete portfolio projects',
 1299.00,'design-course.jpg','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0',
 2,4,'beginner','approved',1),

-- ── Course 6: Free Intro to Programming ──────────────────
('Free Introduction to Programming',
 'free-intro-programming',
 'The perfect starting point if you have never written a single line of code. Learn the universal fundamentals that apply to every language. Covers variables, data types, operators, conditionals, loops, functions, and arrays — all in a browser-based editor with zero setup required.',
 'Learn programming fundamentals completely free — no experience needed, start in 5 minutes!',
 'No experience whatsoever|A modern browser|Just curiosity',
 'Understand how computers and programs work|Use variables to store and manipulate data|Make decisions with if/else|Repeat tasks with loops|Write reusable functions|Store collections in arrays|Think algorithmically and solve problems|Be fully ready to learn any programming language',
 0.00,'free-course.jpg','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0',
 3,1,'beginner','approved',0),

-- ── Course 7: Node.js Backend ────────────────────────────
('Node.js & Express — Complete Backend Development',
 'nodejs-express-backend',
 'Build fast, scalable backend systems with Node.js and Express. Learn REST API design, middleware, authentication with JWT, file uploads, email sending, MongoDB with Mongoose, real-time features with Socket.io, and deployment to Heroku and DigitalOcean.',
 'Build production-ready REST APIs with Node.js, Express, MongoDB, JWT, and Socket.io!',
 'JavaScript fundamentals (ES6+)|Basic understanding of HTTP|Node.js and npm installed',
 'Set up a Node.js project with npm and ESModules|Build REST APIs with Express and proper routing|Design MongoDB schemas with Mongoose ORM|Implement JWT authentication and refresh tokens|Handle file uploads with Multer|Send emails with Nodemailer|Add real-time features with Socket.io|Write unit and integration tests with Jest|Deploy to Heroku and DigitalOcean',
 1599.00,'nodejs-course.jpg','https://www.youtube.com/embed/Oe421EPjeBE?rel=0',
 4,1,'intermediate','approved',1),

-- ── Course 8: MySQL Deep Dive ─────────────────────────────
('MySQL — Complete Database Bootcamp',
 'mysql-complete-bootcamp',
 'Master MySQL from the ground up. Learn database design, normalization, complex queries, JOINs, subqueries, stored procedures, triggers, functions, transactions, and performance optimization with indexing and EXPLAIN. Build a complete inventory management database.',
 'Master MySQL — queries, joins, stored procedures, indexing, and database design!',
 'Basic understanding of what a database is|No SQL experience required|MySQL Workbench or phpMyAdmin',
 'Design normalized relational databases|Write complex SELECT queries with WHERE, GROUP BY, HAVING|Master all JOIN types: INNER, LEFT, RIGHT, FULL|Use subqueries and CTEs|Create stored procedures, triggers, and functions|Manage transactions with COMMIT and ROLLBACK|Optimize queries with indexes and EXPLAIN|Back up and restore databases',
 899.00,'mysql-course.jpg','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0',
 4,1,'beginner','approved',0),

-- ── Course 9: Machine Learning A-Z ───────────────────────
('Machine Learning A-Z — Hands-On with Python',
 'machine-learning-az',
 'The most hands-on ML course available. Every algorithm taught with intuition, maths, and Python code. Covers regression, classification, clustering, dimensionality reduction, reinforcement learning, NLP, deep learning with CNNs and RNNs, and model deployment with Flask and Docker.',
 'Master every ML algorithm with Python — from linear regression to deep learning and deployment!',
 'Python basics (variables, loops, functions)|Basic mathematics (linear algebra, probability)|Jupyter Notebooks',
 'Understand the intuition behind every major ML algorithm|Implement regression models from scratch and with Scikit-Learn|Build classification models: logistic regression, SVM, trees|Cluster data with K-means and DBSCAN|Reduce dimensions with PCA|Process text data with NLP techniques|Build CNNs for image classification|Deploy models with Flask and Docker',
 2499.00,'ml-course.jpg','https://www.youtube.com/embed/NWONeJKn6kc?rel=0',
 3,2,'advanced','approved',1),

-- ── Course 10: DSA ────────────────────────────────────────
('Data Structures & Algorithms — Master Course',
 'dsa-master-course',
 'The complete DSA course for coding interviews and competitive programming. Master arrays, linked lists, stacks, queues, trees (BST, AVL, heap), graphs (BFS, DFS, Dijkstra, Floyd), hash tables, tries, dynamic programming, greedy algorithms, and bit manipulation. 200+ practice problems.',
 'Crack coding interviews — master DSA with 200+ problems, trees, graphs, and dynamic programming!',
 'Any programming language basics|Basic mathematics|Willingness to solve problems daily',
 'Analyse time and space complexity with Big-O notation|Implement arrays, linked lists, stacks, and queues|Master binary search and advanced sorting algorithms|Build and traverse binary search trees and heaps|Solve graph problems with BFS, DFS, Dijkstra, and Floyd-Warshall|Design efficient hash tables and understand collision resolution|Solve DP problems with memoization and tabulation|Tackle bit manipulation tricks|Solve 200+ problems from FAANG interview questions',
 1999.00,'dsa-course.jpg','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0',
 4,2,'intermediate','approved',1),

-- ── Course 11: Django ─────────────────────────────────────
('Django & Django REST Framework — Full Stack Python',
 'django-rest-framework',
 'Build full-stack web applications and production-grade REST APIs with Django. Learn the ORM, class-based views, templates, authentication, Django REST Framework serializers, ViewSets, permissions, filtering, pagination, JWT auth, and deployment with Gunicorn, Nginx, and AWS.',
 'Build full-stack apps and REST APIs with Django, DRF, PostgreSQL, and AWS deployment!',
 'Python fundamentals (functions, classes, decorators)|Basic HTML/CSS|Virtual environments and pip',
 'Set up Django projects with proper app structure|Use the Django ORM for database operations|Build views with function-based and class-based approaches|Design DRF serializers and ViewSets|Implement JWT authentication and permissions|Add filtering, searching, and pagination to APIs|Write unit tests with pytest-django|Deploy to AWS EC2 with Gunicorn and Nginx|Containerize with Docker and Docker Compose',
 1799.00,'django-course.jpg','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0',
 4,1,'intermediate','approved',0);

-- =====================================================================
-- SECTIONS (20 sections across 11 courses)
-- =====================================================================
INSERT INTO sections (course_id,title,sort_order) VALUES
-- Course 1: PHP
(1,'Getting Started & Environment Setup',1),(1,'PHP Core Language',2),(1,'MySQL & Database Integration',3),(1,'Building Real Projects',4),
-- Course 2: Python DS
(2,'Python & Environment Setup',1),(2,'NumPy & Pandas',2),(2,'Data Visualization',3),(2,'Machine Learning',4),
-- Course 3: HTML/CSS/JS
(3,'HTML5 Foundations',1),(3,'CSS3 Layouts & Animations',2),(3,'JavaScript ES6+',3),(3,'Projects',4),
-- Course 4: React
(4,'React Fundamentals',1),(4,'Hooks & State Management',2),(4,'Advanced React',3),
-- Course 5: Design
(5,'UX Research & Process',1),(5,'Figma Mastery',2),(5,'UI Design Projects',3),
-- Course 6: Free Intro
(6,'Programming Fundamentals',1),(6,'Problem Solving',2),
-- Course 7: Node.js
(7,'Node.js & Express Basics',1),(7,'Database & Authentication',2),(7,'Advanced Features',3),
-- Course 8: MySQL
(8,'SQL Fundamentals',1),(8,'Advanced Queries',2),(8,'Database Design & Optimization',3),
-- Course 9: ML A-Z
(9,'Supervised Learning',1),(9,'Unsupervised & Reinforcement Learning',2),(9,'Deep Learning',3),
-- Course 10: DSA
(10,'Arrays, Strings & Searching',1),(10,'Trees & Graphs',2),(10,'Dynamic Programming',3),
-- Course 11: Django
(11,'Django Core',1),(11,'Django REST Framework',2),(11,'Deployment',3);

-- =====================================================================
-- LESSONS — Each with a real, topic-specific YouTube video URL
-- =====================================================================

-- ── Course 1: PHP & MySQL (sec 1-4) ──────────────────────────────────
-- PHP tutorial by Traversy Media
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(1,1,'Welcome & What You Will Build','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0',360,1,1),
(1,1,'Installing XAMPP & VS Code Setup','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=360',540,1,2),
(1,1,'Your First PHP Script — echo & Variables','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=900',420,0,3),
-- PHP core
(2,1,'Data Types, Constants & Operators','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=1320',780,0,1),
(2,1,'if/else, switch & Ternary','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=2100',840,0,2),
(2,1,'for, while & foreach Loops','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=2940',720,0,3),
(2,1,'Functions, Scope & Arrow Functions','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=3660',900,0,4),
(2,1,'Arrays: Indexed, Associative, Multi-dimensional','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=4560',840,0,5),
(2,1,'OOP: Classes, Objects, Inheritance & Interfaces','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=5400',1200,0,6),
-- MySQL
(3,1,'MySQL & phpMyAdmin Introduction','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0',660,0,1),
(3,1,'CREATE TABLE, INSERT, SELECT, UPDATE, DELETE','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=900',1020,0,2),
(3,1,'PHP PDO — Prepared Statements & Security','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=6600',900,0,3),
(3,1,'JOINs: INNER, LEFT, RIGHT','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=2400',780,0,4),
-- Projects
(4,1,'Project: Full Blog System with CRUD','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=7500',1800,0,1),
(4,1,'Project: User Registration & Login (bcrypt)','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=9300',1500,0,2),
(4,1,'Project: REST API with JSON Responses','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=10800',900,0,3),
(4,1,'Deploying PHP Apps to cPanel Hosting','https://www.youtube.com/embed/OK_JCtrrv-c?rel=0&start=11700',720,0,4);

-- ── Course 2: Python Data Science (sec 5-8) ──────────────────────────
-- Python Traversy + Sentdex channels
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(5,2,'Course Overview & Anaconda Installation','https://www.youtube.com/embed/rfscVS0vtbw?rel=0',480,1,1),
(5,2,'Jupyter Notebooks — Your Data Science IDE','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=480',600,1,2),
(5,2,'Python Crash Course for Data Science','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=1080',1200,0,3),
-- NumPy & Pandas
(6,2,'NumPy Arrays — Speed, Broadcasting & Indexing','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=2280',900,0,1),
(6,2,'Pandas Series & DataFrames','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=3180',1200,0,2),
(6,2,'Data Cleaning: Missing Values, Duplicates, Types','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=4380',900,0,3),
(6,2,'groupby, merge, pivot_table — Real Dataset Analysis','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=5280',1080,0,4),
-- Visualization
(7,2,'Matplotlib — Line, Bar, Scatter, Histogram','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=6360',840,0,1),
(7,2,'Seaborn — Heatmaps, Box Plots, Pair Plots','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=7200',720,0,2),
(7,2,'Plotly Express — Interactive Dashboards','https://www.youtube.com/embed/rfscVS0vtbw?rel=0&start=7920',780,0,3),
-- ML
(8,2,'Introduction to Machine Learning — Core Concepts','https://www.youtube.com/embed/NWONeJKn6kc?rel=0',900,0,1),
(8,2,'Linear Regression from Scratch & with Sklearn','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=900',1080,0,2),
(8,2,'Classification: Logistic Regression & Decision Trees','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=1980',960,0,3),
(8,2,'Random Forests & Model Evaluation (ROC, F1)','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=2940',900,0,4),
(8,2,'Capstone: End-to-End ML Pipeline & Flask API','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=3840',1440,0,5);

-- ── Course 3: HTML/CSS/JS (sec 9-12) ─────────────────────────────────
-- Traversy, Kevin Powell for CSS
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(9,3,'How the Web Works — DNS, HTTP & Browsers','https://www.youtube.com/embed/mU6anWqZJcc?rel=0',420,1,1),
(9,3,'HTML Structure — Elements, Attributes & Nesting','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=420',720,1,2),
(9,3,'Semantic HTML5 — header, nav, main, article, footer','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=1140',600,0,3),
(9,3,'Forms, Inputs, Labels & Accessibility','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=1740',780,0,4),
-- CSS
(10,3,'CSS Selectors, Box Model & Specificity','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=2520',900,0,1),
(10,3,'Flexbox — align, justify, wrap, order','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=3420',840,0,2),
(10,3,'CSS Grid — template columns, areas, auto-fit','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=4260',780,0,3),
(10,3,'Responsive Design & Media Queries (Mobile-First)','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=5040',720,0,4),
(10,3,'CSS Animations, Transitions & Transforms','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=5760',660,0,5),
-- JS
(11,3,'JavaScript Fundamentals — Variables, Types, Scope','https://www.youtube.com/embed/hdI2bqOjy3c?rel=0',900,0,1),
(11,3,'Functions, Arrow Functions & Closures','https://www.youtube.com/embed/hdI2bqOjy3c?rel=0&start=900',840,0,2),
(11,3,'DOM Manipulation — querySelector, innerHTML, classList','https://www.youtube.com/embed/hdI2bqOjy3c?rel=0&start=1740',960,0,3),
(11,3,'Events — click, submit, keyboard, delegation','https://www.youtube.com/embed/hdI2bqOjy3c?rel=0&start=2700',720,0,4),
(11,3,'Fetch API, Promises & async/await','https://www.youtube.com/embed/hdI2bqOjy3c?rel=0&start=3420',840,0,5),
-- Projects
(12,3,'Project: Weather App with OpenWeather API','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=6600',1560,0,1),
(12,3,'Project: Responsive Portfolio Website','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=8160',1800,0,2),
(12,3,'Deploy to GitHub Pages — Go Live Free','https://www.youtube.com/embed/mU6anWqZJcc?rel=0&start=9960',480,0,3);

-- ── Course 4: React.js (sec 13-15) ───────────────────────────────────
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(13,4,'Why React? JSX, Components & Virtual DOM','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0',780,1,1),
(13,4,'Props, State & Conditional Rendering','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=780',960,1,2),
(13,4,'Lists, Keys & Handling Form Events','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=1740',720,0,3),
(14,4,'useState & useEffect — Core Hooks','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=2460',1080,0,1),
(14,4,'useContext — Avoid Prop Drilling','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=3540',780,0,2),
(14,4,'useReducer & Custom Hooks','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=4320',840,0,3),
(14,4,'Redux Toolkit — createSlice, configureStore, Thunk','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=5160',1200,0,4),
(15,4,'React Router v6 — Nested & Protected Routes','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=6360',900,0,1),
(15,4,'useMemo, useCallback & React.memo — Performance','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=7260',840,0,2),
(15,4,'Testing with React Testing Library & Jest','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=8100',900,0,3),
(15,4,'Capstone: Social Media Dashboard (Full App)','https://www.youtube.com/embed/w7ejDZ8SWv8?rel=0&start=9000',2400,0,4);

-- ── Course 5: UI/UX Design (sec 16-18) ───────────────────────────────
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(16,5,'What is UI/UX? The End-to-End Design Process','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0',600,1,1),
(16,5,'User Research — Interviews, Surveys & Affinity Maps','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=600',900,1,2),
(16,5,'Personas & User Journey Mapping','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=1500',780,0,3),
(16,5,'Information Architecture & Wireframing','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=2280',840,0,4),
(17,5,'Figma Interface — Frames, Layers, Components','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=3120',900,0,1),
(17,5,'Auto Layout & Responsive Components','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=4020',1080,0,2),
(17,5,'Variants & Component Properties','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=5100',780,0,3),
(17,5,'Interactive Prototyping & Smart Animate','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=5880',840,0,4),
(18,5,'Typography Scale & Colour Theory for UI','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=6720',900,0,1),
(18,5,'Accessibility — WCAG, Contrast & Inclusive Design','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=7620',600,0,2),
(18,5,'Project: Mobile Banking App (Full Design)','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=8220',2100,0,3),
(18,5,'Building a Design System from Scratch','https://www.youtube.com/embed/FTFaQWZBqQ8?rel=0&start=10320',1500,0,4);

-- ── Course 6: Free Intro (sec 19-20) ─────────────────────────────────
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(19,6,'Welcome! What is Programming & Why Learn It?','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0',420,1,1),
(19,6,'Variables & Data Types — Storing Information','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0&start=420',600,1,2),
(19,6,'Operators — Arithmetic, Comparison & Logical','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0&start=1020',540,1,3),
(19,6,'Conditionals — if, else, else if','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0&start=1560',660,0,4),
(20,6,'Loops — for & while — Automating Repetition','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0&start=2220',720,0,1),
(20,6,'Functions — Write Once, Reuse Everywhere','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0&start=2940',780,0,2),
(20,6,'Arrays — Storing Lists of Data','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0&start=3720',600,0,3),
(20,6,'Algorithmic Thinking — Solving Real Problems','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0&start=4320',840,0,4),
(20,6,'What to Learn Next — Your Roadmap','https://www.youtube.com/embed/zOjov-2OZ0E?rel=0&start=5160',480,0,5);

-- ── Course 7: Node.js (sec 21-23) ────────────────────────────────────
-- Traversy Node.js crash course
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(21,7,'Node.js Introduction — Event Loop & Modules','https://www.youtube.com/embed/Oe421EPjeBE?rel=0',600,1,1),
(21,7,'Express.js — Routes, Middleware & Error Handling','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=600',900,1,2),
(21,7,'RESTful API Design Principles','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=1500',720,0,3),
(21,7,'Request Validation with Express Validator','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=2220',600,0,4),
(22,7,'MongoDB & Mongoose — Schemas & CRUD','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=2820',1080,0,1),
(22,7,'JWT Authentication — Register, Login, Protect Routes','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=3900',1200,0,2),
(22,7,'File Uploads with Multer & Cloudinary','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=5100',780,0,3),
(22,7,'Sending Emails with Nodemailer','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=5880',600,0,4),
(23,7,'Real-Time Chat with Socket.io','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=6480',1200,0,1),
(23,7,'Unit & Integration Tests with Jest & Supertest','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=7680',900,0,2),
(23,7,'Deploying Node.js to Heroku & DigitalOcean','https://www.youtube.com/embed/Oe421EPjeBE?rel=0&start=8580',780,0,3);

-- ── Course 8: MySQL (sec 24-26) ───────────────────────────────────────
-- MySQL full course by Caleb Curry / freeCodeCamp
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(24,8,'What is a Relational Database? MySQL Setup','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0',480,1,1),
(24,8,'CREATE TABLE, Data Types & Constraints','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=480',720,1,2),
(24,8,'INSERT, SELECT, WHERE, ORDER BY, LIMIT','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=1200',900,0,3),
(24,8,'UPDATE, DELETE & Transactions','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=2100',780,0,4),
(25,8,'INNER JOIN, LEFT JOIN, RIGHT JOIN','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=2880',900,0,1),
(25,8,'GROUP BY, HAVING, Aggregate Functions','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=3780',780,0,2),
(25,8,'Subqueries & Common Table Expressions (CTEs)','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=4560',840,0,3),
(25,8,'Stored Procedures, Functions & Triggers','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=5400',1020,0,4),
(26,8,'Database Normalization — 1NF, 2NF, 3NF','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=6420',840,0,1),
(26,8,'Indexes & EXPLAIN — Query Optimization','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=7260',900,0,2),
(26,8,'Backup, Restore & MySQL Security','https://www.youtube.com/embed/7S_tz1z_5bA?rel=0&start=8160',600,0,3);

-- ── Course 9: Machine Learning A-Z (sec 27-29) ───────────────────────
-- Sentdex / freeCodeCamp ML series
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(27,9,'What is ML? Supervised vs Unsupervised Learning','https://www.youtube.com/embed/NWONeJKn6kc?rel=0',600,1,1),
(27,9,'Linear Regression — Intuition, Maths & Code','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=600',1080,1,2),
(27,9,'Polynomial Regression & Feature Engineering','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=1680',900,0,3),
(27,9,'Classification — Logistic Regression & SVM','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=2580',1080,0,4),
(27,9,'Decision Trees & Random Forests — Ensemble Methods','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=3660',960,0,5),
(28,9,'K-Means Clustering & Elbow Method','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=4620',840,0,1),
(28,9,'Principal Component Analysis (PCA)','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=5460',780,0,2),
(28,9,'Natural Language Processing — Bag of Words & TF-IDF','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=6240',960,0,3),
(28,9,'Reinforcement Learning Fundamentals','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=7200',900,0,4),
(29,9,'Neural Networks — Perceptron to Deep Learning','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=8100',1200,0,1),
(29,9,'CNN — Image Classification with TensorFlow','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=9300',1440,0,2),
(29,9,'RNN & LSTM — Time Series & Sequence Data','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=10740',1080,0,3),
(29,9,'Deploy ML Model with Flask & Docker','https://www.youtube.com/embed/NWONeJKn6kc?rel=0&start=11820',900,0,4);

-- ── Course 10: DSA (sec 30-32) ───────────────────────────────────────
-- freeCodeCamp DSA full course
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(30,10,'Big-O Notation — Time & Space Complexity','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0',720,1,1),
(30,10,'Arrays — Sliding Window & Two Pointer Techniques','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=720',900,1,2),
(30,10,'Strings — Anagrams, Palindromes & Substrings','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=1620',840,0,3),
(30,10,'Linked Lists — Singly, Doubly, Circular','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=2460',960,0,4),
(30,10,'Stacks, Queues & Monotonic Stacks','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=3420',900,0,5),
(30,10,'Binary Search — Templates & Applications','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=4320',780,0,6),
(31,10,'Binary Trees — DFS & BFS Traversals','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=5100',1080,0,1),
(31,10,'Binary Search Trees — Insert, Delete, Balance','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=6180',900,0,2),
(31,10,'Heaps & Priority Queue — Min/Max Heap','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=7080',840,0,3),
(31,10,'Graphs — Adjacency List, BFS, DFS','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=7920',1080,0,4),
(31,10,'Shortest Path — Dijkstra & Bellman-Ford','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=9000',900,0,5),
(32,10,'Dynamic Programming — Memoization & Tabulation','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=9900',1440,0,1),
(32,10,'Classic DP Problems — Knapsack, LCS, Coin Change','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=11340',1200,0,2),
(32,10,'Greedy Algorithms & Bit Manipulation','https://www.youtube.com/embed/pkYVOmU3MgA?rel=0&start=12540',900,0,3);

-- ── Course 11: Django (sec 33-35) ────────────────────────────────────
-- Traversy Django crash + Corey Schafer Django REST
INSERT INTO lessons (section_id,course_id,title,video_url,duration,is_preview,sort_order) VALUES
(33,11,'Django Setup, Project Structure & MVT Pattern','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0',720,1,1),
(33,11,'URLs, Views & Templates — Request/Response Cycle','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=720',900,1,2),
(33,11,'Django ORM — Models, Migrations & QuerySets','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=1620',1080,0,3),
(33,11,'Class-Based Views — ListView, DetailView, CreateView','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=2700',900,0,4),
(33,11,'Django Authentication — Login, Logout, Register','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=3600',840,0,5),
(33,11,'Forms, ModelForms & File Uploads','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=4440',780,0,6),
(34,11,'Django REST Framework — Serializers & APIView','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=5220',1080,0,1),
(34,11,'ViewSets, Routers & Nested Routes','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=6300',900,0,2),
(34,11,'JWT Authentication with Simple JWT','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=7200',840,0,3),
(34,11,'Filtering, Searching & Pagination','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=8040',720,0,4),
(34,11,'Permissions, Throttling & Versioning','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=8760',780,0,5),
(35,11,'Writing Tests with pytest-django','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=9540',900,0,1),
(35,11,'Dockerizing Django with Docker Compose','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=10440',1080,0,2),
(35,11,'Deploy to AWS EC2 with Gunicorn & Nginx','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=11520',1200,0,3),
(35,11,'CI/CD Pipeline with GitHub Actions','https://www.youtube.com/embed/rHux0gMZ3Eg?rel=0&start=12720',720,0,4);

-- =====================================================================
-- REVIEWS
-- =====================================================================
INSERT INTO reviews (user_id,course_id,rating,comment,created_at) VALUES
(5,1,5,'Absolutely world-class PHP course. Jane explains OOP and MVC so clearly. I went from zero to building a complete e-commerce site. Got placed at TCS within 2 months of completing this!',DATE_SUB(NOW(),INTERVAL 15 DAY)),
(6,1,5,'Best PHP & MySQL course on the internet. The security section alone is worth 10x the price. Prepared statements, CSRF, XSS — all covered with real examples. My code quality improved massively.',DATE_SUB(NOW(),INTERVAL 10 DAY)),
(7,1,4,'Excellent course. OOP section was a game changer for me. Only missing 1 star because I wanted more on PHP 8 fibers and async. But overall incredibly solid and project-based approach is fantastic.',DATE_SUB(NOW(),INTERVAL 5 DAY)),
(5,2,5,'Bob is a genius at explaining ML concepts. I completed this course in 6 weeks and now I am running real ML models at my job. The capstone Flask API project was exactly what interviewers asked about!',DATE_SUB(NOW(),INTERVAL 20 DAY)),
(8,2,5,'Moved from Excel-based reporting to building predictive models. The Pandas section alone saved me hours every day at work. TensorFlow section is excellent for beginners. 10/10 would recommend.',DATE_SUB(NOW(),INTERVAL 8 DAY)),
(5,3,5,'I started this course with zero coding knowledge. 8 weeks later I deployed a real weather app and a portfolio site. The 30 projects make all the difference — employers actually saw my work!',DATE_SUB(NOW(),INTERVAL 25 DAY)),
(6,3,5,'Flexbox and Grid sections are the clearest explanations anywhere on the internet. I tried 4 other courses before this one. This is the definitive frontend fundamentals course.',DATE_SUB(NOW(),INTERVAL 12 DAY)),
(7,3,4,'Very solid. CSS and JavaScript sections are excellent. Wish the async/await section went a bit deeper but for a fundamentals course this is outstanding. Now employed as junior frontend dev!',DATE_SUB(NOW(),INTERVAL 3 DAY)),
(8,5,5,'Career-changing course. I switched from marketing to UI/UX design using this course. The Figma auto-layout section alone took my designs from amateur to professional. Placed at Accenture!',DATE_SUB(NOW(),INTERVAL 18 DAY)),
(5,6,5,'Perfect first course. No jargon, no assumptions. Explains everything from scratch with real-life analogies. After this I jumped into the HTML/CSS/JS course feeling completely ready.',DATE_SUB(NOW(),INTERVAL 30 DAY)),
(8,6,5,'I am 43 years old and always thought coding was not for me. This free course proved me completely wrong. Now I am halfway through the Python course. Life-changing — and it is FREE!',DATE_SUB(NOW(),INTERVAL 14 DAY)),
(6,7,5,'Best Node.js course I have found. The JWT auth section is production-quality code I am actually using at my startup. Socket.io real-time chat section is brilliant.',DATE_SUB(NOW(),INTERVAL 9 DAY)),
(7,9,5,'Insane value. Every algorithm explained with clear intuition, then maths, then Python code. The CNN section helped me build an image classifier for my final year project. 5 stars!',DATE_SUB(NOW(),INTERVAL 7 DAY)),
(5,10,5,'Cracked my FAANG interviews after completing this DSA course. The 200+ problems with detailed solutions covering every pattern is incredible. Dijkstra and DP sections are particularly excellent.',DATE_SUB(NOW(),INTERVAL 22 DAY));

-- =====================================================================
-- ENROLLMENTS
-- =====================================================================
INSERT INTO enrollments (user_id,course_id,amount_paid,enrolled_at) VALUES
(5,1,1499.00,DATE_SUB(NOW(),INTERVAL 30 DAY)),
(5,3, 999.00,DATE_SUB(NOW(),INTERVAL 45 DAY)),
(5,6,   0.00,DATE_SUB(NOW(),INTERVAL 60 DAY)),
(5,7,1599.00,DATE_SUB(NOW(),INTERVAL 12 DAY)),
(6,1,1499.00,DATE_SUB(NOW(),INTERVAL 20 DAY)),
(6,3, 999.00,DATE_SUB(NOW(),INTERVAL 35 DAY)),
(6,5,1299.00,DATE_SUB(NOW(),INTERVAL 28 DAY)),
(7,2,1999.00,DATE_SUB(NOW(),INTERVAL 15 DAY)),
(7,9,2499.00,DATE_SUB(NOW(),INTERVAL 7 DAY)),
(7,10,1999.00,DATE_SUB(NOW(),INTERVAL 22 DAY)),
(8,2,1999.00,DATE_SUB(NOW(),INTERVAL 18 DAY)),
(8,5,1299.00,DATE_SUB(NOW(),INTERVAL 40 DAY)),
(8,6,   0.00,DATE_SUB(NOW(),INTERVAL 55 DAY)),
(8,11,1799.00,DATE_SUB(NOW(),INTERVAL 10 DAY));

-- =====================================================================
-- LESSON PROGRESS
-- =====================================================================
INSERT INTO lesson_progress (user_id,lesson_id,course_id,completed,completed_at) VALUES
-- Student 5 (alice) — Course 1 (PHP): 10 of 17 lessons done
(5,1,1,1,DATE_SUB(NOW(),INTERVAL 29 DAY)),(5,2,1,1,DATE_SUB(NOW(),INTERVAL 28 DAY)),
(5,3,1,1,DATE_SUB(NOW(),INTERVAL 27 DAY)),(5,4,1,1,DATE_SUB(NOW(),INTERVAL 25 DAY)),
(5,5,1,1,DATE_SUB(NOW(),INTERVAL 24 DAY)),(5,6,1,1,DATE_SUB(NOW(),INTERVAL 22 DAY)),
(5,7,1,1,DATE_SUB(NOW(),INTERVAL 20 DAY)),(5,8,1,1,DATE_SUB(NOW(),INTERVAL 18 DAY)),
(5,9,1,1,DATE_SUB(NOW(),INTERVAL 16 DAY)),(5,10,1,1,DATE_SUB(NOW(),INTERVAL 14 DAY)),
-- Student 5 — Course 3 (HTML/CSS/JS): 5 of 17 lessons done
(5,35,3,1,DATE_SUB(NOW(),INTERVAL 44 DAY)),(5,36,3,1,DATE_SUB(NOW(),INTERVAL 43 DAY)),
(5,37,3,1,DATE_SUB(NOW(),INTERVAL 42 DAY)),(5,38,3,1,DATE_SUB(NOW(),INTERVAL 40 DAY)),
(5,39,3,1,DATE_SUB(NOW(),INTERVAL 38 DAY)),
-- Student 7 (priya) — DSA: 4 lessons done
(7,90,10,1,DATE_SUB(NOW(),INTERVAL 21 DAY)),(7,91,10,1,DATE_SUB(NOW(),INTERVAL 20 DAY)),
(7,92,10,1,DATE_SUB(NOW(),INTERVAL 18 DAY)),(7,93,10,1,DATE_SUB(NOW(),INTERVAL 16 DAY));

-- =====================================================================
-- COUPONS
-- =====================================================================
INSERT INTO coupons (code,discount_type,discount_value,max_uses,expires_at) VALUES
('WELCOME50','percent',50.00,100,DATE_ADD(NOW(),INTERVAL 30 DAY)),
('FLAT200',  'fixed',  200.00, 50,DATE_ADD(NOW(),INTERVAL 15 DAY)),
('STUDENT25','percent',25.00, 500,DATE_ADD(NOW(),INTERVAL 60 DAY)),
('NEWUSER',  'percent',30.00, 200,DATE_ADD(NOW(),INTERVAL 45 DAY)),
('FREESHIP', 'fixed',  100.00, 300,DATE_ADD(NOW(),INTERVAL 20 DAY));

-- Update total_duration for all courses
UPDATE courses SET total_duration = (
    SELECT COALESCE(SUM(duration),0) FROM lessons WHERE lessons.course_id = courses.id
);
