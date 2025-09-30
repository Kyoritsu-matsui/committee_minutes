-- データベース作成
CREATE DATABASE IF NOT EXISTS committee_minutes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE committee_minutes;

-- 委員会テーブル
CREATE TABLE committees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    color VARCHAR(7) DEFAULT '#3B82F6',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 議事録テーブル
CREATE TABLE minutes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    committee_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    meeting_date DATE NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_size INT,
    uploaded_by VARCHAR(100),
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (committee_id) REFERENCES committees(id) ON DELETE CASCADE,
    INDEX idx_committee_date (committee_id, meeting_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- サンプルデータ挿入
INSERT INTO committees (name, description, color) VALUES
('感染対策委員会', '院内感染対策に関する協議を行います', '#EF4444'),
('褥瘡対策委員会', '褥瘡予防と治療に関する協議を行います', '#10B981'),
('医療安全委員会', '医療安全管理に関する協議を行います', '#F59E0B'),
('倫理委員会', '医療倫理に関する協議を行います', '#8B5CF6'),
('栄養管理委員会', '患者の栄養管理に関する協議を行います', '#06B6D4');