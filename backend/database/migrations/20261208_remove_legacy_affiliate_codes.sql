-- Clear codes that were already assigned to shared/demo tailor profiles.
-- Each tailor can create a new personal code from their own account.
-- Keep tailor profiles, orders, commissions, and other account data intact.
USE QuanLyCuaHangVai;
SET NAMES utf8mb4;

UPDATE NHAN_VIEN
SET AffiliateCode = NULL
WHERE AffiliateCode IS NOT NULL AND TRIM(AffiliateCode) <> '';

ALTER TABLE NHAN_VIEN
    ADD UNIQUE KEY UQ_NHAN_VIEN_AffiliateCode (AffiliateCode);
