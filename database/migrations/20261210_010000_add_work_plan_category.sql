-- 工作計畫分類:供年度工作計畫彙總列印時依分類分組小計,
-- 比照主管機關(教育局)規範格式,以 A、B、C...字母分組呈現。
ALTER TABLE work_plans
  ADD COLUMN category VARCHAR(190) NULL AFTER department;
