-- 董事會議出列席人員身分:新增「執行長」選項,並將欄位放寬為可自由輸入文字,
-- 供使用者自行新增原本清單沒有的身分(如「秘書」「法律顧問」等),不再侷限於固定選項。
-- 既有的 ENUM 值(director/chairman/observer)原樣保留為預設可選項,
-- 放寬為 VARCHAR 不影響既有資料。
ALTER TABLE board_meeting_attendees
  MODIFY COLUMN role VARCHAR(50) NOT NULL DEFAULT 'director';
