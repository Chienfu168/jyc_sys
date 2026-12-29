-- 基本工資(月薪)金額改由系統設定管理,供「領款收據」二代健保補充保費說明文字引用,
-- 每年政府調整基本工資時,僅需在「基金會基本資料」更新此欄位,不必修改程式碼重新部署。
ALTER TABLE foundation_profiles
  ADD COLUMN minimum_wage INT UNSIGNED NOT NULL DEFAULT 30900 AFTER fiscal_year_start_month;

UPDATE foundation_profiles SET minimum_wage = 30900 WHERE id = 1 AND minimum_wage = 0;
