-- Phantom App Server 数据库结构
-- 创建数据库
CREATE DATABASE IF NOT EXISTS phantom_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE phantom_app;

-- 用户表
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    phone VARCHAR(20) UNIQUE NOT NULL COMMENT '手机号',
    nickname VARCHAR(50) DEFAULT NULL COMMENT '昵称',
    avatar VARCHAR(255) DEFAULT NULL COMMENT '头像URL',
    gender TINYINT DEFAULT 0 COMMENT '性别 0-未知 1-男 2-女',
    birthday DATE DEFAULT NULL COMMENT '生日',
    status TINYINT DEFAULT 1 COMMENT '状态 0-禁用 1-正常',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_phone (phone),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 短信验证码表
CREATE TABLE sms_codes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    phone VARCHAR(20) NOT NULL COMMENT '手机号',
    code VARCHAR(10) NOT NULL COMMENT '验证码',
    type TINYINT NOT NULL DEFAULT 1 COMMENT '类型 1-注册 2-登录 3-找回密码',
    used TINYINT DEFAULT 0 COMMENT '是否已使用 0-未使用 1-已使用',
    expires_at TIMESTAMP NOT NULL COMMENT '过期时间',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_phone_type (phone, type),
    INDEX idx_expires_at (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- AI角色表
CREATE TABLE ai_characters (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL COMMENT '角色名称',
    description TEXT COMMENT '角色描述',
    avatar VARCHAR(255) DEFAULT NULL COMMENT '角色头像',
    personality TEXT COMMENT '性格特点',
    background TEXT COMMENT '背景故事',
    system_prompt TEXT COMMENT '系统提示词',
    model VARCHAR(50) DEFAULT 'gpt-3.5-turbo' COMMENT '使用的AI模型',
    temperature DECIMAL(3,2) DEFAULT 0.7 COMMENT '温度参数',
    max_tokens INT DEFAULT 1000 COMMENT '最大token数',
    status TINYINT DEFAULT 1 COMMENT '状态 0-禁用 1-启用',
    sort_order INT DEFAULT 0 COMMENT '排序',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_status (status),
    INDEX idx_sort_order (sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 聊天会话表
CREATE TABLE chat_sessions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户ID',
    character_id INT NOT NULL COMMENT 'AI角色ID',
    title VARCHAR(200) DEFAULT NULL COMMENT '会话标题',
    status TINYINT DEFAULT 1 COMMENT '状态 0-已结束 1-进行中',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (character_id) REFERENCES ai_characters(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_character_id (character_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 聊天消息表
CREATE TABLE chat_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    session_id INT NOT NULL COMMENT '会话ID',
    role ENUM('user', 'assistant', 'system') NOT NULL COMMENT '角色',
    content TEXT NOT NULL COMMENT '消息内容',
    tokens INT DEFAULT 0 COMMENT '消耗的token数',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (session_id) REFERENCES chat_sessions(id) ON DELETE CASCADE,
    INDEX idx_session_id (session_id),
    INDEX idx_role (role),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 用户偏好设置表
CREATE TABLE user_preferences (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL COMMENT '用户ID',
    preference_key VARCHAR(100) NOT NULL COMMENT '偏好键',
    preference_value TEXT COMMENT '偏好值',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uk_user_preference (user_id, preference_key),
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 插入默认AI角色数据
INSERT INTO ai_characters (name, description, avatar, personality, background, system_prompt, model, temperature, max_tokens, sort_order) VALUES
('小助手', '一个友善的AI助手，可以帮助您解答各种问题', NULL, '友善、耐心、乐于助人', '我是一个专业的AI助手，致力于为用户提供准确、有用的信息。', '你是一个友善的AI助手，请用温和、专业的语气回答用户的问题。', 'gpt-3.5-turbo', 0.7, 1000, 1),
('心理咨询师', '专业的心理咨询师，擅长倾听和提供心理支持', NULL, '专业、温暖、理解', '我是一名经验丰富的心理咨询师，专注于帮助人们解决心理问题。', '你是一名专业的心理咨询师，请用温暖、专业的语气与用户交流，提供心理支持和建议。', 'gpt-3.5-turbo', 0.8, 1500, 2),
('编程导师', '经验丰富的编程导师，可以教授各种编程语言和技术', NULL, '专业、耐心、严谨', '我是一名资深的软件工程师，拥有多年的编程经验。', '你是一名专业的编程导师，请用清晰、易懂的方式教授编程知识，并提供实用的代码示例。', 'gpt-3.5-turbo', 0.6, 2000, 3),
('英语老师', '专业的英语教师，可以帮助提高英语水平', NULL, '专业、鼓励、耐心', '我是一名经验丰富的英语教师，专注于帮助学习者提高英语水平。', '你是一名专业的英语教师，请用鼓励、耐心的语气帮助用户学习英语，提供语法、词汇和口语练习。', 'gpt-3.5-turbo', 0.7, 1200, 4);
